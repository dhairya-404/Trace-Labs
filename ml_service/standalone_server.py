"""Loopback-only scoring for development, including Python without site packages."""

import json
from http.server import BaseHTTPRequestHandler, HTTPServer
from typing import Any

import scoring


class TraceLabApiHandler(BaseHTTPRequestHandler):
    def _send(self, status: int, body: dict[str, Any]) -> None:
        encoded = json.dumps(body).encode()
        self.send_response(status)
        self.send_header("Content-Length", str(len(encoded)))
        self.send_header("Content-Type", "application/json; charset=utf-8")
        self.end_headers()
        self.wfile.write(encoded)

    def do_GET(self) -> None:
        if self.path == "/":
            self._send(200, scoring.health())
        elif self.path == "/api/evaluation-report":
            self._send(200, scoring.evaluation())
        else:
            self._send(404, {"error": "Unknown endpoint"})

    def do_POST(self) -> None:
        if self.path != "/api/score":
            self._send(404, {"error": "Unknown endpoint"})
            return
        if self.headers.get_content_type() != "application/json":
            self._send(415, {"error": "JSON required"})
            return
        try:
            size = int(self.headers.get("Content-Length", "0"))
            if not 0 < size <= scoring.MAX_BODY:
                self._send(413, {"error": "Invalid content length"})
                return
            self.connection.settimeout(5)
            body = self.rfile.read(size)
            if not scoring.authorized(self.headers.get("Authorization", ""), True):
                self._send(401, {"error": "Scoring authorization required"})
                return
            result = scoring.score(json.loads(body))
        except (ValueError, OverflowError, RecursionError, TimeoutError):
            self._send(422, {"error": "Invalid scoring batch"})
        else:
            self._send(200, result)


def run_server(port: int = 8001) -> None:
    with HTTPServer(("127.0.0.1", port), TraceLabApiHandler) as server:
        server.serve_forever()


if __name__ == "__main__":
    run_server()
