"""Internal scoring API. Run on loopback or behind a trusted HTTPS ingress."""

import json
from typing import Any

from fastapi import FastAPI, HTTPException, Request
from starlette.concurrency import run_in_threadpool

import scoring

app = FastAPI(title="TraceLab scoring", docs_url=None, redoc_url=None, openapi_url=None)
app.get("/")(scoring.health)
app.get("/api/evaluation-report")(scoring.evaluation)


@app.post("/api/score")
async def score_events(request: Request) -> dict[str, Any]:
    local = request.client is not None and request.client.host in ("127.0.0.1", "::1")
    if not scoring.authorized(request.headers.get("authorization", ""), local):
        raise HTTPException(401, "Scoring authorization required.")
    if request.headers.get("content-type", "").split(";")[0] != "application/json":
        raise HTTPException(415, "JSON required.")
    body = bytearray()
    async for chunk in request.stream():
        if len(body) + len(chunk) > scoring.MAX_BODY:
            raise HTTPException(413, "Scoring batch too large.")
        body.extend(chunk)
    try:
        return await run_in_threadpool(scoring.score, json.loads(body))
    except (ValueError, OverflowError, RecursionError):
        raise HTTPException(422, "Invalid scoring batch.") from None


if __name__ == "__main__":
    import uvicorn

    uvicorn.run(app, host="127.0.0.1", port=8001)
