<?php
declare(strict_types=1);

namespace Tracelabs\Services;

class RoleProfile
{
    /** Public enrollment offers only the four active operational roles. */
    public const PUBLIC_ROLES = ['Investigator', 'Lead Examiner', 'Incident Responder', 'Threat Intel Analyst'];

    public static function isPublicRole(string $role): bool
    {
        return in_array($role, self::PUBLIC_ROLES, true);
    }

    /** The role UI describes existing, server-enforced workflow capabilities. */
    public static function operationalScope(string $role, ?string $authority = null): array
    {
        $shared = 'Create and import into your own cases; use timelines, graphs, detections and reports.';
        $privacy = 'Cannot open another user’s private evidence or treat a finding as proof of an attack.';
        $dispatch = $authority
            ? 'Access the confidential inquiry queue and dispatch only to approved, role-compatible officers through separate staff authorization.'
            : 'No confidential client intake, case allocation or staff-permission management without separate authorization.';
        $scopes = [
            'Investigator' => [
                'rank'=>'Operational officer', 'heading'=>'Reconstruct the evidence',
                'summary'=>'General-purpose case investigator: organize logs, reconstruct activity and produce a traceable report.',
                'can'=>[$shared, 'Inspect evidence provenance and SHA-256 fingerprints; follow events and entities.'],
                'cannot'=>['Cannot record an examiner review, responder disposition or intel watchlist.', $privacy],
            ],
            'Lead Examiner' => [
                'rank'=>'Senior reviewer · dispatch if authorized', 'heading'=>'Review case readiness',
                'summary'=>'Senior review workflow: evaluate evidence completeness and current analysis; authorized leads coordinate client intake.',
                'can'=>[$shared, 'Record and revise case-readiness reviews for owned investigations; a changed manifest or analysis invalidates the old review.'],
                'cannot'=>['Cannot certify legal admissibility or record another specialist’s workflow decisions.', $privacy],
            ],
            'Incident Responder' => [
                'rank'=>'Operational officer · response', 'heading'=>'Triage active findings',
                'summary'=>'Response specialist: prioritize reported alerts and record reasoned dispositions for investigation.',
                'can'=>[$shared, 'Filter findings by severity; record escalated, benign, reviewed or open decisions.'],
                'cannot'=>['Cannot automatically block traffic, contain devices, record examiner reviews or manage an intel watchlist.', $privacy],
            ],
            'Threat Intel Analyst' => [
                'rank'=>'Operational officer · intelligence', 'heading'=>'Correlate entities',
                'summary'=>'Intelligence specialist: investigate observed accounts, IP addresses and devices and maintain a personal watchlist.',
                'can'=>[$shared, 'Search and filter entities, pivot to graphs; mark indicators watch, investigate or cleared.'],
                'cannot'=>['Cannot declare observed identifiers malicious, block them, record examiner reviews or triage dispositions.', $privacy],
            ],
        ];
        if (!isset($scopes[$role])) return [];
        $scope = $scopes[$role];
        if ($authority) {
            $scope['can'][] = $dispatch;
            $scope['cannot'][] = 'Cannot grant staff permissions or change account roles from the command center.';
        } else $scope['cannot'][] = $dispatch;
        return $scope;
    }

    public static function home(?string $role): string
    {
        return match (strtolower(trim((string)$role))) {
            'lead examiner' => '/desk/examiner',
            'incident responder' => '/desk/responder',
            'threat intel analyst' => '/desk/intel',
            'faculty evaluator' => '/desk/faculty',
            'legal auditor' => '/desk/auditor',
            default => '/investigations',
        };
    }

    public static function isReadOnly(?string $role): bool
    {
        return !self::isPublicRole((string)$role);
    }

    /**
     * Return UI theme, desk branding, and workflow emphasis for a given user role.
     */
    public static function forRole(?string $role): array
    {
        $key = strtolower(trim((string)$role));

        $profiles = [
            'lead examiner' => [
                'role' => 'Lead Examiner',
                'desk_label' => 'COMMAND & PROVENANCE DESK',
                'badge_icon' => 'bi-shield-shaded',
                'accent_hex' => '#38bdf8',
                'accent_rgb' => '56, 189, 248',
                'gradient' => 'linear-gradient(90deg, #38bdf8 0%, #0284c7 50%, #2563eb 100%)',
                'bs_color' => 'info',
                'mission' => 'Monitor personal case readiness, compare evidence fingerprints and record review decisions.',
                'primary_step' => 'import',
                'primary_label' => 'Evidence Intake & Hash',
                'primary_icon' => 'bi-file-earmark-arrow-up',
                'secondary_step' => 'report',
                'secondary_label' => 'Executive Dossier',
                'secondary_icon' => 'bi-file-earmark-text',
            ],
            'threat intel analyst' => [
                'role' => 'Threat Intel Analyst',
                'desk_label' => 'THREAT INTEL & GRAPH LAB',
                'badge_icon' => 'bi-diagram-3-fill',
                'accent_hex' => '#a855f7',
                'accent_rgb' => '168, 85, 247',
                'gradient' => 'linear-gradient(90deg, #a855f7 0%, #7e22ce 50%, #6366f1 100%)',
                'bs_color' => 'primary',
                'mission' => 'Correlate observed IPs, accounts and devices; maintain a personal indicator watchlist.',
                'primary_step' => 'graph',
                'primary_label' => 'Entity Graph Lab',
                'primary_icon' => 'bi-diagram-3',
                'secondary_step' => 'timeline',
                'secondary_label' => 'Activity Timeline',
                'secondary_icon' => 'bi-clock-history',
            ],
            'incident responder' => [
                'role' => 'Incident Responder',
                'desk_label' => 'RAPID TRIAGE & CONTAINMENT DESK',
                'badge_icon' => 'bi-lightning-charge-fill',
                'accent_hex' => '#f59e0b',
                'accent_rgb' => '245, 158, 11',
                'gradient' => 'linear-gradient(90deg, #f59e0b 0%, #ea580c 50%, #ef4444 100%)',
                'bs_color' => 'warning',
                'mission' => 'Prioritize review leads, record analyst dispositions, and investigate suspicious sequences. No automated containment.',
                'primary_step' => 'detections',
                'primary_label' => 'Triage Anomaly Flags',
                'primary_icon' => 'bi-shield-exclamation',
                'secondary_step' => 'timeline',
                'secondary_label' => 'Attack Timeline',
                'secondary_icon' => 'bi-clock-history',
            ],
            'faculty evaluator' => [
                'role' => 'Faculty Evaluator',
                'desk_label' => 'FACULTY EVALUATION LAB',
                'badge_icon' => 'bi-patch-check-fill',
                'accent_hex' => '#10b981',
                'accent_rgb' => '16, 185, 129',
                'gradient' => 'linear-gradient(90deg, #10b981 0%, #059669 50%, #14b8a6 100%)',
                'bs_color' => 'success',
                'mission' => 'Compare SHA-256 fingerprints, review scoring methods, and export audit reports.',
                'primary_step' => 'report',
                'primary_label' => 'Audit & Final Report',
                'primary_icon' => 'bi-file-earmark-check',
                'secondary_step' => 'detections',
                'secondary_label' => 'ML & Rule Metrics',
                'secondary_icon' => 'bi-cpu',
            ],
            'legal auditor' => [
                'role' => 'Legal Auditor',
                'desk_label' => 'COMPLIANCE & AUDIT DESK',
                'badge_icon' => 'bi-journal-check',
                'accent_hex' => '#10b981',
                'accent_rgb' => '16, 185, 129',
                'gradient' => 'linear-gradient(90deg, #10b981 0%, #059669 50%, #14b8a6 100%)',
                'bs_color' => 'success',
                'mission' => 'Verify cryptographic provenance, review plain-English anomaly explanations, and export review-ready JSON/PDF dossiers.',
                'primary_step' => 'report',
                'primary_label' => 'Compliance Dossier',
                'primary_icon' => 'bi-file-earmark-check',
                'secondary_step' => 'import',
                'secondary_label' => 'SHA-256 Manifest',
                'secondary_icon' => 'bi-fingerprint',
            ],
        ];

        return $profiles[$key] ?? [
            'role' => $role ?: 'Investigator',
            'desk_label' => "DETECTIVE'S INVESTIGATION DESK",
            'badge_icon' => 'bi-radar',
            'accent_hex' => '#3b82f6',
            'accent_rgb' => '59, 130, 246',
            'gradient' => 'linear-gradient(90deg, #3b82f6 0%, #2563eb 50%, #38bdf8 100%)',
            'bs_color' => 'primary',
            'mission' => 'Ingest raw logs, reconstruct chronological timelines, correlate entities, and surface explainable anomalies.',
            'primary_step' => 'import',
            'primary_label' => 'Ingest Evidence',
            'primary_icon' => 'bi-file-earmark-arrow-up',
            'secondary_step' => 'timeline',
            'secondary_label' => 'View Timeline',
            'secondary_icon' => 'bi-clock-history',
        ];
    }
}
