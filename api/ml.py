"""Production WSGI endpoint. No database, raw evidence or browser credentials required."""

import json
import os

# Keep per-request CPU use bounded on the serverless runtime.
for key in ("OMP_NUM_THREADS", "OPENBLAS_NUM_THREADS", "MKL_NUM_THREADS"):
    os.environ[key] = "1"

from ml_service import scoring  # noqa: E402


def app(environ, start_response):
    def respond(status, data):
        body = json.dumps(data, separators=(",", ":"), allow_nan=False).encode()
        start_response(status, [
            ("Content-Type", "application/json"),
            ("Cache-Control", "private, no-store"),
            ("Content-Length", str(len(body))),
            ("X-Content-Type-Options", "nosniff"),
        ])
        return [body]

    method = environ.get("REQUEST_METHOD")
    if method == "GET":
        health = scoring.health()
        health["configured"] = len(os.environ.get("TRACELAB_ML_TOKEN", "")) >= 32
        return respond("200 OK", health)
    if method != "POST":
        return respond("405 Method Not Allowed", {"error": "Unsupported method"})
    # A serverless proxy may connect from loopback. Always require a secret.
    if not scoring.authorized(environ.get("HTTP_AUTHORIZATION", ""), local=False):
        return respond("401 Unauthorized", {"error": "Scoring authorization required"})
    if environ.get("CONTENT_TYPE", "").split(";")[0].lower() != "application/json":
        return respond("415 Unsupported Media Type", {"error": "JSON required"})
    try:
        length = int(environ.get("CONTENT_LENGTH") or "0")
        if not 0 < length <= 4 * 1024 * 1024:
            return respond("413 Content Too Large", {"error": "Invalid scoring batch size"})
        body = environ["wsgi.input"].read(length)
        if len(body) != length:
            raise ValueError
        data = scoring.score(json.loads(body))
    except (ValueError, OverflowError, RecursionError):
        return respond("422 Unprocessable Entity", {"error": "Invalid scoring batch"})
    return respond("200 OK", data)
