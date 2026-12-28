"""Context-calibrated forensic triage with an explicitly identified IF component.

The context score is a policy, not learned probabilities. The forest estimates
relative novelty against an automatically selected, unlabelled reference
subset of this investigation. Neither component proves malicious activity.
"""
from bisect import bisect_left, bisect_right
from collections import Counter, defaultdict
from datetime import datetime, timezone
from math import cos, log1p, pi, sin
from typing import Any

try:
    from sklearn.ensemble import IsolationForest

    SKLEARN_AVAILABLE = True
except ImportError:
    SKLEARN_AVAILABLE = False

Event = dict[str, Any]
ENGINE = "CONTEXTUAL_IF_V2"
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
    "audit_log_cleared": 9,
}
AUTH_ACTIONS = {"login", "login_failed", "login_success", "authentication", "logon"}
FAILURES = {"failed", "failure", "fail", "denied", "deny", "blocked", "error"}
DESTRUCTIVE = {"shadow_copy_delete", "audit_log_cleared"}
UNKNOWN = {"", "-", "unknown", "anonymous", "unassigned"}
UNKNOWN_SOURCE = UNKNOWN | {"0.0.0.0", "::"}
THRESHOLD = 0.70
BURST_WINDOW = 120
FOLLOW_ON_WINDOW = 1800
NEW_SOURCE_WINDOW = 3600
FEATURE_COUNT = 12


def utc_time(value: str) -> datetime:
    dt = datetime.fromisoformat(value.replace("Z", "+00:00"))
    return dt.astimezone(timezone.utc) if dt.tzinfo else dt.replace(tzinfo=timezone.utc)


def known_account(event: Event) -> str | None:
    account = event.get("account", "").strip()
    return account if account.lower() not in UNKNOWN else None


def failure(event: Event) -> bool:
    return event["status"].lower() in FAILURES or event["action"].lower() == "login_failed"


def sequence_context(events: list[Event], times: list[datetime], actions: list[str]) -> tuple[list[bool], list[bool], list[int]]:
    """Retrospective, bounded windows. Do not infer attacker identity from an IP.

    Mark all failures participating in a 3+ failure window (not just the last
    attempt), the subsequent successful authentication, and sensitive follow-on
    activity within 30 minutes of that successful authentication. Stable input
    order is preserved independently of chronological processing.
    """
    accounts: dict[str, list[int]] = defaultdict(list)
    for i, event in enumerate(events):
        account = known_account(event)
        if account is not None:
            accounts[account].append(i)
    burst = [False] * len(events)
    follow_on = [False] * len(events)
    recent = [0] * len(events)
    def mark_cluster(indices: list[int], timestamps: list[float]) -> None:
        # Difference array marks every member of overlapping windows in O(n log n).
        delta = [0] * (len(indices) + 1)
        for j, ts in enumerate(timestamps):
            left = bisect_left(timestamps, ts - BURST_WINDOW, 0, j + 1)
            if j - left + 1 >= 3:
                delta[left] += 1
                delta[j + 1] -= 1
        active = 0
        for j, i in enumerate(indices):
            active += delta[j]
            burst[i] = active > 0

    for indices in accounts.values():
        indices.sort(key=lambda i: (times[i], events[i]["id"]))
        failed_indices: list[int] = []
        prior_failures: list[float] = []
        start = 0
        last_suspicious_login: float | None = None
        for i in indices:
            ts = times[i].timestamp()
            while start < len(prior_failures) and prior_failures[start] < ts - BURST_WINDOW:
                start += 1
            recent[i] = len(prior_failures) - start
            if actions[i] in AUTH_ACTIONS:
                if failure(events[i]):
                    failed_indices.append(i)
                    prior_failures.append(ts)
                elif events[i]["status"].lower() == "success":
                    mark_cluster(failed_indices, prior_failures)
                    if recent[i] >= 3:
                        burst[i] = True
                        last_suspicious_login = ts
                    failed_indices = []
                    prior_failures = []
                    start = 0
            if last_suspicious_login is not None and 0 <= ts - last_suspicious_login <= FOLLOW_ON_WINDOW:
                follow_on[i] = RISK.get(actions[i], 3) >= 7
        mark_cluster(failed_indices, prior_failures)
    return burst, follow_on, recent


def context_policy(action: str, failed: bool, off_hours: bool, burst: bool, follow_on: bool, unfamiliar_identity: bool) -> tuple[float, bool, list[str]]:
    """Strong context can independently justify review; moderate risk needs novelty."""
    risk = RISK.get(action, 3)
    reasons: list[str] = []
    if burst:
        reasons.append("Authentication failure cluster or success after repeated failures (same account, 120s)")
    if follow_on:
        reasons.append("Sensitive operation within 30 minutes of a suspicious authentication sequence")
    if action in DESTRUCTIVE:
        reasons.append("Destructive or audit-log operation; verify authorization")
    if risk >= 7 and off_hours:
        reasons.append("High-impact operation outside 06:00–21:00 UTC")
    if risk >= 7 and unfamiliar_identity:
        reasons.append("Account absent from lower-risk reference or recently observed source change")
    if burst or follow_on:
        return 0.93, True, reasons
    if action in DESTRUCTIVE:
        return 0.88, True, reasons
    if risk >= 7 and off_hours and unfamiliar_identity:
        return 0.84, True, reasons
    if risk >= 7:
        # Legitimate maintenance at established identities is common. A
        # sensitive operation alone (even at night) cannot be elevated solely
        # by a relative outlier score. Daytime source/account changes provide
        # moderate corroborating context; novelty must still be exceptional.
        return 0.63 if unfamiliar_identity else 0.50, False, reasons or ["High-impact operation; authorization is unknown"]
    if failed:
        return 0.40 if off_hours else 0.25, False, ["Isolated failure or denial"]
    return 0.10 if off_hours else 0.05, False, []


class TraceLabAnomalyDetector:
    def __init__(self):
        self.engine = ENGINE if SKLEARN_AVAILABLE else "HEURISTIC_PYTHON"

    def fit_and_score(self, events: list[Event]) -> list[Event]:
        if not events:
            return []
        times = [utc_time(event["timestamp"]) for event in events]
        actions = [event["action"].lower() for event in events]
        if self.engine != ENGINE:
            return self._fallback(events, times, actions)
        accounts = Counter(e.get("account", "") for e in events)
        addresses = Counter(e.get("ip_address", "") for e in events)
        action_counts = Counter(actions)
        bursts, follow_ons, recent = sequence_context(events, times, actions)
        # Build an observational identity reference from lower-impact events
        # that did not participate in an authentication cluster. Absence from
        # this finite reference is not a statement about real-world identity.
        reference_accounts: set[str] = set()
        reference_sources: dict[str, dict[str, float]] = defaultdict(dict)
        for i, event in enumerate(events):
            account = known_account(event)
            source = event.get("ip_address", "").strip()
            if account is not None and not bursts[i] and RISK.get(actions[i], 3) < 7:
                reference_accounts.add(account)
                if source and source.lower() not in UNKNOWN_SOURCE:
                    first = times[i].timestamp()
                    prior = reference_sources[account].get(source)
                    reference_sources[account][source] = first if prior is None else min(first, prior)
        # The two earliest distinct sources suffice for an O(1) lookup of
        # the earliest *other* source at each event, even for very large cases.
        earliest_sources = {
            account: sorted(sources.items(), key=lambda item: (item[1], item[0]))[:2]
            for account, sources in reference_sources.items()
        }
        features, contexts = [], []
        for i, event in enumerate(events):
            dt, action = times[i], actions[i]
            hour = dt.hour + dt.minute / 60
            off_hours = dt.hour < 6 or dt.hour >= 21
            failed = failure(event)
            risk = RISK.get(action, 3)
            account = known_account(event)
            source = event.get("ip_address", "").strip()
            # A source first seen moments before a sensitive action is not
            # established merely because the user logged in from it. Require
            # an earlier different source for a known account; exclude absent
            # identifiers and never treat a source change as proof of attack.
            now = dt.timestamp()
            sources = reference_sources.get(account, {})
            first = sources.get(source)
            observed_before = first is not None and first <= now
            cutoff = first if observed_before else now
            recent_change = bool(source and source.lower() not in UNKNOWN_SOURCE
                and (not observed_before or now - first <= NEW_SOURCE_WINDOW)
                and any(other != source and t < cutoff for other, t in earliest_sources.get(account, [])))
            unfamiliar = bool(reference_accounts and account is not None and (
                account not in reference_accounts or recent_change
            ))
            contexts.append(context_policy(action, failed, off_hours, bursts[i], follow_ons[i], unfamiliar))
            features.append([
                sin(2 * pi * hour / 24), cos(2 * pi * hour / 24),
                int(off_hours), int(dt.weekday() >= 5), int(failed), risk,
                log1p(accounts[event.get("account", "")]),
                log1p(addresses[event.get("ip_address", "")]),
                log1p(action_counts[action]), min(recent[i], 20),
                int(bursts[i]), int(follow_ons[i]),
            ])
        # This unlabelled subset is only a lower-risk reference, not certified
        # normal behavior. Avoid fitting the reference on strong context where
        # possible. With sparse evidence, use the whole case and disclose it.
        reference = [
            row for row, context, action in zip(features, contexts, actions)
            if not context[1] and RISK.get(action, 3) < 7
        ]
        limited = len(reference) < 8
        if len(reference) < 2:
            reference = features
            limited = True
        forest = IsolationForest(n_estimators=100, contamination="auto", random_state=42, n_jobs=1)
        forest.fit(sorted(reference))
        raw_reference = sorted(float(-v) for v in forest.score_samples(reference))
        raw_scores = -forest.score_samples(features)
        decisions = forest.decision_function(features)
        results = []
        for i, (raw, decision) in enumerate(zip(raw_scores, decisions)):
            raw = float(raw)
            # Midrank handles identical observations without manufacturing a
            # 100th-percentile outlier. Novelty is relative, not probability.
            left = bisect_left(raw_reference, raw)
            right = bisect_right(raw_reference, raw)
            novelty = (left + right) / (2 * len(raw_reference))
            context, strong, reasons = contexts[i]
            # A strong explainable context survives even if an attack cluster
            # has become common within the investigation. Ordinary outliers
            # cannot cross the review threshold on novelty alone.
            combined = 0.70 * context + 0.30 * novelty
            score = max(THRESHOLD, combined) if strong else combined
            score = round(score, 3)
            flagged = score >= THRESHOLD
            details = reasons.copy()
            details.append(f"Relative Isolation Forest novelty {novelty:.2f}; contextual risk {context:.2f}")
            if limited:
                details.append("Limited reference set; interpret novelty cautiously")
            if not flagged:
                details.append("Below contextual review threshold")
            results.append({
                "event_id": events[i]["id"], "anomaly_score": round(score, 3),
                "is_anomaly": flagged, "decision_score": round(float(decision), 5),
                "model_novelty": round(novelty, 3), "context_score": context,
                "strong_context": strong, "reference_limited": limited,
                "plain_english_signal": "; ".join(details),
            })
        return results

    @staticmethod
    def _fallback(events: list[Event], times: list[datetime], actions: list[str]) -> list[Event]:
        """Preserve the original explicitly identified dependency-free heuristic."""
        results = []
        for i, (event, dt, action) in enumerate(zip(events, times, actions)):
            off_hours = dt.hour < 6 or dt.hour >= 21
            failed = event["status"].lower() in FAILURES
            # Use original risk map behavior for compatibility.
            risk = 3 if action == "audit_log_cleared" else RISK.get(action, 3)
            reasons = []
            if off_hours:
                reasons.append(f"Off-hours activity ({dt.hour:02}:00 UTC)")
            if failed:
                reasons.append("Failure or denial status")
            if risk >= 7:
                reasons.append("High-impact operation")
            score = min(0.98, 0.15 + 0.35 * off_hours + 0.25 * failed + 0.40 * (risk >= 7))
            results.append({"event_id": event["id"], "anomaly_score": round(score, 3),
                "is_anomaly": score >= 0.70, "decision_score": None,
                "plain_english_signal": "; ".join(reasons) or "Below review threshold"})
        return results
