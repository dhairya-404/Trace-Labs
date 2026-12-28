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

    /** User-facing workflow guidance. Internal access provisioning is not advertised. */
    public static function operationalScope(string $role): array
    {
        $shared = 'Read evidence, timeline, entities and dossier for cases you own or receive.';
        $private = 'Access another person’s case without an explicit assignment.';
        return [
            'Investigator' => [
                'rank'=>'Evidence specialist', 'heading'=>'Reconstruct the evidence',
                'summary'=>'Organize logs, reconstruct events and report findings.',
                'can'=>['Create cases, append evidence and run analysis.', 'Prepare/export draft dossiers and submit an owned case to a Lead Examiner.'],
                'cannot'=>['Finalize a report, record examiner reviews, triage decisions or intelligence watchlist entries.', $private],
            ],
            'Lead Examiner' => [
                'rank'=>'Senior reviewer', 'heading'=>'Review case readiness',
                'summary'=>'Review evidence quality, analysis and case readiness.',
                'can'=>[$shared, 'Request revisions or approve and export a current final dossier.'],
                'cannot'=>['Create cases, upload evidence, rerun analysis or decide another specialist’s findings.', $private],
            ],
            'Incident Responder' => [
                'rank'=>'Response specialist', 'heading'=>'Triage active findings',
                'summary'=>'Prioritize alerts and record investigation decisions.',
                'can'=>[$shared, 'Filter findings by severity and record escalated, benign, reviewed or open decisions.'],
                'cannot'=>['Create cases, upload evidence, rerun analysis, finalize reports or automatically contain devices.', $private],
            ],
            'Threat Intel Analyst' => [
                'rank'=>'Intelligence specialist', 'heading'=>'Correlate entities',
                'summary'=>'Explore accounts, IPs and devices; maintain a watchlist.',
                'can'=>[$shared, 'Search entities, pivot to relationships and record watch, investigate or cleared decisions.'],
                'cannot'=>['Create cases, upload evidence, rerun analysis, finalize reports or automatically block identifiers.', $private],
            ],
        ][$role] ?? [];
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
        return $role !== 'Investigator';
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
                'mission' => 'Review explicitly submitted case dossiers, compare evidence fingerprints and request revisions or record completion.',
                'primary_step' => 'import',
                'primary_label' => 'Evidence Manifest & Hash',
                'primary_icon' => 'bi-fingerprint',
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
                'mission' => 'Compare SHA-256 fingerprints, review scoring methods and read audit reports.',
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
                'mission' => 'Verify cryptographic provenance, review plain-English anomaly explanations, and read evidence-linked dossiers.',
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
            'primary_icon' => 'bi-fingerprint',
            'secondary_step' => 'timeline',
            'secondary_label' => 'View Timeline',
            'secondary_icon' => 'bi-clock-history',
        ];
    }
}
