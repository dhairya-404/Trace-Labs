"""Regression checks for contextual v2 scoring; no database or external network."""
from datetime import datetime, timedelta, timezone
from pathlib import Path
import sys
import unittest

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "ml_service"))
from model import SKLEARN_AVAILABLE, TraceLabAnomalyDetector

BASE = datetime(2026, 11, 2, 12, tzinfo=timezone.utc)


def row(i, seconds=0, account="a", src="s1", action="login_success", status="success"):
    return {"id": i, "timestamp": (BASE + timedelta(seconds=seconds)).isoformat(),
            "account": account, "ip_address": src, "action": action, "status": status}


def failed(i, seconds, account="a"):
    return row(i, seconds, account, action="login_failed", status="failed")


def review(events):
    return TraceLabAnomalyDetector().fit_and_score(events)


@unittest.skipUnless(SKLEARN_AVAILABLE, "Requires scikit-learn")
class ContextualRegression(unittest.TestCase):
    def test_burst_and_follow_on(self):
        events = [failed(1, 0), failed(2, 60), failed(3, 120),
                  row(4, 120), row(5, 300, action="data_export"),
                  row(6, 2000, action="data_export"), row(7, 300, account="b")]
        r = review(events)
        self.assertEqual([x["strong_context"] for x in r], [True, True, True, True, True, False, False])
        self.assertTrue(all(x["is_anomaly"] for x in r[:5]))

    def test_separated_failures_and_success_reset(self):
        ev = [failed(1, 0), failed(2, 70), failed(3, 121), row(4, 122),
              failed(5, 130), failed(6, 131), row(7, 132)]
        self.assertFalse(any(x["strong_context"] for x in review(ev)))

    def test_unknown_and_distinct_accounts(self):
        ev = [failed(1, 0, ""), failed(2, 1, "unknown"), failed(3, 2, "unknown"),
              failed(4, 3, "unknown"), failed(5, 4, "a"), failed(6, 5, "b"), failed(7, 6, "c")]
        self.assertFalse(any(x["strong_context"] for x in review(ev)))

    def test_non_auth_failures_do_not_form_authentication_cluster(self):
        ev = [row(i, i, action="file_access", status="denied") for i in range(1, 6)]
        self.assertFalse(any(x["strong_context"] for x in review(ev)))

    def test_source_change_and_established_maintenance(self):
        # Known administrator previously uses s1; sensitive action from a
        # newly observed s2 at night is a context-based review lead. Repeated
        # night maintenance from the established source is not strong context.
        night = 11 * 3600
        ev = [row(1, 0, "a", "s1"), row(2, 60, "a", "s1", "file_access"),
              row(3, night, "a", "s2"), row(4, night + 120, "a", "s2", "data_export"),
              row(5, night + 180, "a", "s1", "service_restart")]
        results = review(ev)
        self.assertTrue(results[3]["strong_context"])
        self.assertTrue(results[3]["is_anomaly"])
        self.assertFalse(results[4]["strong_context"])

    def test_missing_source_never_implies_source_change(self):
        night = 11 * 3600
        ev = [row(1, 0, "a", "s1"), row(2, 60, "a", "s1"),
              row(3, night, "a", "", "data_export"),
              row(4, night+1, "a", "0.0.0.0", "data_export")]
        self.assertFalse(any(x["strong_context"] for x in review(ev)))

    def test_varied_clean_records_not_forced_to_flag(self):
        ev = [row(i, i * 1800, f"a{i%5}", f"s{i%5}", "file_access" if i%2 else "login_success") for i in range(1, 101)]
        self.assertFalse(any(x["is_anomaly"] for x in review(ev)))

    def test_novelty_contributes_only_with_context(self):
        ev = [row(i, i * 600, f"a{i%5}", f"s{i%5}", "file_access") for i in range(1,80)]
        ev.append(row(81, 500, "a2", "s2", "data_export"))
        scores = review(ev)
        self.assertEqual(len(scores), len(ev))
        self.assertTrue(all(0 <= x["model_novelty"] <= 1 for x in scores))
        self.assertTrue(all(x["is_anomaly"] == (x["anomaly_score"] >= .70) for x in scores))
        self.assertFalse(any(x["is_anomaly"] for x in scores[:-1]))

    def test_daytime_novel_source_needs_model_novelty(self):
        events = [row(i, i*120, f"a{i%7}", f"s{i%7}", "file_access" if i%3 else "login_success") for i in range(1, 121)]
        events.extend([row(121, 15000, "a1", "new"), row(122, 15100, "a1", "new", "data_export")])
        scored = review(events)
        self.assertFalse(scored[-1]["strong_context"])
        self.assertEqual(scored[-1]["context_score"], .63)
        self.assertTrue(scored[-1]["is_anomaly"], "novelty may promote a moderate corroborated signal")

    def test_order_invariance(self):
        ev = [failed(1, 0), failed(2, 1), failed(3, 2), row(4, 3)]
        original = {x["event_id"]: x for x in review(ev)}
        reversed_ = {x["event_id"]: x for x in review(ev[::-1])}
        self.assertEqual(original, reversed_)

    def test_sparse_cases_are_explicitly_limited(self):
        result = review([row(1)])
        self.assertTrue(result[0]["reference_limited"])
        self.assertFalse(result[0]["is_anomaly"])

if __name__ == "__main__":
    unittest.main()
