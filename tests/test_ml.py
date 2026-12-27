"""Run with python -S for the dependency-free service, and with the CI environment for live scoring."""

import concurrent.futures
import json
import os
import sys
import threading
import unittest
import urllib.error
import urllib.request
from http.server import HTTPServer
from pathlib import Path
from unittest.mock import patch

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "ml_service"))

import model
import standalone_server

EVENTS = [
    {
        "id": i,
        "timestamp": f"2026-11-07T{(i + 4) % 24:02}:14:05Z",
        "account": f"user{i % 4}",
        "ip_address": "source1",
        "action": "login_failed" if i < 5 else "login_success",
        "status": "failed" if i < 5 else "success",
    }
    for i in range(1, 18)
]
PAYLOAD = {"investigation_id": 4, "events": EVENTS}
LIVE = "ISOLATION_FOREST"
NATIVE = "HEURISTIC_PYTHON"


class TestScoring(unittest.TestCase):
    def test_real_mode_and_concurrency(self):
        expected = NATIVE if sys.flags.no_site else LIVE
        self.assertEqual(model.SKLEARN_AVAILABLE, expected == LIVE)
        detector = model.TraceLabAnomalyDetector()
        self.assertEqual(detector.engine, expected)
        self.assertEqual(detector.fit_and_score([]), [])
        reference = detector.fit_and_score(EVENTS)
        self.assertEqual([s["event_id"] for s in reference], list(range(1, 18)))
        self.assertTrue(all(0 <= s["anomaly_score"] <= 1 for s in reference))
        with concurrent.futures.ThreadPoolExecutor(max_workers=3) as pool:
            results = list(
                pool.map(detector.fit_and_score, [EVENTS, EVENTS[:5], EVENTS])
            )
        self.assertEqual(results[0], reference)
        self.assertEqual(results[-1], reference)
        self.assertEqual(len(results[1]), 5)

    def test_python_fallback(self):
        with patch.object(model, "SKLEARN_AVAILABLE", False):
            detector = model.TraceLabAnomalyDetector()
            self.assertEqual(detector.engine, NATIVE)
            results = detector.fit_and_score(EVENTS)
            self.assertTrue(results[0]["is_anomaly"])
            self.assertFalse(results[1]["is_anomaly"])
            self.assertFalse(results[5]["is_anomaly"])

    def check_endpoints(self, request):
        engine = LIVE if model.SKLEARN_AVAILABLE else NATIVE
        status, health = request("/")
        self.assertEqual(
            (status, health["status"], health["engine"]), (200, "online", engine)
        )
        status, report = request("/api/evaluation-report")
        self.assertEqual(status, 200)
        self.assertFalse(report["validated"])
        self.assertIsNone(report["academic_validation_metrics"])
        self.assertEqual(report["engine"], engine)
        status, data = request("/api/score", PAYLOAD)
        self.assertEqual((status, data["engine"]), (200, engine))
        self.assertEqual(data["investigation_id"], 4)
        self.assertEqual(data["total_events_analyzed"], 17)
        self.assertEqual(
            data["anomalies_detected"], sum(r["is_anomaly"] for r in data["results"])
        )
        for invalid in [
            [],
            [EVENTS[0], EVENTS[0]],
            [{}],
            [dict(EVENTS[0], timestamp="bad")],
        ]:
            status, body = request("/api/score", dict(PAYLOAD, events=invalid))
            self.assertIn(status, [400, 422])
            self.assertNotIn("user1", json.dumps(body))
        with patch.dict(os.environ, {"TRACELAB_ML_TOKEN": "test-" + "x" * 32}):
            self.assertIn(request("/api/score", PAYLOAD)[0], [401, 403])
            self.assertEqual(
                request("/api/score", PAYLOAD, os.environ["TRACELAB_ML_TOKEN"])[0], 200
            )

    def test_standalone(self):
        with HTTPServer(
            ("127.0.0.1", 0), standalone_server.TraceLabApiHandler
        ) as server:
            thread = threading.Thread(target=server.serve_forever, daemon=True)
            thread.start()

            def request(route, body=None, token=None):
                req = urllib.request.Request(
                    f"http://127.0.0.1:{server.server_port}{route}",
                    json.dumps(body).encode() if body is not None else None,
                    {
                        "Content-Type": "application/json",
                        "Authorization": f"Bearer {token}",
                    },
                )
                try:
                    with urllib.request.urlopen(req, timeout=10) as response:
                        return response.status, json.load(response)
                except urllib.error.HTTPError as exc:
                    with exc:
                        return exc.code, json.load(exc)

            try:
                self.check_endpoints(request)
                self.assertEqual(request("/bad")[0], 404)
            finally:
                server.shutdown()
                thread.join()

    if not sys.flags.no_site:

        def test_fastapi(self):
            from fastapi.testclient import TestClient
            from main import app

            with TestClient(app, client=("127.0.0.1", 12345)) as client:

                def request(route, body=None, token=None):
                    response = client.request(
                        "GET" if body is None else "POST",
                        route,
                        json=body,
                        headers={"Authorization": f"Bearer {token}"},
                    )
                    return response.status_code, response.json()

                self.check_endpoints(request)
                with patch.object(model, "SKLEARN_AVAILABLE", False):
                    self.check_endpoints(request)


if __name__ == "__main__":
    unittest.main()
