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
ROLES = ["Investigator", "Lead Examiner", "Incident Responder", "Threat Intel Analyst", "Faculty Evaluator", "Legal Auditor"]
HOMES = ["/investigations","/desk/examiner","/desk/responder","/desk/intel","/desk/faculty","/desk/auditor"]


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
            TRACELAB_INTAKE_LEAD_USER_IDS="2",
            TRACELAB_INTAKE_OFFICER_USER_IDS="3,4,5,6,7",
            TRACELAB_SQLITE_PATH=str(Path(cls.tmp.name) / "http.sqlite"),
            TRACELAB_ML_URL="",
            APP_SECRET=secrets.token_hex(32),
        )
        cls.env = env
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
        cls.passwords = []
        for i, role in enumerate(ROLES):
            c = httpx.Client(base_url=cls.base, trust_env=False, timeout=30)
            cls.addClassCleanup(c.close)
            cls.clients.append(c)
            pw = secrets.token_hex(24)
            cls.passwords.append(pw)
            if i == 0:
                cls.first_password = pw
            if i < 4:
                r = c.post("/register", data=dict(
                    name="Synthetic Twin", email=f"role{i}@example.test", role=role,
                    password=pw, password_confirm=pw, csrf_token=token(c, "/register")))
                if r.status_code != 302:
                    raise AssertionError(f"Registration failed for {role}: {r.status_code}")
                assert r.headers["location"] == HOMES[i], (role,r.headers["location"])
                home = c.get(HOMES[i])
                assert home.status_code == 200, role
                assert ('href="/investigations/create"' in home.text)==(i==0), role
                if i == 1:
                    assert re.search(r'Available cases</span><strong>0</strong>', home.text), role
                ws = c.get("/investigations")
                assert ws.status_code == 200 and "No Investigations Yet" in ws.text, role
                assert not re.findall(r'href="/investigations/(\d+)"', ws.text), role
                # Signing back in must not silently generate any investigation either.
                assert c.post("/logout", data=dict(csrf_token=token(c))).status_code == 302, role
                r = c.post("/login",data=dict(email=f"role{i}@example.test",password=pw,csrf_token=token(c,"/login")))
                assert r.status_code == 302 and r.headers["location"] == HOMES[i], role
                ws = c.get("/investigations")
                assert "No Investigations Yet" in ws.text, role
                assert not re.findall(r'href="/investigations/(\d+)"', ws.text), role
                created = c.post("/investigations", data=dict(csrf_token=token(c),title="Synthetic explicit case"))
                if i==0:
                    assert created.status_code == 302, role
                    match = re.fullmatch(r'/investigations/(\d+)/import', created.headers["location"])
                    assert match, role
                    expected_id = match.group(1)
                else:
                    assert created.status_code==403,role
                    assert c.get("/investigations/create").status_code==403,role
                    # Seed an already-owned case to prove old records survive strict-role migration.
                    code = r"""require 'tests/bootstrap.php'; $u=\Tracelabs\Models\User::findByEmail($argv[1]);
                        echo \Tracelabs\Models\Investigation::create(['user_id'=>$u['id'],'title'=>'Existing specialist case']);"""
                    expected_id=subprocess.run(["php","-r",code,f"role{i}@example.test"],cwd=ROOT,env=cls.env,check=True,text=True,capture_output=True).stdout.strip()
            else:
                # Model an existing legacy dossier (read-only roles cannot create new cases).
                code = r"""require 'tests/bootstrap.php'; $u=json_decode(stream_get_contents(STDIN),true);
                    $uid=\Tracelabs\Models\User::create($u);
                    echo \Tracelabs\Models\Investigation::create(['user_id'=>$uid,
                        'title'=>'Existing legacy dossier','description'=>'Must be preserved','lead_analyst'=>$u['name']]);"""
                import json
                result = subprocess.run(["php","-r",code],cwd=ROOT,env=cls.env,check=True,
                    input=json.dumps(dict(name="Legacy Synthetic Reviewer",email=f"role{i}@example.test",role=role,password=pw)),
                    text=True,capture_output=True)
                expected_id = result.stdout.strip()
                r=c.post("/login",data=dict(email=f"role{i}@example.test",password=pw,csrf_token=token(c,"/login")))
                assert r.status_code==302 and r.headers["location"]==HOMES[i], role
            ws = c.get("/investigations")
            assert ws.status_code == 200
            matches = re.findall(r'href="/investigations/(\d+)"', ws.text)
            assert set(matches) == {expected_id}, (role,matches)
            cls.ids.append(expected_id)

        # The dispatcher is never permitted to allocate to themselves. A separate approved
        # Investigator fixture receives newly dispatched cases; specialists intentionally remain listed in env to test rejection.
        import json
        pw=secrets.token_hex(24)
        code=r"""require 'tests/bootstrap.php'; echo \Tracelabs\Models\User::create(json_decode(stream_get_contents(STDIN),true));"""
        cls.dispatch_id=int(subprocess.run(["php","-r",code],cwd=ROOT,env=cls.env,check=True,
            input=json.dumps(dict(name="Primary Investigator",email="dispatch@example.test",role="Investigator",password=pw)),text=True,capture_output=True).stdout)
        assert cls.dispatch_id==7
        cls.dispatch_client=httpx.Client(base_url=cls.base,trust_env=False,timeout=30)
        cls.addClassCleanup(cls.dispatch_client.close)
        assert cls.dispatch_client.post("/login",data=dict(email="dispatch@example.test",password=pw,csrf_token=token(cls.dispatch_client,"/login"))).status_code==302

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
            for desk in HOMES[1:]:
                self.assertEqual(c.get(desk).status_code, 200 if HOMES[i] == desk else 403, (ROLES[i],desk))
            self.assertEqual(c.get("/dashboard").headers["location"], HOMES[i])
            self.assertEqual(c.get("/login").headers["location"], HOMES[i])
            if i < 4:
                card = c.get(HOMES[i]).text
                self.assertIn('data-role-scope="'+ROLES[i]+'"',card)
                self.assertIn("What you can do",card)
                self.assertIn("What you cannot do",card)
                self.assertNotIn("separate staff authorization",card)
                self.assertNotIn("no dispatch authority",card)
                if i not in (0,1): self.assertNotIn('href="/admin/inquiries"',card)
            for desk in ("examiner","responder","intel"):
                self.assertEqual(c.post("/desk/"+desk+"/record",data={"csrf_token":token(c)}).status_code,
                                 422 if HOMES[i]=="/desk/"+desk else 403)
            if i>=1:
                own="/investigations/"+self.ids[i]
                self.assertEqual(c.get("/investigations/create").status_code,403)
                self.assertEqual(c.post("/investigations",data={"csrf_token":token(c),"title":"denied"}).status_code,403)
                for route in (own+"/import",own+"/detections/rerun"):
                    self.assertEqual(c.post(route,data={"csrf_token":token(c)}).status_code,403)
                self.assertNotIn('id="log_file"',c.get(own+"/import").text)
                self.assertNotIn("Re-Run Pipeline",c.get(own+"/detections").text)
            self.assertEqual(c.get("/inquiries").status_code, 200 if i in (0,1) else 403)
            if not i:
                continue
            other = "/investigations/"+self.ids[0]
            for route in ["","/analytics/data","/import","/graph","/graph/data","/timeline",
                          "/timeline/data","/events/1","/detections","/report","/report/json","/report/draft/json","/report/final-status"]:
                self.assertEqual(c.get(other+route).status_code, 403, route)
            for route in [other+"/import",other+"/detections/rerun"] + ([] if i==1 else ["/inquiries/1/dispatch","/inquiries/1/status"]):
                self.assertEqual(c.post(route,data={"csrf_token":token(c)}).status_code,403,route)
            for route in ["/api/onboarding/complete","/api/onboarding/reset","/investigations",
                          "/investigations/"+self.ids[i]+"/import","/investigations/"+self.ids[i]+"/detections/rerun"]:
                self.assertEqual(c.post(route).status_code,403,route)
            self.assertEqual(c.get("/investigations/"+self.ids[i]+"oops").status_code,404)

    def test_anonymous_intake_and_login(self):
        with httpx.Client(base_url=self.base, trust_env=False, timeout=30) as c:
            self.assertEqual(c.get("/health").status_code, 200)
            landing = c.get("/")
            self.assertEqual(landing.status_code, 200)
            self.assertNotIn('id="inquiryForm"', landing.text)
            self.assertIn('href="/inquire"', landing.text)
            inquiry = c.get("/inquire")
            self.assertEqual(inquiry.status_code, 200)
            self.assertIn('id="inquiryForm"', inquiry.text)
            self.assertEqual(c.get("/?help=access").headers["location"], "/inquire?help=access")
            self.assertEqual(c.post("/inquiries", json={}).status_code, 403)
            result = c.post("/inquiries", json=dict(
                csrf_token=token(c, "/inquire"), company="QA", contact_email="intake@example.test",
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
        admin, lead, responder, intel = self.clients[:4]
        assignee=self.dispatch_client
        csrf = token(admin)
        self.assertEqual(admin.post("/inquiries",data={"csrf_token":csrf}).status_code,422)
        r = admin.post("/inquiries",json=dict(
            csrf_token=csrf,company="Test Org",contact_email="intake@example.test",
            details="Synthetic case details",urgency="critical",sources=["web"]))
        self.assertEqual(r.status_code,201)
        key = r.json()["docket_code"]
        endpoint = "/inquiries/"+str(r.json()["id"])
        listing = admin.get("/admin/inquiries?status=NEW").text
        self.assertIn("Inquiry Command Center",listing)
        self.assertIn("Primary Investigator",listing)
        self.assertNotIn("Incident Responder",listing)
        self.assertNotIn("Threat Intel Analyst",listing)
        self.assertEqual(lead.get("/admin").status_code,200)
        for c in self.clients[2:]:
            self.assertEqual(c.get("/admin/inquiries").status_code,403)
            self.assertEqual(c.post(endpoint+"/dispatch",data=dict(csrf_token=token(c),assigned_user_id=3,brief="Denied")).status_code,403)
        for action in ("dispatch","status"):
            self.assertEqual(admin.post(endpoint+"/"+action).status_code,403)
        def assign(user, client=admin, brief="Examine the approved synthetic logs"):
            return client.post(endpoint+"/dispatch",data=dict(csrf_token=token(client),assigned_user_id=user,brief=brief))
        for invalid in (999999,1,2,3,4,5,6):
            self.assertEqual(assign(invalid).status_code,422)
        self.assertEqual(assign(self.dispatch_id,brief=" ").status_code,422)
        self.assertEqual(lead.post(endpoint+"/status",data=dict(csrf_token=token(lead),status="IN_REVIEW")).status_code,302)
        self.assertEqual(assign(self.dispatch_id,client=lead).status_code,302)
        self.assertEqual(assign(self.dispatch_id).status_code,409)
        officer=assignee.get("/investigations").text
        self.assertIn(key,officer)
        self.assertIn("Examine the approved synthetic logs",officer)
        for secret in ("intake@example.test","Synthetic case details","Test Org"):
            self.assertNotIn(secret, officer)
        self.assertNotIn(key,intel.get("/investigations").text)
        self.assertNotIn(key,responder.get("/investigations").text)
        assigned=admin.get("/inquiries?status=ASSIGNED").text
        self.assertIn(key,assigned)
        self.assertIn("DISPATCH",assigned)
        self.assertIn("STATUS",assigned)
        for status,expected in [("unsupported",422),("NEW",409),("CLOSED",302),("ASSIGNED",409)]:
            self.assertEqual(admin.post(endpoint+"/status",data=dict(
                csrf_token=csrf,status=status,assigned_to="spoof")).status_code,expected)
        self.assertEqual(assign(self.dispatch_id).status_code,409)
        self.assertIn(key,admin.get("/inquiries?status=CLOSED").text)
        report = assignee.get(f"/investigations/{max(map(int,self.ids))+1}/report")
        self.assertEqual(report.status_code,200)
        self.assertNotIn("intake@example.test",report.text)
        self.assertNotIn("Synthetic case details",report.text)
        self.assertEqual(intel.get(f"/investigations/{max(map(int,self.ids))+1}/report").status_code,403)

    def test_queue_scale(self):
        # Seed a disposable database directly rather than circumvent public rate limits.
        code = r"""require 'tests/bootstrap.php';
            for ($i=1;$i<=20;$i++) \Tracelabs\Models\Inquiry::create([
              'company'=>'Queue QA '.str_pad((string)$i,2,'0',STR_PAD_LEFT),
              'contact_email'=>'queue@example.test','urgency'=>$i===20?'critical':'audit',
              'sources'=>'windows','details'=>'Synthetic fixture']);
            """
        subprocess.run(["php","-r",code],cwd=ROOT,env=self.env,check=True,capture_output=True)
        admin = self.clients[0]
        first = admin.get("/admin/inquiries?q=Queue+QA")
        self.assertEqual(first.status_code,200)
        self.assertEqual(first.text.count('class="card mb-3 inquiry-docket"'),10)
        self.assertIn("20 matches",first.text)
        self.assertLess(first.text.index("Queue QA 20"),first.text.index("Queue QA 01"))
        second=admin.get("/admin/inquiries?q=Queue+QA&page=2")
        self.assertEqual(second.text.count('class="card mb-3 inquiry-docket"'),10)
        self.assertNotIn("Queue QA 20",second.text)
        self.assertIn("Queue QA 19",second.text)
        self.assertIn("No inquiries match",admin.get("/admin/inquiries?q=unknown-zzzzz").text)
        self.assertIn("1 match",admin.get("/admin/inquiries?q=Queue+QA&urgency=critical").text)
        audits=admin.get("/admin/inquiries?q=Queue+QA&urgency=audit").text
        self.assertIn("Primary Investigator",audits)
        self.assertIn('name="assigned_user_id"',audits)
        self.assertEqual(admin.get("/admin/inquiries?q="+"x"*129).status_code,422)

    def share(self, owner, path, email, role):
        data=dict(csrf_token=token(owner),email=email,role=role)
        preview=owner.post(path+"/access/preview",data=data)
        self.assertEqual(preview.status_code,200,preview.text[:300])
        self.assertIn(email,preview.text)
        member=re.search(r'name="recipient_id" value="(\d+)"',preview.text).group(1)
        result=owner.post(path+"/access/grant",data={**data,"recipient_id":member,"confirm":"1"})
        self.assertEqual(result.status_code,302,result.text[:300])
        return member

    def revoke(self, owner,path,member):
        self.assertEqual(owner.post(path+"/access/revoke",data=dict(csrf_token=token(owner),member_id=member)).status_code,302)

    def test_role_workflow_actions(self):
        fixture=(ROOT/"sample_data/scenario_1_brute_force.csv").read_bytes()
        import hashlib
        digest=hashlib.sha256(fixture).hexdigest()
        for i,kind in [(1,"examiner"),(2,"responder"),(3,"intel")]:
            c=self.clients[i]
            own="/investigations/"+self.ids[i]
            home=HOMES[i]
            csrf=token(c,home)
            writer=self.clients[0]
            membership=self.share(c,own,"role0@example.test","Investigator")
            def upload(name, body):
                return writer.post(own+"/import",data={"csrf_token":token(writer)},files={"log_file":(name,body,"text/csv")})
            self.assertEqual(c.post(own+"/import",data={"csrf_token":csrf},files={"log_file":("denied.csv",fixture,"text/csv")}).status_code,403)
            self.assertEqual(upload("role-fixture.csv",fixture).status_code,302)
            desk=c.get(home)
            self.assertEqual(desk.status_code,200)
            fields=re.findall(r'name="subject_id" value="(\d+)"',desk.text)
            self.assertTrue(fields,kind)
            # First examiner card may be a newly dispatched empty case, so select own case explicitly.
            subject=self.ids[i] if kind=="examiner" else fields[0]
            snapshot=""
            if kind=="examiner":
                snapshot=re.search(r'name="subject_id" value="'+subject+r'".*?name="snapshot" value="([a-f0-9]{64})"',desk.text,re.S).group(1)
            data=dict(csrf_token=csrf,investigation_id=self.ids[i],subject_id=subject,
                      state={"examiner":"REVIEWED","responder":"ESCALATED","intel":"WATCH"}[kind],
                      note="Role-specific synthetic review",snapshot=snapshot)
            endpoint=home+"/record"
            self.assertEqual(c.post(endpoint,data={**data,"csrf_token":"invalid"}).status_code,403)
            self.assertEqual(c.post(endpoint,data={**data,"investigation_id":self.ids[0]}).status_code,403)
            self.assertEqual(c.post(endpoint,data={**data,"subject_id":"99999999"}).status_code,403)
            self.assertEqual(c.post(endpoint,data={**data,"state":"NOT_VALID"}).status_code,422)
            self.assertEqual(c.post(endpoint,data={**data,"note":"  "}).status_code,422)
            self.assertEqual(c.post(endpoint,data=data).status_code,302)
            self.assertIn("Role-specific synthetic review",c.get(home).text)
            self.assertEqual(c.post(endpoint,data={**data,"note":"Second revision"}).status_code,302)
            self.assertIn("Second revision",c.get(home).text)
            if kind=="examiner":
                self.assertEqual(c.post(own+"/detections/rerun",data={"csrf_token":csrf}).status_code,403)
                self.assertEqual(writer.post(own+"/detections/rerun",data={"csrf_token":token(writer)}).status_code,302)
                self.assertIn("Review stale",c.get(home).text)
                self.assertEqual(c.post(endpoint,data=data).status_code,409)
            if kind=="responder":
                self.assertEqual(c.get(home+"?severity=CRITICAL").status_code,200)
                self.assertEqual(c.get(home+"?severity=INVALID").status_code,422)
                self.assertEqual(c.post(own+"/detections/rerun",data={"csrf_token":csrf}).status_code,403)
                self.assertEqual(writer.post(own+"/detections/rerun",data={"csrf_token":token(writer)}).status_code,302)
                self.assertEqual(c.post(endpoint,data=data).status_code,403)
            if kind=="intel":
                self.assertIn("Second revision",c.get(home+"?watch=1").text)
                self.assertNotIn("Second revision",c.get(home+"?q=unlikely-match-zz").text)
                self.assertEqual(c.post(endpoint,data={**data,"state":"CLEARED"}).status_code,302)
                self.assertNotIn("Second revision",c.get(home+"?watch=1").text)
            self.assertEqual(writer.get(own+"/report/draft/json").json()["summary_metrics"]["total_events_normalized"],17)
            self.assertEqual(c.get(own+"/report/json").status_code,403)
            self.revoke(c,own,membership)
            self.assertEqual(writer.get(own+"/report/draft/json").status_code,403)
            # A delayed write that reached its commit boundary after access was revoked
            # must be rejected even if the previous HTTP authorization had succeeded.
            code=r"""require 'tests/bootstrap.php'; $id=(int)$argv[1]; $actor=1;
              $before=\Tracelabs\Models\Investigation::findById($id);
              try {\Tracelabs\Services\LogNormalizer::process($id,'sample_data/scenario_1_brute_force.csv','delayed.csv',$actor); exit(1);}
              catch (\Tracelabs\Services\CaseAccessDenied $e) {}
              try {\Tracelabs\Services\RuleEngine::analyze($id,$actor); exit(2);}
              catch (\Tracelabs\Services\CaseAccessDenied $e) {}
              if ($before['file_count']!==\Tracelabs\Models\Investigation::findById($id)['file_count']) exit(3);
              echo 'revoke-lock-ok';"""
            self.assertEqual(subprocess.run(["php","-r",code,self.ids[i]],cwd=ROOT,env=self.env,check=True,text=True,capture_output=True).stdout,"revoke-lock-ok")
        faculty=self.clients[4]
        data=dict(csrf_token=token(faculty,HOMES[4]),failed=5,integrity="bytes",model="lead")
        self.assertEqual(faculty.post("/desk/faculty/assessment",data=data).status_code,302)
        self.assertIn("Latest assessment: 3/3",faculty.get(HOMES[4]).text)
        self.assertEqual(faculty.post("/desk/faculty/assessment",data={**data,"failed":-1}).status_code,422)
        self.assertEqual(faculty.post("/desk/faculty/assessment",data={**data,"failed":0,"integrity":"identity","model":"proof"}).status_code,302)
        self.assertIn("Latest assessment: 0/3",faculty.get(HOMES[4]).text)
        auditor=self.clients[5]
        data=dict(csrf_token=token(auditor,HOMES[5]),file_id="sample",digest=digest)
        self.assertIn("Digest matches",auditor.post("/desk/auditor/compare",data=data).text)
        self.assertIn("Digest mismatch",auditor.post("/desk/auditor/compare",data={**data,"digest":"0"*64}).text)
        self.assertEqual(auditor.post("/desk/auditor/compare",data={**data,"digest":"invalid"}).status_code,422)
        self.assertEqual(auditor.post("/desk/auditor/compare",data={**data,"file_id":1}).status_code,403)
        self.assertEqual(faculty.post("/desk/auditor/compare",data=data).status_code,403)
        for i,path in enumerate(HOMES):
            with httpx.Client(base_url=self.base,trust_env=False,timeout=20) as anonymous:
                response=anonymous.post("/login",data=dict(csrf_token=token(anonymous,"/login"),email=f"role{i}@example.test",password=self.passwords[i]))
                self.assertEqual(response.status_code,302)
                self.assertEqual(response.headers["location"],path)

    def test_strict_shared_case_and_final_report(self):
        _,lead,responder,intel=self.clients[:4]
        owner=self.dispatch_client
        # Start from a public request and an authorized lead dispatch; the case below stays
        # the same throughout investigator upload, specialist decisions and finalization.
        with httpx.Client(base_url=self.base,trust_env=False,timeout=30) as customer:
            request=customer.post("/inquiries",json=dict(csrf_token=token(customer,"/inquire"),company="Corporate QA",
                contact_email="private-client@example.test",details="Synthetic confidential original narrative",urgency="insider",sources=["cloud"]))
            self.assertEqual(request.status_code,201)
        docket=request.json()["docket_code"]
        dispatch="/inquiries/"+str(request.json()["id"])+"/dispatch"
        for specialist_id in (3,4):
            self.assertEqual(lead.post(dispatch,data=dict(csrf_token=token(lead),assigned_user_id=specialist_id,brief="Synthetic corporate evidence")).status_code,422)
        self.assertEqual(lead.post(dispatch,data=dict(csrf_token=token(lead),assigned_user_id=self.dispatch_id,brief="Synthetic corporate evidence")).status_code,302)
        workspace=owner.get("/investigations").text
        case=re.search(re.escape(docket)+r'.*?href="/investigations/(\d+)"',workspace,re.S).group(1)
        path="/investigations/"+case
        self.assertNotIn("private-client@example.test",workspace)
        self.assertNotIn("Synthetic confidential original narrative",workspace)
        self.assertEqual(self.clients[0].get(path).status_code,403)
        p=dict(csrf_token=token(owner),email="role1@example.test",role="Lead Examiner")
        self.assertEqual(owner.post(path+"/access/preview",data={**p,"csrf_token":"bad"}).status_code,403)
        for email,role in [("bad","Lead Examiner"),("role1@example.test","Investigator"),("not-found@example.test","Lead Examiner"),("dispatch@example.test","Investigator"),("role5@example.test","Legal Auditor")]:
            self.assertEqual(owner.post(path+"/access/preview",data={**p,"email":email,"role":role}).status_code,422)
        self.assertEqual(owner.post(path+"/access/grant",data={**p,"recipient_id":"2"}).status_code,422)
        self.assertEqual(lead.get(path+"/report").status_code,403)
        sample=(ROOT/"sample_data/scenario_1_brute_force.csv").read_bytes()
        self.assertEqual(owner.post(path+"/import",data={"csrf_token":token(owner)},files={"log_file":("work.csv",sample,"text/csv")}).status_code,302)
        self.assertIn("DRAFT",owner.get(path+"/report/draft/json").json()["report_status"])
        self.assertEqual(owner.get(path+"/report/json").status_code,403)
        lead_id=self.share(owner,path,"role1@example.test","Lead Examiner")
        import json
        newlead=int(subprocess.run(["php","-r",r"require 'tests/bootstrap.php'; echo \Tracelabs\Models\User::create(json_decode(stream_get_contents(STDIN),true));"],
            cwd=ROOT,env=self.env,check=True,input=json.dumps(dict(name="Second Lead",email="second-lead@example.test",role="Lead Examiner",password=secrets.token_hex(24))),text=True,capture_output=True).stdout)
        self.assertEqual(owner.post(path+"/access/grant",data=dict(csrf_token=token(owner),email="second-lead@example.test",role="Lead Examiner",recipient_id=newlead,confirm="1")).status_code,409)
        resp_id=self.share(owner,path,"role2@example.test","Incident Responder")
        intel_id=self.share(owner,path,"role3@example.test","Threat Intel Analyst")
        for specialist in (lead,responder,intel):
            for suffix in ("","/import","/analytics/data","/timeline/data","/graph/data","/report"):
                self.assertEqual(specialist.get(path+suffix).status_code,200,suffix)
            self.assertEqual(specialist.get(path+"/report/json").status_code,403)
            self.assertEqual(specialist.get(path+"/report/draft/json").status_code,403)
            self.assertNotIn('id="log_file"',specialist.get(path+"/import").text)
            self.assertEqual(specialist.post(path+"/import",data={"csrf_token":token(specialist)},files={"log_file":("denied.csv",sample,"text/csv")}).status_code,403)
            self.assertEqual(specialist.post(path+"/detections/rerun",data={"csrf_token":token(specialist)}).status_code,403)
            self.assertEqual(specialist.post(path+"/access/revoke",data={"csrf_token":token(specialist),"member_id":resp_id}).status_code,403)
            self.assertEqual(specialist.post(path+"/access/preview",data={**p,"csrf_token":token(specialist)}).status_code,403)
        for unrelated in self.clients[4:]:
            self.assertEqual(unrelated.get(path+"/graph/data").status_code,403)
        def record_data(client,desk,subject,state,note):
            return dict(csrf_token=token(client,"/desk/"+desk),investigation_id=case,subject_id=subject,state=state,note=note)
        def subject(client,desk):
            return re.search(r'name="investigation_id" value="'+case+r'".*?name="subject_id" value="(\d+)"',client.get("/desk/"+desk).text,re.S).group(1)
        triage=record_data(responder,"responder",subject(responder,"responder"),"ESCALATED","Corporate triage")
        watch=record_data(intel,"intel",subject(intel,"intel"),"WATCH","Corporate intel")
        self.assertEqual(responder.post("/desk/responder/record",data=triage).status_code,302)
        self.assertEqual(intel.post("/desk/intel/record",data=watch).status_code,302)
        def lead_data():
            snapshot=re.search(r'name="subject_id" value="'+case+r'".*?name="snapshot" value="([a-f0-9]{64})"',lead.get("/desk/examiner").text,re.S).group(1)
            return {**record_data(lead,"examiner",case,"REVIEWED","Corporate final review"),"snapshot":snapshot}
        approval=lead_data()
        self.assertEqual(lead.post("/desk/examiner/record",data={**approval,"state":"REVISIONS"}).status_code,302)
        self.assertIn("Revisions requested",owner.get(path).text)
        self.assertEqual(lead.get(path+"/report/json").status_code,403)
        self.assertEqual(lead.post("/desk/examiner/record",data=approval).status_code,302)
        final=lead.get(path+"/report/json")
        self.assertEqual(final.status_code,200)
        self.assertIn("FINAL",final.json()["report_status"])
        self.assertEqual(len(final.json()["specialist_contributions"]),2)
        self.assertNotIn("private-client@example.test",final.text)
        self.assertNotIn("Synthetic confidential original narrative",final.text)
        self.assertIn("Corporate final review",owner.get(path).text)
        self.assertIn("Corporate triage",lead.get(path+"/report").text)
        self.assertEqual(lead.get(path+"/report/final-status").status_code,200)
        self.assertEqual(owner.get(path+"/report/json").status_code,403)
        self.assertEqual(intel.post("/desk/intel/record",data={**watch,"note":"Updated intelligence"}).status_code,302)
        self.assertEqual(lead.get(path+"/report/json").status_code,403)
        self.assertEqual(lead.post("/desk/examiner/record",data=approval).status_code,409)
        self.assertIn("Review stale",owner.get(path).text)
        self.assertEqual(lead.post("/desk/examiner/record",data=lead_data()).status_code,302)
        self.revoke(owner,path,lead_id)
        self.assertEqual(lead.get(path+"/report/json").status_code,403)
        self.assertEqual(lead.get(path+"/timeline/data").status_code,403)
        self.assertEqual(lead.get(path+"/report").status_code,403)
        self.assertEqual(lead.post("/desk/examiner/record",data=approval).status_code,403)
        # Regrant advances epoch; old approval can never revive automatically.
        self.share(owner,path,"role1@example.test","Lead Examiner")
        self.assertEqual(lead.get(path+"/report/json").status_code,403)
        self.assertEqual(lead.post("/desk/examiner/record",data=lead_data()).status_code,302)
        self.assertEqual(lead.get(path+"/report/json").status_code,200)
        self.assertEqual(owner.post(path+"/detections/rerun",data={"csrf_token":token(owner)}).status_code,302)
        self.assertEqual(lead.get(path+"/report/json").status_code,403)
        self.revoke(owner,path,lead_id)
        self.revoke(owner,path,resp_id)
        self.revoke(owner,path,intel_id)
        for specialist in (lead,responder,intel):
            self.assertEqual(specialist.get(path+"/analytics/data").status_code,403)
            self.assertEqual(specialist.get(path+"/report/final-status").status_code,403)
        # Two different Lead Examiner grants compete concurrently for the same case.
        # Both execute the same locked authorization/assignment boundary used by HTTP.
        code=r"""require 'tests/bootstrap.php'; $id=(int)$argv[1]; $uid=(int)$argv[2];
          $db=\Tracelabs\Core\Database::getConnection(); $db->beginTransaction();
          \Tracelabs\Core\Database::lockInvestigation($id);
          $recipient=\Tracelabs\Models\User::findPublicById($uid);
          $ok=\Tracelabs\Services\CaseAccess::grant($id,(int)$argv[3],$recipient);
          usleep(120000); $db->commit(); echo $ok?'granted':'denied';"""
        workers=[subprocess.Popen(["php","-r",code,case,str(uid),str(self.dispatch_id)],cwd=ROOT,env=self.env,stdout=subprocess.PIPE,stderr=subprocess.PIPE,text=True) for uid in (lead_id,newlead)]
        outcomes=[worker.communicate(timeout=15) for worker in workers]
        self.assertTrue(all(worker.returncode==0 for worker in workers), outcomes)
        self.assertEqual(sorted(out[0] for out in outcomes),["denied","granted"],outcomes)
        winner=(lead_id,newlead)[[out[0] for out in outcomes].index("granted")]
        self.revoke(owner,path,winner)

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
        data=c.get(path+"/report/draft/json").json()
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
        c=self.clients[0]
        csrf=token(c)
        for title in [" ","X"*256]:
            self.assertEqual(c.post("/investigations",data=dict(title=title,csrf_token=csrf)).status_code,422)
        self.assertEqual(c.post("/investigations",json=dict(title=[],csrf_token=csrf)).status_code,400)
        self.assertEqual(c.get("/investigations/999999").status_code,404)
        self.assertEqual(c.get("/investigations/"+self.ids[0]+"/analytics/data?category=bad").status_code,422)
        self.assertEqual(c.get("/investigations").headers["cache-control"].find("no-store")>=0,True)
        with httpx.Client(base_url=self.base,trust_env=False) as anonymous:
            csrf=token(anonymous,"/register")
            for retired in ("Faculty Evaluator","Legal Auditor"):
                r=anonymous.post("/register",data=dict(name="Retired",email="retired@example.test",role=retired,
                    password="Synthetic-password",password_confirm="Synthetic-password",csrf_token=csrf))
                self.assertEqual(r.status_code,400)
                self.assertIn("Choose one of the four operational roles",r.text)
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
