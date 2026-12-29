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
                TRACELAB_ML_URL=os.environ.get("TRACELAB_ML_URL",""))
            def php(code, data=None, extra=None):
                return subprocess.run(["php","-r","require 'tests/bootstrap.php'; "+code],cwd=ROOT,
                    env=env | (extra or {}),input=json.dumps(data),text=True,capture_output=True,check=True).stdout.strip()
            creator=r"$v=json_decode(stream_get_contents(STDIN),true); echo \Tracelabs\Models\User::create($v);"
            emails=["owner@example.test","admin@example.test","pending@example.test","lead@example.test","other@example.test","dormant-lead@example.test"]
            ids=[]
            for email,role in zip(emails,[ROLE,ROLE,ROLE,"Lead Examiner",ROLE,"Lead Examiner"]):
                ids.append(int(php(creator,dict(name=email,email=email,role=role,password=PW))))
            case=int(php(r"$v=json_decode(stream_get_contents(STDIN),true);echo \Tracelabs\Models\Investigation::create($v);",dict(user_id=ids[2],title="Preserve existing case",description="Synthetic")))
            # Pre-activation legacy case with a grant to an account that remains pending after activation.
            self.assertEqual(php(r"""$v=json_decode(stream_get_contents(STDIN),true);
                $db=\Tracelabs\Core\Database::getConnection();$db->beginTransaction();
                \Tracelabs\Core\Database::lockInvestigation($v['case']);
                $ok=\Tracelabs\Services\CaseAccess::grant($v['case'],$v['owner'],\Tracelabs\Models\User::findPublicById($v['recipient']));
                $db->commit();echo $ok?'granted':'denied';""",dict(case=case,owner=ids[2],recipient=ids[5])),"granted")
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
                # The old unrevoked but inactive lead occupies the slot. Its owner must be able to see and revoke it.
                legacy_case=pending.get(f"/investigations/{case}").text
                self.assertNotIn(emails[5],admin.get(f"/investigations/{case}").text)
                self.assertTrue(emails[5] in legacy_case and "Inactive assignment" in legacy_case,
                    "Hidden dormant legacy lead blocks the active lead handoff")
                blocked=dict(email=emails[3],role="Lead Examiner",recipient_id=ids[3],confirm="1",csrf_token=token(pending,f"/investigations/{case}"))
                self.assertEqual(pending.post(f"/investigations/{case}/access/grant",data=blocked).status_code,409)
                self.assertEqual(login(client(),emails[5]).status_code,403)
                self.assertEqual(pending.post(f"/investigations/{case}/access/revoke",data={"csrf_token":token(pending,f"/investigations/{case}"),"member_id":ids[5]}).status_code,302)
                self.assertNotIn(emails[5],pending.get(f"/investigations/{case}").text)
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
                inquiry=anonymous.post("/inquiries",json=dict(company="Synthetic",contact_email="client@example.test",urgency="insider",details="Synthetic private original incident narrative",sources=["windows"],csrf_token=token(anonymous,"/inquire")))
                self.assertEqual(inquiry.status_code,201)
                qid=inquiry.json()["id"]
                self.assertEqual(lead.post(f"/inquiries/{qid}/dispatch",data=dict(assigned_user_id=ids[4],brief="Synthetic test",csrf_token=token(lead,"/inquiries"))).status_code,422)
                self.assertEqual(lead.post(f"/inquiries/{qid}/dispatch",data=dict(assigned_user_id=ids[2],brief="Synthetic test",csrf_token=token(lead,"/inquiries"))).status_code,302)

                # Same case end to end in staff mode, beginning with the actual public docket.
                docket=inquiry.json()["docket_code"]
                workspace=pending.get("/investigations").text
                cid=re.search(re.escape(docket)+r'.*?href="/investigations/(\d+)"',workspace,re.S).group(1)
                path="/investigations/"+cid
                self.assertNotIn("client@example.test",workspace)
                self.assertNotIn("Synthetic private original incident narrative",workspace)
                self.assertEqual(owner.get(path).status_code,403)
                self.assertEqual(admin.get(path).status_code,403)
                self.assertEqual(lead.get(path).status_code,403)
                sample=(ROOT/"sample_data/scenario_1_brute_force.csv").read_bytes()
                self.assertEqual(pending.post(path+"/import",data={"csrf_token":token(pending,path)},files={"log_file":("corporate-synthetic.csv",sample,"text/csv")}).status_code,302)
                self.assertIn("DRAFT",pending.get(path+"/report/draft/json").json()["report_status"])
                self.assertEqual(pending.get(path+"/report/json").status_code,403)

                intel_code=invite(admin,"intel-staff@example.test","Threat Intel Analyst")
                intel=client()
                self.assertEqual(redeem(intel,"intel-staff@example.test",intel_code).headers.get("location"),"/desk/intel")
                def share(email,role):
                    data=dict(email=email,role=role,csrf_token=token(pending,path))
                    preview=pending.post(path+"/access/preview",data=data)
                    self.assertEqual(preview.status_code,200,preview.text[:200])
                    uid=re.search(r'name="recipient_id" value="(\d+)"',preview.text).group(1)
                    self.assertEqual(pending.post(path+"/access/grant",data=data | dict(recipient_id=uid,confirm="1")).status_code,302)
                    return int(uid)
                lead_id=share(emails[3],"Lead Examiner")
                resp_id=share("new@example.test","Incident Responder")
                intel_id=share("intel-staff@example.test","Threat Intel Analyst")
                for specialist in (lead,invited,intel):
                    for suffix in ("","/import","/timeline/data","/graph/data","/report"):
                        self.assertEqual(specialist.get(path+suffix).status_code,200,suffix)
                    self.assertEqual(specialist.get(path+"/report/json").status_code,403)
                    self.assertEqual(specialist.get(path+"/report/draft/json").status_code,403)
                    self.assertEqual(specialist.post(path+"/import",data={"csrf_token":token(specialist,path)},
                        files={"log_file":("denied.csv",sample,"text/csv")}).status_code,403)
                    self.assertEqual(specialist.post(path+"/detections/rerun",data={"csrf_token":token(specialist,path)}).status_code,403)
                    self.assertEqual(specialist.post(path+"/access/revoke",data={"csrf_token":token(specialist,path),"member_id":resp_id}).status_code,403)
                def subject(c,desk):
                    return re.search(r'name="investigation_id" value="'+cid+r'".*?name="subject_id" value="(\d+)"',c.get("/desk/"+desk).text,re.S).group(1)
                def record(c,desk,subject,state,note):
                    data=dict(csrf_token=token(c,"/desk/"+desk),investigation_id=cid,subject_id=subject,state=state,note=note)
                    if desk in ("responder","intel"):
                        data["access_epoch"]=re.search(r'name="investigation_id" value="'+cid+r'".*?name="subject_id" value="'+str(subject)+r'".*?name="access_epoch" value="([^"]+)"',c.get("/desk/"+desk).text,re.S).group(1)
                    return data
                triage=record(invited,"responder",subject(invited,"responder"),"ESCALATED","Staff mode synthetic triage")
                watch=record(intel,"intel",subject(intel,"intel"),"WATCH","Staff mode synthetic intel")
                self.assertEqual(invited.post("/desk/responder/record",data=triage).status_code,302)
                php(r"\Tracelabs\Core\Database::query('UPDATE role_workflow_records SET snapshot=? WHERE note=?',['','Staff mode synthetic triage']);",extra={"TRACELAB_STAFF_MODE":"1"})
                self.assertIn("Staff mode synthetic triage",invited.get("/desk/responder").text) # historical first-grant rows remain visible

                self.assertEqual(intel.post("/desk/intel/record",data=watch).status_code,302)
                self.assertEqual(invited.post("/desk/intel/record",data=watch | {"csrf_token":token(invited,"/desk/responder")}).status_code,403)
                def approval():
                    snapshot=re.search(r'name="subject_id" value="'+cid+r'".*?name="snapshot" value="([a-f0-9]{64})"',lead.get("/desk/examiner").text,re.S).group(1)
                    return record(lead,"examiner",cid,"REVIEWED","Staff mode final review") | {"snapshot":snapshot}
                old=approval()
                self.assertEqual(lead.post("/desk/examiner/record",data=old | {"state":"REVISIONS"}).status_code,302)
                self.assertIn("Revisions requested",pending.get(path).text)
                self.assertEqual(lead.get(path+"/report/json").status_code,403)
                self.assertEqual(lead.post("/desk/examiner/record",data=old).status_code,302)
                final=lead.get(path+"/report/json")
                self.assertEqual(final.status_code,200)
                self.assertIn("FINAL",final.json()["report_status"])
                self.assertEqual(len(final.json()["specialist_contributions"]),2)
                self.assertNotIn("client@example.test",final.text)
                self.assertNotIn("Synthetic private original incident narrative",final.text)
                self.assertEqual(pending.get(path+"/report/json").status_code,403)
                self.assertEqual(invited.get(path+"/report/final-status").status_code,403)
                self.assertEqual(intel.post("/desk/intel/record",data=watch | {"note":"Updated intelligence"}).status_code,302)
                self.assertEqual(lead.get(path+"/report/json").status_code,403)
                self.assertEqual(lead.post("/desk/examiner/record",data=old).status_code,409)
                self.assertEqual(lead.post("/desk/examiner/record",data=approval()).status_code,302)
                self.assertEqual(lead.get(path+"/report/json").status_code,200)
                # A revoked specialist grant must not resurrect an obsolete disposition after regrant.
                self.assertEqual(pending.post(path+"/access/revoke",data={"csrf_token":token(pending,path),"member_id":resp_id}).status_code,302)
                self.assertNotIn("Staff mode synthetic triage",lead.get(path+"/report").text)
                share("new@example.test","Incident Responder")
                self.assertNotIn("Staff mode synthetic triage",lead.get(path+"/report").text,
                    "Revoked specialist contribution resurfaced after regrant")
                self.assertNotIn("Staff mode synthetic triage",invited.get("/desk/responder").text)
                self.assertEqual(invited.post("/desk/responder/record",data=triage | {"note":"Stale open form"}).status_code,409)
                self.assertEqual(lead.get(path+"/report/json").status_code,403)
                fresh_triage=record(invited,"responder",triage["subject_id"],"ESCALATED","Fresh triage after regrant")
                self.assertEqual(invited.post("/desk/responder/record",data=fresh_triage).status_code,302)
                self.assertEqual(lead.post("/desk/examiner/record",data=approval()).status_code,302)
                self.assertIn("Fresh triage after regrant",lead.get(path+"/report/json").text)
                self.assertEqual(pending.post(path+"/access/revoke",data={"csrf_token":token(pending,path),"member_id":intel_id}).status_code,302)
                share("intel-staff@example.test","Threat Intel Analyst")
                self.assertNotIn("Updated intelligence",intel.get("/desk/intel").text)
                self.assertNotIn("Updated intelligence",intel.get("/desk/intel?watch=1").text)
                self.assertIn("No matching entities",intel.get("/desk/intel?watch=1").text)
                self.assertNotIn("Updated intelligence",lead.get(path+"/report").text)
                self.assertEqual(intel.post("/desk/intel/record",data=watch | {"note":"Stale watch form"}).status_code,409)
                self.assertEqual(lead.get(path+"/report/json").status_code,403)
                fresh_watch=record(intel,"intel",watch["subject_id"],"WATCH","Fresh watch after regrant")
                self.assertEqual(intel.post("/desk/intel/record",data=fresh_watch).status_code,302)
                self.assertIn("Fresh watch after regrant",intel.get("/desk/intel?watch=1").text)
                self.assertEqual(lead.post("/desk/examiner/record",data=approval()).status_code,302)
                self.assertIn("Fresh watch after regrant",lead.get(path+"/report/json").text)
                # Old rows remain in the database for provenance, but are never counted as current.
                self.assertEqual(php(r"echo \Tracelabs\Core\Database::fetch('SELECT COUNT(*) AS n FROM role_workflow_records WHERE note=?',['Staff mode synthetic triage'])['n'];",extra={"TRACELAB_STAFF_MODE":"1"}),"1")
                print("PASS staff same-case inquiry → lead dispatch → evidence → specialist contributions → final review/export → stale review rejected")

                # Concurrent redemption at the real transaction boundary: exactly one worker wins.
                concurrent_code=invite(admin,"race-staff@example.test","Investigator")
                se=env | dict(TRACELAB_STAFF_MODE="1",TRACELAB_SUPER_ADMIN_EMAIL=emails[0],
                    TRACELAB_SUPER_ADMIN_USER_ID=str(ids[0]),TRACELAB_SUPER_ADMIN_CREATED_BEFORE=cutoff)
                rcode=r"""require 'tests/bootstrap.php';
                    $v=json_decode(stream_get_contents(STDIN),true);
                    $r=\Tracelabs\Services\StaffAccess::redeem($v['token'],$v['email'],'Race Staff',$v['password']);
                    echo $r?'redeemed':'denied';"""
                workers=[subprocess.Popen(["php","-r",rcode],cwd=ROOT,env=se,stdin=subprocess.PIPE,stdout=subprocess.PIPE,stderr=subprocess.PIPE,text=True) for _ in range(2)]
                # Send both inputs before waiting to force an overlapping attempt.
                payload=json.dumps(dict(token=concurrent_code,email="race-staff@example.test",password=PW))
                for w in workers:
                    w.stdin.write(payload);w.stdin.close();w.stdin=None
                outcomes=[w.communicate(timeout=15) for w in workers]
                self.assertTrue(all(w.returncode==0 for w in workers),outcomes)
                self.assertEqual(sorted(o[0] for o in outcomes),["denied","redeemed"],outcomes)
                print("PASS concurrent invitation redemption: exactly one winner")

                self.assertEqual(change(admin,emails[3],"SUSPEND","Lead Examiner").status_code,302)
                self.assertEqual(lead.get(f"/investigations/{case}").status_code,302)
                self.assertEqual(lead.get(path+"/report/json").status_code,401)
                self.assertEqual(change(admin,emails[3],"APPROVE","Lead Examiner").status_code,302)
                self.assertEqual(login(lead,emails[3]).status_code,302)
                self.assertEqual(lead.get(f"/investigations/{case}").status_code,403) # old grant stays revoked
                self.assertEqual(lead.get(path+"/report/json").status_code,403)
                share(emails[3],"Lead Examiner")
                self.assertEqual(lead.get(path+"/report/json").status_code,403) # old final cannot revive
                self.assertEqual(lead.post("/desk/examiner/record",data=approval()).status_code,302)
                self.assertEqual(lead.get(path+"/report/json").status_code,200)
                self.assertEqual(change(admin,emails[2],"SUSPEND").status_code,302)
                self.assertEqual(pending.get("/account").status_code,302)
                self.assertEqual(login(pending,emails[2]).status_code,403)
                self.assertEqual(change(admin,emails[2],"APPROVE").status_code,302)
                self.assertEqual(pending.get("/account").status_code,302) # stale session cannot resume
                self.assertEqual(login(pending,emails[2]).status_code,302)
                self.assertIn("Preserve existing case",pending.get("/investigations").text)

                # Independent concurrent case assignment and docket dispatch in active staff mode.
                self.assertEqual(change(admin,emails[5],"APPROVE","Lead Examiner").status_code,302)
                self.assertEqual(pending.post(path+"/access/revoke",data={"csrf_token":token(pending,path),"member_id":lead_id}).status_code,302)
                grant_code=r"""require 'tests/bootstrap.php';
                    $db=\Tracelabs\Core\Database::getConnection();$db->beginTransaction();
                    \Tracelabs\Core\Database::lockInvestigation((int)$argv[1]);
                    $ok=\Tracelabs\Services\CaseAccess::grant((int)$argv[1],(int)$argv[2],\Tracelabs\Models\User::findPublicById((int)$argv[3]));
                    usleep(120000);$db->commit();echo $ok?'granted':'denied';"""
                workers=[subprocess.Popen(["php","-r",grant_code,cid,str(ids[2]),str(uid)],cwd=ROOT,env=se,stdout=subprocess.PIPE,stderr=subprocess.PIPE,text=True) for uid in (ids[3],ids[5])]
                outcomes=[w.communicate(timeout=15) for w in workers]
                self.assertTrue(all(w.returncode==0 for w in workers),outcomes)
                self.assertEqual(sorted(o[0] for o in outcomes),["denied","granted"],outcomes)
                self.assertEqual(lead.get(path+"/report/json").status_code,403)
                print("PASS concurrent lead handoff: exactly one active lead grant")
                race_docket=anonymous.post("/inquiries",json=dict(company="Concurrent synthetic",contact_email="concurrent@example.test",urgency="audit",details="",sources=[],csrf_token=token(anonymous,"/inquire")))
                self.assertEqual(race_docket.status_code,201)
                fresh_qid=str(race_docket.json()["id"])
                dispatch_code=r"""require 'tests/bootstrap.php';echo \Tracelabs\Models\Inquiry::dispatch((int)$argv[1],(int)$argv[2],(int)$argv[3],'Concurrent synthetic dispatch');"""
                workers=[subprocess.Popen(["php","-r",dispatch_code,fresh_qid,str(uid),str(ids[2])],cwd=ROOT,env=se,stdout=subprocess.PIPE,stderr=subprocess.PIPE,text=True) for uid in (ids[3],ids[5])]
                outcomes=[w.communicate(timeout=15) for w in workers]
                self.assertTrue(all(w.returncode==0 for w in workers),outcomes)
                self.assertEqual(sorted(o[0] for o in outcomes),["200","409"],outcomes)
                print("PASS concurrent docket allocation: one dispatch, one conflict")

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
