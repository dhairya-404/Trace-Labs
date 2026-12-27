"""Black-box business and session regression tests. Only local, disposable storage."""

import os
import re
import secrets
import socket
import subprocess
import tempfile
import time
import unittest
from pathlib import Path
from urllib.parse import urlsplit

import httpx

ROOT = Path(__file__).resolve().parents[1]
ROLES = ["Investigator", "Lead Examiner", "Incident Responder", "Threat Intel Analyst", "Faculty Evaluator"]


def token(client, path="/investigations"):
    page = client.get(path)
    assert page.status_code == 200
    if 'name="csrf-token"' in page.text:
        return page.text.split('name="csrf-token" content="')[1].split('"')[0]
    return page.text.split('name="csrf_token" value="')[1].split('"')[0]


class TestLocalHTTP(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        env = os.environ.copy()
        url = env.get("DATABASE_URL") or env.get("POSTGRES_URL")
        if env.get("APP_ENV") != "test" or env.get("VERCEL"):
            raise RuntimeError("APP_ENV=test is required on an isolated machine.")
        if url:
            parts = urlsplit(url)
            if parts.hostname != "127.0.0.1" or not parts.path.startswith("/audit_http_"):
                raise RuntimeError("Requires a fresh, disposable local audit_http_* database.")
        cls.tmp = tempfile.TemporaryDirectory()
        cls.addClassCleanup(cls.tmp.cleanup)
        env.update(
            TRACELAB_ENABLE_DEMO_ACCOUNTS="0",
            TRACELAB_INTAKE_ADMIN_USER_IDS="1",
            TRACELAB_SQLITE_PATH=str(Path(cls.tmp.name) / "http.sqlite"),
            TRACELAB_ML_URL="",
            APP_SECRET=secrets.token_hex(32),
        )
        with socket.socket() as sock:
            sock.bind(("127.0.0.1", 0))
            address = f"127.0.0.1:{sock.getsockname()[1]}"
        cls.base = "http://" + address
        cls.log = tempfile.TemporaryFile()
        cls.addClassCleanup(cls.log.close)
        cls.server = subprocess.Popen(
            ["php", "-d", "upload_max_filesize=10M", "-d", "post_max_size=12M",
             "-d", f"session.save_path={cls.tmp.name}", "-d", "log_errors=1",
             "-S", address, "-t", "public"],
            cwd=ROOT, env=env, stdout=cls.log, stderr=cls.log,
        )
        cls.addClassCleanup(cls.stop)
        for _ in range(60):
            try:
                if httpx.get(cls.base + "/logs", trust_env=False).status_code == 200:
                    break
            except httpx.ConnectError:
                time.sleep(0.1)
        else:
            raise RuntimeError("Server did not start")
        cls.clients = []
        cls.ids = []
        for i, role in enumerate(ROLES):
            c = httpx.Client(base_url=cls.base, trust_env=False, timeout=30)
            cls.addClassCleanup(c.close)
            cls.clients.append(c)
            pw = secrets.token_hex(24)
            if i == 0:
                cls.first_password = pw
            r = c.post("/register", data=dict(
                name="Synthetic Twin", email=f"role{i}@example.test", role=role,
                password=pw, password_confirm=pw, csrf_token=token(c, "/register")))
            if r.status_code != 302:
                raise AssertionError(f"Registration failed for {role}: {r.status_code}")
            cls.ids.append(r.headers["location"].split("/")[2])

    @classmethod
    def stop(cls):
        cls.server.terminate()
        cls.server.wait(timeout=20)
        cls.log.seek(0)
        for line in cls.log:
            if any(word in line for word in (b"PHP Warning", b"PHP Fatal", b"PHP Notice")):
                # Include source and diagnostic category only. Logs can contain request data.
                location = re.search(rb"([\w.-]+\.php) on line (\d+)", line)
                category = re.search(rb"PHP (Warning|Fatal error|Notice):\s+([\w:]+)", line)
                where = location.groups() if location else "startup"
                kind = category.groups() if category else "PHP"
                raise AssertionError(f"Unexpected diagnostic {kind} at {where}")

    def test_roles_and_ownership(self):
        for i,c in enumerate(self.clients):
            for desk in ["examiner", "responder", "intel", "auditor"]:
                self.assertEqual(c.get("/desk/"+desk).status_code, 200)
            self.assertEqual(c.get("/inquiries").status_code, 200 if i == 0 else 403)
            if not i:
                continue
            other = "/investigations/"+self.ids[0]
            for route in ["","/analytics/data","/import","/graph","/graph/data","/timeline",
                          "/timeline/data","/events/1","/detections","/report","/report/json"]:
                self.assertEqual(c.get(other+route).status_code, 403, route)
            for route in [other+"/import",other+"/detections/rerun","/inquiries/1/dispatch","/inquiries/1/status"]:
                self.assertEqual(c.post(route,data={"csrf_token":token(c)}).status_code,403,route)
            for route in ["/api/onboarding/complete","/api/onboarding/reset","/investigations",
                          "/investigations/"+self.ids[i]+"/import","/investigations/"+self.ids[i]+"/detections/rerun"]:
                self.assertEqual(c.post(route).status_code,403,route)
            self.assertEqual(c.get("/investigations/"+self.ids[i]+"oops").status_code,404)

    def test_anonymous_intake_and_login(self):
        with httpx.Client(base_url=self.base, trust_env=False, timeout=30) as c:
            self.assertEqual(c.get("/health").status_code, 200)
            result = c.post("/inquiries", json=dict(
                csrf_token=token(c, "/"), company="QA", contact_email="intake@example.test",
                details="Synthetic incident review", urgency="insider", sources=["windows", "firewall", "cloud"]))
            self.assertEqual(result.status_code, 201)
            self.assertGreater(result.json()["id"], 0)
            self.assertIn(result.json()["docket_code"], self.clients[0].get("/inquiries").text)
            demo = c.post("/login", data=dict(csrf_token=token(c, "/login"),
                          email="analyst@tracelab.local", password=secrets.token_hex(12)))
            self.assertEqual(demo.status_code, 401)
            self.assertIn("local demo", demo.text)
            login = c.post("/login", data=dict(csrf_token=token(c, "/login"),
                           email="role0@example.test", password=self.first_password))
            self.assertEqual(login.status_code, 302)
            self.assertEqual(c.get("/investigations").status_code, 200)

    def test_dispatch(self):
        admin, assignee, other = self.clients[:3]
        csrf = token(admin)
        self.assertEqual(admin.post("/inquiries",data={"csrf_token":csrf}).status_code,422)
        r = admin.post("/inquiries",json=dict(
            csrf_token=csrf,company="Test Org",contact_email="intake@example.test",
            details="Synthetic case details",urgency="critical",sources=["web"]))
        self.assertEqual(r.status_code,201)
        key = r.json()["docket_code"]
        endpoint = "/inquiries/"+str(r.json()["id"])
        listing = admin.get("/inquiries?status=NEW").text
        for i in range(5):
            self.assertIn(f"role{i}@example.test",listing)
        for action in ("dispatch","status"):
            self.assertEqual(admin.post(endpoint+"/"+action).status_code,403)
        def assign(user):
            return admin.post(endpoint+"/dispatch",data=dict(csrf_token=csrf,assigned_user_id=user))
        self.assertEqual(assign(999999).status_code,422)
        self.assertEqual(assign(2).status_code,302)
        self.assertEqual(assign(3).status_code,409)
        self.assertIn(key,assignee.get("/investigations").text)
        self.assertNotIn(key,other.get("/investigations").text)
        self.assertIn(key,admin.get("/inquiries?status=ASSIGNED").text)
        for status,expected in [("unsupported",422),("NEW",409),("CLOSED",302)]:
            self.assertEqual(admin.post(endpoint+"/status",data=dict(
                csrf_token=csrf,status=status,assigned_to="spoof")).status_code,expected)
        self.assertEqual(assign(3).status_code,409)
        self.assertIn(key,admin.get("/inquiries?status=CLOSED").text)
        report = assignee.get(f"/investigations/{max(map(int,self.ids))+1}/report/json")
        self.assertEqual(report.status_code,200)
        self.assertNotIn("intake@example.test",report.text)
        self.assertNotIn("Synthetic case details",report.text)

    def test_upload_boundaries(self):
        c=self.clients[0]
        path="/investigations/"+self.ids[0]
        csrf=token(c)
        def upload(files):
            return c.post(path+"/import",data=dict(csrf_token=csrf),
                          files=[("log_files[]",(name,b,"text/plain")) for name,b in files])
        good=b"timestamp,account,action\n2026-11-07T02:14:05Z,qa,login_failed\n"
        self.assertEqual(upload([("empty.csv",b"")]).status_code,422)
        self.assertEqual(upload([("bad.exe",good)]).status_code,422)
        self.assertEqual(upload([("wrong.csv",b"nonsense")]).status_code,422)
        self.assertEqual(upload([("good.csv",good),("bad.csv",b"invalid")]).status_code,302)
        self.assertEqual(upload([("copy.csv",good)]).status_code,409)
        data=c.get(path+"/report/json").json()
        self.assertEqual(data["summary_metrics"]["total_events_normalized"],1)
        event=data["full_event_timeline"][0]["id"]
        self.assertEqual(c.get(f"/investigations/{self.ids[1]}/events/{event}").status_code,403)
        self.assertEqual(self.clients[1].get(f"/investigations/{self.ids[1]}/events/{event}").status_code,404)
        self.assertEqual(c.get(path+"/events/"+str(event)).status_code,200)
        if not os.getenv("VERCEL_URL"):
            boundary=b"\n"*(10*1024*1024-len(good))
            self.assertEqual(upload([("too-big.csv",good+boundary+b" ")]).status_code,413)
            # JSON whitespace exercises the exact size limit without generating millions of records.
            record=b'{"timestamp":"2026-05-01T12:00:00Z","action":"read"}'
            self.assertEqual(upload([("max.json",record.ljust(10*1024*1024,b" "))]).status_code,302)

    def test_validation(self):
        c=self.clients[3]
        csrf=token(c)
        for title in [" ","X"*256]:
            self.assertEqual(c.post("/investigations",data=dict(title=title,csrf_token=csrf)).status_code,422)
        self.assertEqual(c.post("/investigations",json=dict(title=[],csrf_token=csrf)).status_code,400)
        self.assertEqual(c.get("/investigations/999999").status_code,404)
        self.assertEqual(c.get("/investigations/"+self.ids[3]+"/analytics/data?category=bad").status_code,422)
        self.assertEqual(c.get("/investigations").headers["cache-control"].find("no-store")>=0,True)
        with httpx.Client(base_url=self.base,trust_env=False) as anonymous:
            csrf=token(anonymous,"/register")
            for pw in ["p"*73,"a"*12+"\x00"]:
                r=anonymous.post("/register",data=dict(name="User",email="bad@example.test",password=pw,
                                                       password_confirm=pw,csrf_token=csrf))
                self.assertEqual(r.status_code,400)

    def test_z_signout(self):
        c=self.clients[-1]
        csrf=token(c)
        self.assertEqual(c.get("/logout").status_code,405)
        self.assertEqual(c.post("/logout").status_code,403)
        self.assertEqual(c.get("/investigations").status_code,200)
        with httpx.Client(base_url=self.base,trust_env=False,cookies=c.cookies) as prior:
            self.assertEqual(c.post("/logout",data=dict(csrf_token=csrf)).status_code,302)
            for client in (c,prior):
                self.assertEqual(client.get("/investigations/"+self.ids[-1]+"/report/json").status_code,401)


if __name__=="__main__":
    unittest.main()
