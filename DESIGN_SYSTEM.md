# TraceLabs — Design System (`DESIGN_SYSTEM.md`)

## 1. Design Direction
- **Personality:** Forensic Precision — high-contrast dark/light surfaces, monospace timestamps/hashes, zero visual clutter ("tools, not paintings").
- **Accessibility:** WCAG 2.2 AA minimum (`>= 4.5:1` text contrast, visible `:focus-visible` rings, semantic landmarks).

## 2. Core Tokens
- **Colors:**
  - `--bg-canvas`: `#0b1120` (dark) / `#f8fafc` (light)
  - `--bg-surface`: `#111827` (dark) / `#ffffff` (light)
  - `--accent-primary`: `#38bdf8` (cyan/forensic blue)
  - `--severity-critical`: `#ef4444` | `--severity-high`: `#f97316` | `--severity-medium`: `#eab308` | `--severity-low`: `#22c55e`
- **Typography:** `Inter` (UI) + `JetBrains Mono` (hashes, IPs, ISO-8601 timestamps).
- **Spacing & Radius:** `4px` base grid (`4, 8, 12, 16, 24, 32px`), `8px` card radius, `4px` badge radius.
