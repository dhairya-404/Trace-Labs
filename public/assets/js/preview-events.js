// Synthetic 18 Dec fixture. Scores reflect the original 13-event batch.
const events = [
  {
    "t": "02:10:00",
    "action": "login failed",
    "user": "demoops",
    "ip": "198.51.100.12",
    "host": "demo-ssh",
    "file": "ssh-burst.log",
    "line": 1,
    "sha": "1e1c7f14f4c34fb6e3c85bb980377ced4f12996d5e610c743aa9dc82bdb343ac",
    "alerts": [
      "Review login_failed by 'demoops' at 2026-12-18 02:10:00 UTC (non-private source 198.51.100.12). Window: 21:00 to 06:00 UTC, end excluded."
    ]
  },
  {
    "t": "02:10:10",
    "action": "login failed",
    "user": "demoops",
    "ip": "198.51.100.12",
    "host": "demo-ssh",
    "file": "ssh-burst.log",
    "line": 2,
    "sha": "1e1c7f14f4c34fb6e3c85bb980377ced4f12996d5e610c743aa9dc82bdb343ac",
    "alerts": [
      "Review login_failed by 'demoops' at 2026-12-18 02:10:10 UTC (non-private source 198.51.100.12). Window: 21:00 to 06:00 UTC, end excluded."
    ]
  },
  {
    "t": "02:10:20",
    "action": "login failed",
    "user": "demoops",
    "ip": "198.51.100.12",
    "host": "demo-ssh",
    "file": "ssh-burst.log",
    "line": 3,
    "sha": "1e1c7f14f4c34fb6e3c85bb980377ced4f12996d5e610c743aa9dc82bdb343ac",
    "alerts": [
      "Review login_failed by 'demoops' at 2026-12-18 02:10:20 UTC (non-private source 198.51.100.12). Window: 21:00 to 06:00 UTC, end excluded."
    ]
  },
  {
    "t": "02:10:30",
    "action": "login success",
    "user": "demoops",
    "ip": "198.51.100.12",
    "host": "demo-ssh",
    "file": "ssh-burst.log",
    "line": 4,
    "sha": "1e1c7f14f4c34fb6e3c85bb980377ced4f12996d5e610c743aa9dc82bdb343ac",
    "alerts": [
      "Account 'demoops' had 3 failed authentications within 120 seconds before a successful login. Verify the sources and user activity.",
      "Isolation Forest · 0.555",
      "Review login_success by 'demoops' at 2026-12-18 02:10:30 UTC (non-private source 198.51.100.12). Window: 21:00 to 06:00 UTC, end excluded."
    ]
  },
  {
    "t": "03:00:00",
    "action": "audit log cleared",
    "user": "unknown",
    "ip": "0.0.0.0",
    "host": "DEMO-WINDOWS",
    "file": "windows-audit.xml",
    "line": 1,
    "sha": "2a1b02f6afbde8fa1a33b3f0663edacd96b8748eed1fcb9a7062a3522ae8f85f",
    "alerts": [
      "Review audit_log_cleared by 'unknown' at 2026-12-18 03:00:00 UTC (sensitive operation). Window: 21:00 to 06:00 UTC, end excluded.",
      "Check whether clearing the Windows audit log on 'DEMO-WINDOWS' was authorized.",
      "Isolation Forest · 0.594"
    ]
  },
  {
    "t": "10:00:00",
    "action": "login success",
    "user": "demo.lee",
    "ip": "192.0.2.12",
    "host": "DEMO-WS",
    "file": "quiet-shift.csv",
    "line": 2,
    "sha": "3285ce6daabed18faa9eefd12eed462d37190cb1803706853368ed5e1352714a",
    "alerts": []
  },
  {
    "t": "10:12:00",
    "action": "file read",
    "user": "demo.lee",
    "ip": "192.0.2.12",
    "host": "DEMO-WS",
    "file": "quiet-shift.csv",
    "line": 3,
    "sha": "3285ce6daabed18faa9eefd12eed462d37190cb1803706853368ed5e1352714a",
    "alerts": []
  },
  {
    "t": "10:20:00",
    "action": "http get",
    "user": "anonymous",
    "ip": "192.0.2.14",
    "host": "WEB-EDGE",
    "file": "web-errors.w3c",
    "line": 2,
    "sha": "714551ae295b37c250476667dd6d65c8ca80471acb5a9d773c48630ef0d0468d",
    "alerts": []
  },
  {
    "t": "10:21:00",
    "action": "http get",
    "user": "anonymous",
    "ip": "192.0.2.14",
    "host": "WEB-EDGE",
    "file": "web-errors.w3c",
    "line": 3,
    "sha": "714551ae295b37c250476667dd6d65c8ca80471acb5a9d773c48630ef0d0468d",
    "alerts": []
  },
  {
    "t": "10:22:00",
    "action": "network traffic",
    "user": "anonymous",
    "ip": "192.0.2.16",
    "host": "DEV-UNKNOWN",
    "file": "firewall-volume.csv",
    "line": 2,
    "sha": "a40cda5789bdbd4bc1d2bec69263b7e07d6e648c148a72d15d6822dca3533150",
    "alerts": []
  },
  {
    "t": "10:24:00",
    "action": "data export",
    "user": "anonymous",
    "ip": "192.0.2.16",
    "host": "DEV-UNKNOWN",
    "file": "firewall-volume.csv",
    "line": 3,
    "sha": "a40cda5789bdbd4bc1d2bec69263b7e07d6e648c148a72d15d6822dca3533150",
    "alerts": [
      "Review the reported export by 'anonymous' and verify its destination and authorization."
    ]
  },
  {
    "t": "10:25:00",
    "action": "container stdout",
    "user": "anonymous",
    "ip": "0.0.0.0",
    "host": "DEV-UNKNOWN",
    "file": "container-worker.jsonl",
    "line": 1,
    "sha": "1699bda42e0d4c4f4ce51f1312b5e171b3be5df61e328e6fd003a92468f75d72",
    "alerts": []
  },
  {
    "t": "10:26:00",
    "action": "container stderr",
    "user": "anonymous",
    "ip": "0.0.0.0",
    "host": "DEV-UNKNOWN",
    "file": "container-worker.jsonl",
    "line": 2,
    "sha": "1699bda42e0d4c4f4ce51f1312b5e171b3be5df61e328e6fd003a92468f75d72",
    "alerts": []
  }
];
