"""Exercise the deployed WSGI contract, including the PHP client, on loopback."""
import io
import json
import os
from pathlib import Path
import secrets
import subprocess
import sys
import tempfile
import threading
import unittest
from unittest.mock import patch
from wsgiref.simple_server import make_server

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT))
from api.ml import app


class HostedScoring(unittest.TestCase):
    def request(self, token="", body=b"{}", method="POST", length=None):
        env = {"REQUEST_METHOD": method, "HTTP_AUTHORIZATION": "Bearer " + token,
               "CONTENT_TYPE": "application/json", "CONTENT_LENGTH": str(len(body) if length is None else length),
               "wsgi.input": io.BytesIO(body), "REMOTE_ADDR": "127.0.0.1"}
        status = []
        data = b"".join(app(env, lambda code, headers: status.append(code)))
        return int(status[0].split()[0]), json.loads(data)

    def test_service_contract(self):
        with patch.dict(os.environ, TRACELAB_ML_TOKEN=""):
            self.assertEqual(self.request()[0], 401)
            self.assertFalse(self.request(method="GET")[1]["configured"])
        key = secrets.token_urlsafe(48)
        with patch.dict(os.environ, TRACELAB_ML_TOKEN=key):
            status, health = self.request(method="GET")
            self.assertEqual(status, 200)
            self.assertTrue(health["configured"])
            self.assertEqual(health["engine"], "ISOLATION_FOREST")
            self.assertNotIn(key, str(health))
            self.assertEqual(self.request("invalid")[0], 401)
            self.assertEqual(self.request(key, length=4194305)[0], 413)
            self.assertEqual(self.request(key)[0], 422)
            self.assertEqual(self.request(key, method="PUT")[0], 405)

    def test_php_mentor(self):
        with tempfile.TemporaryDirectory() as folder, patch.dict(os.environ, TRACELAB_ML_TOKEN=secrets.token_urlsafe(48)):
            with make_server("127.0.0.1", 0, app) as server:
                thread = threading.Thread(target=server.serve_forever, daemon=True)
                thread.start()
                env = {k: v for k, v in os.environ.items() if k not in ("POSTGRES_URL", "DATABASE_URL", "VERCEL", "VERCEL_URL")}
                env.update(APP_ENV="test", TRACELAB_SQLITE_PATH=str(Path(folder) / "mentor.sqlite"),
                           TRACELAB_ML_URL=f"http://127.0.0.1:{server.server_port}/api/ml")
                try:
                    subprocess.run(["php", "tests/test_hosted_ml.php"], cwd=ROOT, env=env, check=True, timeout=45)
                finally:
                    server.shutdown()
                    thread.join()


if __name__ == "__main__":
    unittest.main()
