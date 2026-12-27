"""Per-request Isolation Forest and an explicitly identified local heuristic."""

from collections import Counter
from datetime import datetime, timezone
from typing import Any

try:
    from sklearn.ensemble import IsolationForest

    SKLEARN_AVAILABLE = True
except ImportError:
    SKLEARN_AVAILABLE = False

Event = dict[str, Any]
RISK = {
    "login_failed": 6,
    "login_success": 1,
    "privilege_escalation": 9,
    "data_export": 8,
    "firewall_blocked": 5,
    "firewall_allowed": 1,
    "service_restart": 7,
    "file_download_bulk": 8,
    "shadow_copy_delete": 10,
}
CONTAMINATION = 0.15


def utc_time(value: str) -> datetime:
    dt = datetime.fromisoformat(value.replace("Z", "+00:00"))
    return dt.astimezone(timezone.utc) if dt.tzinfo else dt.replace(tzinfo=timezone.utc)


class TraceLabAnomalyDetector:
    def __init__(self, contamination: float = CONTAMINATION):
        self.contamination = contamination
        self.engine = "ISOLATION_FOREST" if SKLEARN_AVAILABLE else "HEURISTIC_PYTHON"

    def fit_and_score(self, events: list[Event]) -> list[Event]:
        if not events:
            return []
        accounts = Counter(e.get("account") for e in events)
        addresses = Counter(e.get("ip_address") for e in events)
        features = []
        for event in events:
            dt = utc_time(event["timestamp"])
            failed = event["status"].lower() in {
                "failed",
                "failure",
                "fail",
                "denied",
                "deny",
                "blocked",
                "error",
            }
            features.append(
                [
                    dt.hour,
                    int(dt.hour < 6 or dt.hour >= 21),
                    int(dt.weekday() >= 5),
                    int(failed),
                    RISK.get(event["action"].lower(), 3),
                    accounts[event.get("account")],
                    addresses[event.get("ip_address")],
                ]
            )

        # The fitted trees must never be shared between investigations or threads.
        decisions = None
        if self.engine == "ISOLATION_FOREST":
            forest = IsolationForest(
                n_estimators=100,
                contamination=self.contamination,
                random_state=42,
                n_jobs=1,
            )
            decisions = forest.fit(features).decision_function(features)

        results = []
        for i, row in enumerate(features):
            hour, off_hours, _, failure, risk, _, _ = row
            reasons = []
            if off_hours:
                reasons.append(f"Off-hours activity ({hour:02}:00 UTC)")
            if failure:
                reasons.append("Failure or denial status")
            if risk >= 7:
                reasons.append("High-impact operation")
            if decisions is not None:
                decision = float(decisions[i])
                score = max(0.0, min(1.0, 0.5 - decision / 0.6))
                flagged = decision < 0
            else:
                score = min(
                    0.98, 0.15 + 0.35 * off_hours + 0.25 * failure + 0.40 * (risk >= 7)
                )
                flagged = score >= 0.70
            results.append(
                {
                    "event_id": events[i]["id"],
                    "anomaly_score": round(score, 3),
                    "is_anomaly": flagged,
                    "decision_score": (
                        round(decision, 5) if decisions is not None else None
                    ),
                    "plain_english_signal": "; ".join(reasons)
                    or (
                        "Unusual combination of event features"
                        if flagged
                        else "Below review threshold"
                    ),
                }
            )
        return results
