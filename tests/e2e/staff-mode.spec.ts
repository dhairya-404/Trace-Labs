import {test, expect, Page, BrowserContext} from '@playwright/test';
import {randomUUID, createHash} from 'node:crypto';
import {readFile} from 'node:fs/promises';

// Run separately against a fresh disposable local staff-mode server. No real identities.
test.skip(process.env.TRACELAB_STAFF_E2E !== '1','requires isolated staff-mode fixture');
test('secure staff onboarding and one-docket customer-to-final-report browser journey', async ({browser,baseURL}) => {
  test.setTimeout(180000);
  expect(new URL(baseURL!).hostname).toBe('127.0.0.1');
  const password=process.env.QA_PASSWORD!;
  expect(password.length).toBeGreaterThanOrEqual(12);
  const contexts: BrowserContext[]=[];
  const errors: string[]=[];
  const email={owner:'owner-browser@example.test',admin:'admin-browser@example.test',
    lead:randomUUID()+'@example.test',investigator:randomUUID()+'@example.test',
    responder:randomUUID()+'@example.test',intel:randomUUID()+'@example.test'};
  async function fresh(width=1440){
    const c=await browser.newContext({baseURL,viewport:{width,height:900},reducedMotion:'reduce'});contexts.push(c);
    const p=await c.newPage();p.on('pageerror',e=>errors.push(e.message));return p;
  }
  async function signIn(page:Page,email:string,home:string){
    await page.goto('/login');await page.locator('#email').fill(email);await page.locator('#password').fill(password);
    await page.getByRole('button',{name:'Sign in',exact:true}).click();await page.waitForURL('**'+home);
  }
  async function accountChange(page:Page,address:string,action:string){
    await page.goto('/staff');
    const row=page.locator('tbody tr').filter({hasText:address});
    await expect(row).toHaveCount(1);
    await row.locator('select[name=action]').selectOption(action);
    await row.locator('input[name=confirm]').check();
    await row.getByRole('button',{name:'Apply change'}).click();
    await page.waitForURL('**/staff');
  }
  async function invite(manager:Page,address:string,role:string,name:string,home:string,width=1440){
    await manager.goto('/staff');
    await manager.locator('#inviteEmail').fill(address);await manager.locator('#inviteRole').selectOption(role);
    await manager.getByRole('button',{name:'Create private invitation'}).click();
    await expect(manager.locator('#newInvite')).toBeVisible();
    const link=await manager.locator('#newInvite').inputValue();
    expect(new URL(link).hostname).toBe('127.0.0.1');
    expect(new URL(link).hash).toMatch(/^#invite=[a-f0-9]{64}$/);
    const page=await fresh(width);
    await page.goto(link);
    await expect(page.locator('#invite_token')).toHaveValue(/^[a-f0-9]{64}$/);
    expect(new URL(page.url()).hash).toBe('');
    await page.locator('#reg_name').fill(name);await page.locator('#reg_email').fill(address);
    await page.locator('#reg_password').fill(password);await page.locator('#reg_password_confirm').fill(password);
    await page.getByRole('button',{name:'Accept invitation',exact:true}).click();await page.waitForURL('**'+home);
    await page.goto('/account');await expect(page.getByText(address,{exact:true})).toBeVisible();
    const id=(await page.locator('#myAccountId').textContent())!.trim();
    expect(id).toMatch(/^\d+$/);
    return {page,id};
  }
  async function share(page:Page,path:string,address:string,role:string){
    await page.goto(path+'#case-handoff');
    await page.locator('#handoffEmail').fill(address);await page.locator('#handoffRole').selectOption(role);
    await page.getByRole('button',{name:'Review assignment'}).click();
    await expect(page.getByRole('heading',{name:'Confirm case assignment'})).toBeVisible();
    await expect(page.getByText(address,{exact:true})).toBeVisible();
    await page.locator('input[name=confirm]').check();
    await page.getByRole('button',{name:role==='Lead Examiner'?'Submit for review':'Confirm assignment',exact:true}).click();
    await expect(page.getByText('Assignment saved.',{exact:false})).toBeVisible();
  }
  async function decision(page:Page,card:string,state:string,note:string){
    const panel=page.locator(card).first();
    await expect(panel).toBeVisible();
    await panel.locator('details.role-decision summary').click();
    await panel.locator('select[name=state]').selectOption(state);
    await panel.locator('textarea[name=note]').fill(note);
    await panel.getByRole('button',{name:'Save decision'}).click();
    await expect(page.getByRole('status').filter({hasText:'saved'}).first()).toBeVisible();
  }
  try{
    const customer=await fresh(390);await customer.goto('/');
    await expect(customer.locator('a[href="/register"]')).toHaveCount(0);
    await customer.locator('.hero-request-button').click();
    await expect(customer.getByRole('heading',{name:'Request an Investigation',exact:true})).toBeVisible();
    await customer.locator('#inq_company').fill('Synthetic customer workflow');
    await customer.locator('#inq_email').fill('synthetic-private-client@example.test');
    await customer.locator('#inq_urgency').selectOption('insider');
    await customer.locator('#inq_details').fill('Synthetic private incident narrative');
    await customer.getByRole('checkbox',{name:'Windows Event Logs'}).check();
    await customer.getByRole('button',{name:'Submit investigation request'}).click();
    await expect(customer.locator('#inquirySuccessState')).toBeVisible();
    const docket=(await customer.locator('#inquiryRefCode').textContent())!.trim();
    expect(docket).toMatch(/INQ-/);
    const owner=await fresh();await signIn(owner,email.owner,'/staff');
    await expect(owner.getByText('Super Admin',{exact:true}).first()).toBeVisible();
    await accountChange(owner,email.admin,'APPROVE');
    await accountChange(owner,email.admin,'APPOINT_ADMIN');
    const manager=await fresh();await signIn(manager,email.admin,'/staff');
    await expect(manager.getByText(email.owner,{exact:true})).toHaveCount(0);
    const lead=await invite(manager,email.lead,'Lead Examiner','Synthetic Lead','/desk/examiner');
    const inv=await invite(manager,email.investigator,'Investigator','Synthetic Investigator','/investigations');
    const resp=await invite(manager,email.responder,'Incident Responder','Synthetic Responder','/desk/responder',390);
    const intel=await invite(manager,email.intel,'Threat Intel Analyst','Synthetic Intel','/desk/intel');
    await lead.page.goto('/desk/examiner');
    await lead.page.getByRole('link',{name:/Command center ·/i}).click();
    const card=lead.page.locator('article.inquiry-docket').filter({hasText:docket});
    await expect(card).toBeVisible();
    await card.locator('select[name=assigned_user_id]').selectOption(inv.id);
    await card.locator('textarea[name=brief]').fill('Review synthetic authentication evidence.');
    await card.getByRole('button',{name:'Dispatch',exact:true}).click();
    await expect(lead.page.getByText('Docket dispatched.',{exact:false})).toBeVisible();
    await inv.page.goto('/investigations');
    const inbox=inv.page.locator('#assigned-dockets tr').filter({hasText:docket});
    await expect(inbox).toBeVisible();
    await expect(inv.page.getByText('synthetic-private-client@example.test',{exact:false})).toHaveCount(0);
    await inbox.getByRole('link',{name:'Open Workspace'}).click();
    const path=new URL(inv.page.url()).pathname;
    expect(path).toMatch(/^\/investigations\/\d+$/);
    expect((await manager.request.get(path)).status()).toBe(403);
    expect((await owner.request.get(path)).status()).toBe(403);
    await inv.page.goto(path+'/import');
    const sample=await readFile('sample_data/scenario_1_brute_force.csv');
    await inv.page.locator('#log_file').setInputFiles({name:'synthetic-evidence.csv',mimeType:'text/csv',buffer:sample});
    await inv.page.waitForURL('**/timeline?imported=*',{timeout:30000});
    await inv.page.goto(path+'/import');
    await expect(inv.page.getByText('synthetic-evidence.csv',{exact:true}).first()).toBeVisible();
    await inv.page.goto(path+'/report');
    await expect(inv.page.getByRole('link',{name:'Export draft JSON'})).toBeVisible();
    expect((await inv.page.request.get(path+'/report/json')).status()).toBe(403);
    await share(inv.page,path,email.responder,'Incident Responder');
    await share(inv.page,path,email.intel,'Threat Intel Analyst');
    await share(inv.page,path,email.lead,'Lead Examiner');
    await resp.page.goto('/desk/responder');await decision(resp.page,'.role-alert','ESCALATED','Synthetic responder disposition');
    await intel.page.goto('/desk/intel');await decision(intel.page,'.role-entity','WATCH','Synthetic intelligence watch');
    await lead.page.goto('/desk/examiner');
    await decision(lead.page,'.role-case','REVISIONS','Request a synthetic review revision');
    expect((await lead.page.request.get(path+'/report/json')).status()).toBe(403);
    await lead.page.goto('/desk/examiner');await decision(lead.page,'.role-case','REVIEWED','Approve the synthetic case after review.');
    await lead.page.getByRole('link',{name:'Final dossier'}).click();
    await expect(lead.page.getByRole('link',{name:'Export final JSON'})).toBeVisible();
    await expect(lead.page.locator('#printFinal')).toBeVisible();
    const response=await lead.page.request.get(path+'/report/json');expect(response.status()).toBe(200);
    const payload=await response.json();expect(payload.report_status).toContain('FINAL');expect(payload.specialist_contributions).toHaveLength(2);
    expect(payload.evidence_files[0].sha256_hash).toBe(createHash('sha256').update(sample).digest('hex'));
    expect(JSON.stringify(payload)).not.toContain('synthetic-private-client@example.test');
    // Verify print action checks the current server review before invoking the browser print dialog.
    await lead.page.evaluate(()=>{(window as any).__printed=false;window.print=()=>{(window as any).__printed=true;};});
    await lead.page.locator('#printFinal').click();
    await expect.poll(()=>lead.page.evaluate(()=>(window as any).__printed)).toBe(true);
    await lead.page.screenshot({path:test.info().outputPath('staff-final-report.png'),fullPage:true});
    // A revoked-and-regranted specialist must not revive an old decision or final approval.
    await inv.page.goto(path+'#case-handoff');
    const assigned=inv.page.locator('#case-handoff article.role-ledger').filter({hasText:email.responder});
    await assigned.getByRole('button',{name:'Revoke',exact:true}).click();
    await expect(inv.page.getByText('Assignment revoked.',{exact:false})).toBeVisible();
    await share(inv.page,path,email.responder,'Incident Responder');
    await resp.page.goto('/desk/responder');
    await expect(resp.page.getByText('Synthetic responder disposition',{exact:true})).toHaveCount(0);
    await expect(resp.page.locator('.role-alert').first().locator('details summary')).toHaveText('Record decision');
    await decision(resp.page,'.role-alert','ESCALATED','Fresh disposition after regrant');
    expect((await lead.page.request.get(path+'/report/json')).status()).toBe(403);
    await lead.page.evaluate(()=>{(window as any).__printed=false;});
    const alerted=lead.page.waitForEvent('dialog').then(async d=>{expect(d.message()).toContain('Review or access changed');await d.accept();});
    await lead.page.locator('#printFinal').click();
    await alerted;
    expect(await lead.page.evaluate(()=>(window as any).__printed)).toBe(false);
    await lead.page.goto('/desk/examiner');await decision(lead.page,'.role-case','REVIEWED','Reapprove after the fresh disposition.');
    await lead.page.getByRole('link',{name:'Final dossier'}).click();
    const renewed=await lead.page.request.get(path+'/report/json');
    expect(renewed.status()).toBe(200);
    expect(await renewed.text()).toContain('Fresh disposition after regrant');
    expect(await renewed.text()).not.toContain('Synthetic responder disposition');
    // Staff and authority limits remain even after the official report.
    expect((await resp.page.request.get(path+'/report/json')).status()).toBe(403);
    expect((await intel.page.request.get('/staff')).status()).toBe(403);
    for(const page of [customer,owner,manager,lead.page,inv.page,resp.page,intel.page]){
      await page.setViewportSize({width:390,height:844});
      await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1)).toBe(true);
    }
    // Legacy-to-staff transition: an inactive old Lead grant must be visibly revocable by its owner only.
    await manager.setViewportSize({width:1440,height:900});
    await accountChange(manager,'legacy-browser@example.test','APPROVE');
    const legacy=await fresh();await signIn(legacy,'legacy-browser@example.test','/investigations');
    const link=await legacy.getByRole('link',{name:'Legacy migration browser case',exact:true}).getAttribute('href');
    expect(link).toMatch(/^\/investigations\/\d+$/);
    const legacyPath=link!;
    await legacy.goto(legacyPath+'#case-handoff');
    const dormant=legacy.locator('#case-handoff article.role-ledger').filter({hasText:'dormant-browser@example.test'});
    await expect(dormant.getByText('Inactive assignment',{exact:true})).toBeVisible();
    expect((await manager.request.get(legacyPath)).status()).toBe(403);
    expect((await lead.page.request.get(legacyPath)).status()).toBe(403);
    await legacy.locator('#handoffEmail').fill(email.lead);await legacy.locator('#handoffRole').selectOption('Lead Examiner');
    await legacy.getByRole('button',{name:'Review assignment'}).click();
    await legacy.locator('input[name=confirm]').check();
    await legacy.getByRole('button',{name:'Submit for review',exact:true}).click();
    await expect(legacy.getByText('may be inactive',{exact:false})).toBeVisible();
    await legacy.goto(legacyPath+'#case-handoff');
    await dormant.getByRole('button',{name:'Revoke',exact:true}).click();
    await expect(legacy.getByText('Assignment revoked.',{exact:false})).toBeVisible();
    await expect(dormant).toHaveCount(0);
    await share(legacy,legacyPath,email.lead,'Lead Examiner');
    expect((await lead.page.request.get(legacyPath)).status()).toBe(200);
    expect(errors).toEqual([]);
  } finally {for(const c of contexts)await c.close();}
});
