import {test,expect} from '@playwright/test';
import {randomUUID,createHash} from 'node:crypto';
import {readFile} from 'node:fs/promises';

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
        await expect(page.locator('.role-metrics > div').first()).toHaveText(/Owned cases0/);
        await page.locator('.role-hero-actions a[href="/investigations/create"]').click();
      } else {
        await expect(page.getByText(/No investigations yet/)).toBeVisible();
        await page.getByRole('link',{name:'Create first investigation'}).click();
      }
      await expect(page).toHaveURL(/\/investigations\/create$/);
      await page.fill('#title','Synthetic role review');
      await page.locator('form[action="/investigations"] button[type=submit]').click();
      await page.waitForURL('**/investigations/**/import*');
      await page.locator('#log_file').setInputFiles({name:'role-synthetic.csv',mimeType:'text/csv',buffer:sample});
      await page.waitForURL('**/timeline?imported=*');
      await page.goto('/desk/'+desk);
      const panel=page.locator('.role-decision').first();
      await panel.locator('summary').click();
      await panel.locator('[name=state]').selectOption(desk==='examiner'?'REVIEWED':desk==='responder'?'ESCALATED':'WATCH');
      await panel.locator('[name=note]').fill('Browser-tested decision');
      await panel.getByRole('button',{name:'Save decision'}).click();
      await expect(page.getByRole('status')).toContainText('saved');
      await expect(page.getByText('Browser-tested decision',{exact:false}).first()).toBeVisible();
      if(desk==='intel') {
        await page.getByRole('link',{name:'My watchlist'}).click();
        await expect(page.locator('.role-entity')).toHaveCount(1);
      }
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
