import {test,expect} from '@playwright/test';
import {randomUUID,createHash} from 'node:crypto';
import {readFile} from 'node:fs/promises';
import {execFileSync} from 'node:child_process';

const roles = [
  ['Lead Examiner','examiner','Case command'],
  ['Incident Responder','responder','Incident triage'],
  ['Threat Intel Analyst','intel','Intelligence lab'],
  ['Faculty Evaluator','faculty','Evaluation lab'],
  ['Legal Auditor','auditor','Evidence audit'],
] as const;

for (const [role,desk,heading] of roles) {
  test(`${role}: distinct workspace, real role action, and mobile layout`, async ({page}) => {
    // Reuse explicit local-only demo identities for the two review-only roles.
    // Four public sign-up routes and legacy sign-in are covered in test_http.py. This keeps the browser
    // suite within the real 8-per-five-minutes registration limit.
    const demo=desk==='faculty'?['m.director@mi6.gov','Directorate@MI6#2026']:desk==='auditor'?['auditor@tracelab.local','auditor2026']:null;
    const [email,password]=demo??[randomUUID()+'@example.test','QA-'+randomUUID()];
    const errors:string[]=[];
    page.on('pageerror',e=>errors.push(e.message));
    if (demo) {
      await page.goto('/login');
      await page.fill('#email',email); await page.fill('#password',password);
      await page.locator('form[action="/login"] button[type=submit]').click();
    } else {
      await page.goto('/register');
      await page.fill('#reg_name','Synthetic Role Reviewer');
      await page.fill('#reg_email',email);
      await page.selectOption('#reg_role',role);
      await page.fill('#reg_password',password);
      await page.fill('#reg_password_confirm',password);
      await page.locator('form[action="/register"] button[type=submit]').click();
    }
    await page.waitForURL('**/desk/'+desk);
    await expect(page.getByRole('heading',{name:heading,exact:true})).toBeVisible();
    await expect(page.locator('[data-role-workspace="'+desk+'"]')).toBeVisible();
    if (!demo) {
      const scope=page.locator('[data-role-scope="'+role+'"]');
      await expect(scope).toBeVisible();
      await expect(scope.getByRole('heading',{name:'What you can do'})).toBeVisible();
      await expect(scope.getByRole('heading',{name:'What you cannot do'})).toBeVisible();
      await expect(scope).not.toContainText(/administrator|dispatch authority|staff permission/i);
    }
    for (const width of [1440,390]) {
      await page.setViewportSize({width,height:900});
      await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth <= innerWidth+1)).toBe(true);
    }
    await page.setViewportSize({width:1440,height:900});
    const sample=await readFile('sample_data/scenario_1_brute_force.csv');
    if (desk==='faculty') {
      await page.locator('input[name=failed]').fill('5');
      await page.locator('select[name=integrity]').selectOption('bytes');
      await page.locator('select[name=model]').selectOption('lead');
      await page.getByRole('button',{name:'Evaluate answers'}).click();
      await expect(page.getByRole('status')).toContainText('Latest assessment: 3/3');
      expect((await page.request.get('/investigations/create')).status()).toBe(403);
    } else if (desk==='auditor') {
      await page.locator('input[name=digest]').fill(createHash('sha256').update(sample).digest('hex'));
      await page.getByRole('button',{name:'Compare',exact:true}).click();
      await expect(page.getByRole('status')).toContainText('Digest matches');
      await page.locator('input[name=digest]').fill('0'.repeat(64));
      await page.getByRole('button',{name:'Compare',exact:true}).click();
      await expect(page.getByRole('status')).toContainText('Digest mismatch');
    } else {
      if (desk==='examiner') {
        await expect(page.locator('.role-metrics > div').first()).toHaveText(/Available cases0/);
      } else {
        await expect(page.getByText(/No assigned cases yet/)).toBeVisible();
      }
      await expect(page.locator('a[href="/investigations/create"]')).toHaveCount(0);
      expect((await page.request.get('/investigations/create')).status()).toBe(403);
      // A synthetic Investigator is provisioned in this disposable DB only, without consuming
      // the user-facing sign-up rate allowance. Actual creation and handoff are browser actions.
      if(process.env.APP_ENV!=='test'||process.env.DATABASE_URL||process.env.POSTGRES_URL||process.env.VERCEL||process.env.VERCEL_URL||!process.env.TRACELAB_SQLITE_PATH?.startsWith('/tmp/')) throw Error('Isolated SQLite test database required');
      const writerEmail=randomUUID()+'@example.test', writerPassword='QA-'+randomUUID();
      execFileSync('php',['-r',"require 'tests/bootstrap.php'; \\Tracelabs\\Models\\User::create(json_decode(stream_get_contents(STDIN),true));"],{input:JSON.stringify({name:'Synthetic writer',email:writerEmail,role:'Investigator',password:writerPassword})});
      const context=await page.context().browser()!.newContext({baseURL:process.env.TRACELAB_TEST_BASE_URL || 'http://127.0.0.1:8080'});
      try {
        const writer=await context.newPage();
        await writer.goto('/login');
        await writer.fill('#email',writerEmail);await writer.fill('#password',writerPassword);
        await writer.locator('form[action="/login"] button[type=submit]').click();
        await writer.waitForURL('**/investigations');
        await writer.getByRole('link',{name:'Create First Investigation'}).click();
        await writer.fill('#title','Synthetic role review');
        await writer.locator('form[action="/investigations"] button[type=submit]').click();
        await writer.waitForURL('**/investigations/**/import*');
        const caseId=new URL(writer.url()).pathname.split('/')[2];
        await writer.locator('#log_file').setInputFiles({name:'role-synthetic.csv',mimeType:'text/csv',buffer:sample});
        await writer.waitForURL('**/timeline?imported=*');
        await writer.goto('/investigations/'+caseId);
        await writer.fill('#handoffEmail',email);
        await writer.selectOption('#handoffRole',role);
        await writer.getByRole('button',{name:'Review assignment'}).click();
        await expect(writer.getByRole('heading',{name:'Confirm case assignment'})).toBeVisible();
        await writer.locator('input[name=confirm]').check();
        await writer.getByRole('button',{name:desk==='examiner'?'Submit for review':'Confirm assignment'}).click();
        await expect(writer.getByRole('status')).toContainText('Assignment saved');
        await page.goto('/investigations/'+caseId+'/import');
        await expect(page.locator('#log_file')).toHaveCount(0);
        await page.goto('/desk/'+desk);
        const panel=page.locator('.role-decision').first();
        await panel.locator('summary').click();
        await panel.locator('[name=state]').selectOption(desk==='examiner'?'REVIEWED':desk==='responder'?'ESCALATED':'WATCH');
        await panel.locator('[name=note]').fill('Browser-tested decision');
        await panel.getByRole('button',{name:'Save decision'}).click();
        await expect(page.getByRole('status')).toContainText('saved');
        await expect(page.getByText('Browser-tested decision',{exact:false}).first()).toBeVisible();
        if(desk==='examiner') {
          await page.goto('/investigations/'+caseId+'/report');
          await expect(page.getByRole('heading',{name:'Final report — examiner reviewed'})).toBeVisible();
          await expect(page.getByRole('link',{name:'Export final JSON'})).toBeVisible();
          expect((await page.request.get('/investigations/'+caseId+'/report/json')).status()).toBe(200);
          await writer.goto('/investigations/'+caseId+'/report');
          await expect(writer.getByRole('link',{name:'Export final JSON'})).toHaveCount(0);
          expect((await writer.request.get('/investigations/'+caseId+'/report/json')).status()).toBe(403);
        }
        if(desk==='intel') {
          await page.getByRole('link',{name:'My watchlist'}).click();
          await expect(page.locator('.role-entity')).toHaveCount(1);
        }
      } finally {await context.close();}
      await page.goto('/desk/'+desk);
    }
    await page.setViewportSize({width:390,height:844});
    await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth <= innerWidth+1)).toBe(true);
    await page.setViewportSize({width:1440,height:900});
    await page.evaluate(()=>window.scrollTo(0,0));
    await page.screenshot({path:test.info().outputPath(desk+'-desktop.png'),fullPage:false});
    await page.setViewportSize({width:390,height:844});
    await page.evaluate(()=>window.scrollTo(0,0));
    await page.screenshot({path:test.info().outputPath(desk+'-mobile.png'),fullPage:false});
    await page.setViewportSize({width:1440,height:900});
    await page.locator('form[action="/logout"] button').first().click();
    await page.waitForURL('**/login');
    await page.fill('#email',email); await page.fill('#password',password);
    await page.locator('form[action="/login"] button[type=submit]').click();
    await page.waitForURL('**/desk/'+desk);
    await expect(page.getByRole('heading',{name:heading,exact:true})).toBeVisible();
    const wrongDesk=desk==='examiner'?'intel':'examiner';
    expect((await page.request.get('/desk/'+wrongDesk)).status()).toBe(403);
    expect(errors).toEqual([]);
  });
}


test('Registration offers exactly four operational roles and explains their hierarchy', async ({page}) => {
  await page.goto('/register');
  await expect(page.locator('#reg_role option')).toHaveCount(4);
  expect(await page.locator('#reg_role option').allTextContents()).toEqual(['Investigator','Lead Examiner','Incident Responder','Threat Intel Analyst']);
  await page.locator('#roleGuide summary').click();
  await expect(page.locator('#roleGuide .auth-role-item')).toHaveCount(4);
  await expect(page.locator('#roleGuide')).toContainText('Review evidence quality');
  await expect(page.locator('#panelRegister')).not.toContainText(/administrator|dispatch authority|staff permission|authorized lead/i);
  expect(await page.locator('#roleGuide').evaluate(el=>el.getBoundingClientRect().height)).toBeLessThan(360);
  await page.setViewportSize({width:320,height:740});
  await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1)).toBe(true);
});
