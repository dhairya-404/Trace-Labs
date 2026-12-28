"""Shared service contract. Never include submitted evidence in errors or health responses."""

import hmac
import os
from typing import Any

if __package__:
    from .model import ENGINE, FEATURE_COUNT, THRESHOLD, TraceLabAnomalyDetector, utc_time
else:
    from model import ENGINE, FEATURE_COUNT, THRESHOLD, TraceLabAnomalyDetector, utc_time

MAX_BODY = 6 * 1024 * 1024
MAX_EVENTS = 10000


def authorized(header: str, local: bool) -> bool:
    token = os.environ.get("TRACELAB_ML_TOKEN", "")
    if not token:
        return local
    return len(token) >= 32 and hmac.compare_digest(
        header.encode(), f"Bearer {token}".encode()
    )


def health() -> dict[str, Any]:
    return {
        "status": "online",
        "engine": TraceLabAnomalyDetector().engine,
        "protocol": 1,
    }


def evaluation() -> dict[str, Any]:
    engine = TraceLabAnomalyDetector().engine
    return {
        "engine": engine,
        "validated": False,
        "academic_validation_metrics": None,
        "parameters": (
            {
                "n_estimators": 100,
                "contamination": "auto",
                "review_threshold": THRESHOLD,
                "method": "contextual risk plus relative Isolation Forest novelty",
                "reference": "lower-risk investigation subset, not verified clean",
                "features": FEATURE_COUNT,
                "random_seed": 42,
            }
            if engine == ENGINE
            else {"threshold": 0.70}
        ),
        "note": "No labeled validation study is available. Scores are triage signals only.",
    }


def score(payload: Any) -> dict[str, Any]:
    if not isinstance(payload, dict):
        raise ValueError
    events = payload.get("events")
    if not isinstance(events, list) or not 1 <= len(events) <= MAX_EVENTS:
        raise ValueError
    seen = set()
    for event in events:
        if not isinstance(event, dict):
            raise ValueError
        event_id = event.get("id")
        if type(event_id) is not int or event_id <= 0 or event_id in seen:
            raise ValueError
        seen.add(event_id)
        for field in ("timestamp", "action", "status", "account", "ip_address"):
            value = event.get(field, "" if field in ("account", "ip_address") else None)
            if not isinstance(value, str) or len(value) > 128:
                raise ValueError
        if not event["action"].strip() or len(event["timestamp"]) < 19:
            raise ValueError
        utc_time(event["timestamp"])
    detector = TraceLabAnomalyDetector()
    results = detector.fit_and_score(events)
    return {
        "investigation_id": payload.get("investigation_id"),
        "engine": detector.engine,
        "total_events_analyzed": len(results),
        "anomalies_detected": sum(r["is_anomaly"] for r in results),
        "results": results,
    }
