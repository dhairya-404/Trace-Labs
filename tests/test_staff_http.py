"""Black-box invite/authority tests. Never use a hosted database or real identities."""
import json
import os
import re
import secrets
import socket
import subprocess
import tempfile
import time
import unittest
from datetime import datetime, timedelta, timezone
from pathlib import Path
from urllib.parse import urlsplit
import httpx

ROOT = Path(__file__).resolve().parents[1]
PW = secrets.token_hex(24)
ROLE = "Investigator"


def token(c, path):
    r=c.get(path)
    assert r.status_code==200, (path,r.status_code,r.text[:200])
    return re.search(r'name="csrf_token" value="([^"]+)"',r.text).group(1)


class TestStaff(unittest.TestCase):
    def test_staff_lifecycle(self):
        env=os.environ.copy()
        url=env.get("DATABASE_URL") or env.get("POSTGRES_URL")
        if env.get("APP_ENV")!="test" or env.get("VERCEL"):
            raise RuntimeError("APP_ENV=test and local isolated environment required")
        if url:
            parts=urlsplit(url)
            if parts.hostname!="127.0.0.1" or not parts.path.startswith("/audit_http_staff_"):
                raise RuntimeError("Requires fresh disposable local audit_http_staff_* database")
        with tempfile.TemporaryDirectory() as tmp:
            env.update(TRACELAB_STAFF_MODE="0",TRACELAB_ENABLE_DEMO_ACCOUNTS="0",
                TRACELAB_SQLITE_PATH=str(Path(tmp)/"staff.sqlite"),APP_SECRET=secrets.token_hex(32),
                TRACELAB_ML_URL="")
            def php(code, data=None, extra=None):
                return subprocess.run(["php","-r","require 'tests/bootstrap.php'; "+code],cwd=ROOT,
                    env=env | (extra or {}),input=json.dumps(data),text=True,capture_output=True,check=True).stdout.strip()
            creator=r"$v=json_decode(stream_get_contents(STDIN),true); echo \Tracelabs\Models\User::create($v);"
            emails=["owner@example.test","admin@example.test","pending@example.test","lead@example.test","other@example.test"]
            ids=[]
            for email,role in zip(emails,[ROLE,ROLE,ROLE,"Lead Examiner",ROLE]):
                ids.append(int(php(creator,dict(name=email,email=email,role=role,password=PW))))
            case=int(php(r"$v=json_decode(stream_get_contents(STDIN),true);echo \Tracelabs\Models\Investigation::create($v);",dict(user_id=ids[2],title="Preserve existing case",description="Synthetic")))
            with socket.socket() as sock:
                sock.bind(("127.0.0.1",0)); address=f"127.0.0.1:{sock.getsockname()[1]}"
            base="http://"+address
            server=None
            log=tempfile.TemporaryFile()
            def start(mode, cutoff):
                nonlocal server
                se=env | dict(TRACELAB_STAFF_MODE=mode,TRACELAB_SUPER_ADMIN_EMAIL=emails[0],
                    TRACELAB_SUPER_ADMIN_USER_ID=str(ids[0]),TRACELAB_SUPER_ADMIN_CREATED_BEFORE=cutoff)
                server=subprocess.Popen(["php","-d",f"session.save_path={tmp}","-S",address,"-t","public"],
                    cwd=ROOT,env=se,stdout=log,stderr=log)
                for _ in range(80):
                    try:
                        if httpx.get(base+"/",trust_env=False).status_code==200:return
                    except httpx.ConnectError:time.sleep(.1)
                raise RuntimeError("Server did not start")
            def stop():
                nonlocal server
                if server:server.terminate();server.wait(timeout=15);server=None
            clients=[]
            def client():
                c=httpx.Client(base_url=base,trust_env=False,timeout=30);clients.append(c);return c
            def login(c,email,password=PW):
                return c.post("/login",data=dict(email=email,password=password,csrf_token=token(c,"/login")))
            def change(c,email,action,role=ROLE,confirm="1"):
                return c.post("/staff/change",data=dict(email=email,role=role,action=action,confirm=confirm,csrf_token=token(c,"/staff")))
            def invite(c,email,role):
                r=c.post("/staff/invite",data=dict(email=email,role=role,csrf_token=token(c,"/staff")))
                self.assertEqual(r.status_code,200,r.text[:200])
                return re.search(r'/register#invite=([a-f0-9]{64})',r.text).group(1)
            def redeem(c,email,secret,**more):
                d=dict(email=email,name="Invited Staff",password=PW,password_confirm=PW,invite_token=secret,csrf_token=token(c,"/register"))
                return c.post("/register",data=d | more)
            cutoff=(datetime.now(timezone.utc)+timedelta(seconds=2)).strftime("%Y-%m-%dT%H:%M:%SZ")
            try:
                # Before activation, own identity remains available; no staff management or migration.
                start("0",cutoff)
                legacy=client()
                self.assertEqual(legacy.get("/account").status_code,302)
                self.assertEqual(login(legacy,emails[2]).status_code,302)
                r=legacy.get("/account")
                self.assertEqual(r.status_code,200);self.assertIn(f'id="myAccountId">{ids[2]}<',r.text)
                self.assertNotIn(emails[0],r.text)
                self.assertEqual(legacy.get("/staff").status_code,404)
                stop()
                # Fail closed if cutoff predates existing account, and unapproved old sessions cannot bypass.
                start("1","2000-01-01T00:00:00Z")
                self.assertEqual(login(client(),emails[0]).status_code,403)
                self.assertEqual(legacy.get("/account").status_code,302)
                stop();start("1",cutoff)
                owner=client();admin=client();pending=client();lead=client();anonymous=client()
                self.assertEqual(anonymous.get("/staff").status_code,302)
                self.assertNotIn('href="/register"',anonymous.get("/").text)
                self.assertEqual(redeem(anonymous,"random@example.test","f"*64,role="Lead Examiner").status_code,403)
                self.assertEqual(login(pending,emails[2]).status_code,403)
                self.assertEqual(login(owner,emails[0],"wrong-password").status_code,401)
                self.assertEqual(login(owner,emails[0]).headers.get("location"),"/staff")
                self.assertIn("Super Admin",owner.get("/staff").text)
                self.assertNotIn(emails[0],anonymous.get("/login").text)
                self.assertEqual(owner.post("/staff/invite",data={"email":"x@example.test","role":ROLE}).status_code,403)
                self.assertEqual(change(owner,emails[1],"APPROVE",confirm="").status_code,403)
                self.assertEqual(change(owner,emails[1],"APPROVE").status_code,302)
                self.assertEqual(login(admin,emails[1]).status_code,302)
                self.assertEqual(admin.get("/staff").status_code,403)
                self.assertEqual(change(owner,emails[1],"APPOINT_ADMIN").status_code,302)
                self.assertEqual(admin.get("/staff").status_code,302) # previous session invalidated
                self.assertEqual(login(admin,emails[1]).headers.get("location"),"/staff")
                self.assertNotIn(emails[0],admin.get("/staff").text)
                self.assertEqual(change(admin,emails[2],"APPOINT_ADMIN").status_code,403)
                self.assertEqual(change(admin,emails[0],"SUSPEND").status_code,403)
                self.assertEqual(change(admin,emails[1],"SUSPEND").status_code,403)
                self.assertEqual(change(admin,emails[2],"APPROVE","Lead Examiner").status_code,403)
                self.assertEqual(change(admin,emails[2],"APPROVE").status_code,302)
                self.assertEqual(login(pending,emails[2]).headers.get("location"),"/investigations")
                self.assertIn("Preserve existing case",pending.get("/investigations").text)
                self.assertEqual(admin.get(f"/investigations/{case}").status_code,403)
                self.assertEqual(owner.get(f"/investigations/{case}").status_code,403)
                self.assertEqual(pending.get("/staff").status_code,403)
                self.assertEqual(pending.get("/inquiries").status_code,403)
                self.assertEqual(change(admin,emails[3],"APPROVE","Lead Examiner").status_code,302)
                self.assertEqual(login(lead,emails[3]).headers.get("location"),"/desk/examiner")
                self.assertEqual(lead.get("/inquiries").status_code,200)
                self.assertEqual(lead.get("/staff").status_code,403)
                self.assertEqual(lead.get(f"/investigations/{case}").status_code,403)
                g=dict(email=emails[3],role="Lead Examiner",csrf_token=token(pending,f"/investigations/{case}"))
                self.assertEqual(pending.post(f"/investigations/{case}/access/preview",data=g).status_code,200)
                self.assertEqual(pending.post(f"/investigations/{case}/access/grant",data=g | dict(recipient_id=ids[3],confirm="1")).status_code,302)
                self.assertEqual(lead.get(f"/investigations/{case}").status_code,200)
                # Invitation bound to recipient and server-side role, even forged fields.
                code=invite(admin,"new@example.test","Incident Responder")
                self.assertEqual(php(r"$r=\Tracelabs\Core\Database::fetch('SELECT token_hash FROM staff_invites WHERE email=?',['new@example.test']);echo $r['token_hash'];",extra={"TRACELAB_STAFF_MODE":"1"}),__import__('hashlib').sha256(code.encode()).hexdigest())
                self.assertNotIn(code,admin.get("/staff").text)
                self.assertEqual(redeem(client(),"wrong@example.test",code).status_code,403)
                self.assertEqual(redeem(client(),"new@example.test",code,csrf_token="missing").status_code,403)
                invited=client()
                r=redeem(invited,"new@example.test",code,role="Lead Examiner",authority="SUPER_ADMIN")
                self.assertEqual(r.status_code,302);self.assertEqual(r.headers["location"],"/desk/responder")
                self.assertEqual(invited.get("/staff").status_code,403)
                self.assertEqual(invited.get("/investigations/create").status_code,403)
                self.assertEqual(redeem(client(),"new@example.test",code).status_code,403)
                # Revocation and expiry (adjust test-only DB clock).
                code=invite(admin,"revoke@example.test",ROLE)
                r=admin.post("/staff/revoke-invite",data=dict(email="revoke@example.test",confirm="1",csrf_token=token(admin,"/staff")))
                self.assertEqual(r.status_code,302)
                self.assertEqual(redeem(client(),"revoke@example.test",code).status_code,403)
                code=invite(admin,"expire@example.test",ROLE)
                php(r"\Tracelabs\Core\Database::query('UPDATE staff_invites SET expires_at=0 WHERE email=?',['expire@example.test']);",
                    extra={"TRACELAB_STAFF_MODE":"1"})
                self.assertEqual(redeem(client(),"expire@example.test",code).status_code,403)
                # Active staff only: no pending grant or dispatch recipients.
                grant_data=dict(email=emails[4],role=ROLE,csrf_token=token(pending,f"/investigations/{case}"))
                self.assertEqual(pending.post(f"/investigations/{case}/access/preview",data=grant_data).status_code,422)
                inquiry=anonymous.post("/inquiries",json=dict(company="Synthetic",contact_email="client@example.test",urgency="audit",details="",sources=[],csrf_token=token(anonymous,"/inquire")))
                self.assertEqual(inquiry.status_code,201)
                qid=inquiry.json()["id"]
                self.assertEqual(lead.post(f"/inquiries/{qid}/dispatch",data=dict(assigned_user_id=ids[4],brief="Synthetic test",csrf_token=token(lead,"/inquiries"))).status_code,422)
                self.assertEqual(lead.post(f"/inquiries/{qid}/dispatch",data=dict(assigned_user_id=ids[2],brief="Synthetic test",csrf_token=token(lead,"/inquiries"))).status_code,302)

                self.assertEqual(change(admin,emails[3],"SUSPEND","Lead Examiner").status_code,302)
                self.assertEqual(lead.get(f"/investigations/{case}").status_code,302)
                self.assertEqual(change(admin,emails[3],"APPROVE","Lead Examiner").status_code,302)
                self.assertEqual(login(lead,emails[3]).status_code,302)
                self.assertEqual(lead.get(f"/investigations/{case}").status_code,403) # old grant stays revoked
                self.assertEqual(change(admin,emails[2],"SUSPEND").status_code,302)
                self.assertEqual(pending.get("/account").status_code,302)
                self.assertEqual(login(pending,emails[2]).status_code,403)
                self.assertEqual(change(admin,emails[2],"APPROVE").status_code,302)
                self.assertEqual(pending.get("/account").status_code,302) # stale session cannot resume
                self.assertEqual(login(pending,emails[2]).status_code,302)
                self.assertIn("Preserve existing case",pending.get("/investigations").text)

                code=invite(admin,"issuer@example.test",ROLE)
                self.assertEqual(change(owner,emails[1],"REVOKE_ADMIN").status_code,302)
                self.assertEqual(admin.get("/staff").status_code,302)
                self.assertEqual(redeem(client(),"issuer@example.test",code).status_code,403)
                self.assertEqual(login(admin,emails[1]).status_code,302)
                self.assertEqual(admin.get("/staff").status_code,403)
            finally:
                stop()
                for c in clients:c.close()
                log.seek(0)
                for line in log:
                    if b"Fatal" in line or b"Warning" in line or b"Uncaught" in line: print(line.decode(errors="replace"))
                log.close()

if __name__=="__main__":unittest.main()
