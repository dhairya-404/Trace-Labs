import {test, expect, Page, BrowserContext} from '@playwright/test';
import {randomUUID, createHash} from 'node:crypto';
import {readFile,writeFile} from 'node:fs/promises';

// Run separately against a fresh disposable local staff-mode server. No real identities.
test.skip(process.env.TRACELAB_STAFF_E2E !== '1','requires isolated staff-mode fixture');
test('secure staff onboarding and one-docket customer-to-final-report browser journey', async ({browser,baseURL}) => {
  test.setTimeout(300000);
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
  const visual=process.env.TRACELAB_VISUAL_AUDIT==='1';
  const findings: Array<any>=[];
  async function inspect(page:Page,label:string,route:string){
    if(!visual)return;
    for(const [width,theme] of [[1440,'dark'],[1024,'dark'],[768,'dark'],[390,'dark'],[320,'dark'],[390,'light']] as const){
      await page.setViewportSize({width,height:900});
      await page.goto(route);
      await page.evaluate(t=>{localStorage.setItem('tracelab-theme',t);document.documentElement.setAttribute('data-theme',t);document.documentElement.setAttribute('data-bs-theme',t);},theme);
      await page.waitForTimeout(120);
      const geometry=await page.evaluate(()=>{
        const w=innerWidth;
        const items=[...document.querySelectorAll('body *')].filter(el=>{
          const r=el.getBoundingClientRect(),st=getComputedStyle(el);
          return r.width>0 && r.height>0 && st.visibility!=='hidden' && st.display!=='none' && (r.right>w+1 || r.left<-1) &&
            !el.closest('.table-responsive,.sp-table-wrap,.tl-splunk-scroll,.vis-timeline,pre,svg,[aria-hidden="true"],.visually-hidden');
        }).map(el=>({tag:el.tagName,id:el.id,cls:typeof el.className==='string'?el.className.slice(0,110):'',text:(el.textContent||'').trim().slice(0,95),x:Math.round(el.getBoundingClientRect().left),r:Math.round(el.getBoundingClientRect().right)}));
        return {scroll:document.documentElement.scrollWidth,width:w,body:document.body.scrollWidth,over:items.slice(0,20)};
      });
      if(geometry.scroll>width+1 || geometry.over.length) findings.push({label,width,theme,...geometry});
      if(width===1440||width===390) await page.screenshot({path:test.info().outputPath('audit-'+label+'-'+width+'-'+theme+'.png'),fullPage:false,animations:'disabled'});
    }
    await page.setViewportSize({width:1440,height:900});
    await page.evaluate(()=>localStorage.setItem('tracelab-theme','dark'));
  }
  try{
    const customer=await fresh(390);await customer.goto('/');
    if(visual){
      for(const [label,route] of [['home','/'],['inquiry','/inquire'],['siem','/logs'],['windows','/logs/windows-event-4624-logon-analyzer'],['palo','/logs/palo-alto-traffic-exfiltration-timeline'],['ssh','/logs/ssh-auth-log-brute-force-visualizer'],['apache','/logs/apache-access-log-analyzer'],['login','/login'],['register','/register']]){
        await inspect(customer,label,route);
      }
      await customer.setViewportSize({width:390,height:844});await customer.goto('/');
      const menu=customer.getByRole('button',{name:'Toggle navigation'});
      await menu.click();await expect(menu).toHaveAttribute('aria-expanded','true');
      const beforeTheme=await customer.locator('html').getAttribute('data-theme');
      await customer.locator('#themeToggleBtn').click();
      await expect(customer.locator('html')).toHaveAttribute('data-theme',beforeTheme==='dark'?'light':'dark');
      await customer.locator('#themeToggleBtn').click();
      await expect(customer.locator('html')).toHaveAttribute('data-theme',beforeTheme!);
      await customer.screenshot({path:test.info().outputPath('audit-mobile-nav-open.png'),animations:'disabled'});
      await menu.click();await expect(menu).toHaveAttribute('aria-expanded','false');
      await customer.goto('/');
    }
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
    const pendingAccount=manager.locator('tbody tr').filter({hasText:'legacy-browser@example.test'});
    for(const width of [390,320]){
      await manager.setViewportSize({width,height:844});
      const action=await pendingAccount.getByRole('button',{name:'Apply change'}).boundingBox();
      expect(action!.x).toBeGreaterThanOrEqual(0);expect(action!.x+action!.width).toBeLessThanOrEqual(width+1);
      expect(Math.round(action!.height)).toBeGreaterThanOrEqual(44);
      if(visual && width===390)await pendingAccount.screenshot({path:test.info().outputPath('audit-mobile-staff-actions.png')});
    }
    await manager.setViewportSize({width:1440,height:900});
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
    for(const width of [390,320]){
      await inv.page.setViewportSize({width,height:844});
      const action=await inbox.getByRole('link',{name:'Open Workspace'}).boundingBox();
      expect(action!.x).toBeGreaterThanOrEqual(0);expect(action!.x+action!.width).toBeLessThanOrEqual(width+1);
      expect(Math.round(action!.height)).toBeGreaterThanOrEqual(44);
      if(visual && width===390)await inbox.screenshot({path:test.info().outputPath('audit-mobile-docket-actions.png')});
    }
    await inv.page.setViewportSize({width:1440,height:900});
    await expect(inv.page.getByText('synthetic-private-client@example.test',{exact:false})).toHaveCount(0);
    await inbox.getByRole('link',{name:'Open Workspace'}).click();
    const path=new URL(inv.page.url()).pathname;
    expect(path).toMatch(/^\/investigations\/\d+$/);
    expect((await manager.request.get(path)).status()).toBe(403);
    expect((await owner.request.get(path)).status()).toBe(403);
    await inv.page.goto(path+'/import');
    const sample=await readFile('sample_data/scenario_1_brute_force.csv');
    const evidenceName=visual?'synthetic-'+ 'a'.repeat(170)+'.csv':'synthetic-evidence.csv';
    await inv.page.locator('#log_file').setInputFiles({name:evidenceName,mimeType:'text/csv',buffer:sample});
    await inv.page.waitForURL('**/timeline?imported=*',{timeout:30000});
    await inv.page.goto(path+'/import');
    await expect(inv.page.getByText(evidenceName,{exact:true}).first()).toBeVisible();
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
    await expect(lead.page.getByText('Review Findings',{exact:true})).toBeVisible();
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
    if(visual){
      for(const [label,page,route] of [
        ['super-admin',owner,'/staff'],['admin',manager,'/staff'],['inquiry-queue',lead.page,'/admin/inquiries'],
        ['investigator',inv.page,'/investigations'],['lead',lead.page,'/desk/examiner'],['responder',resp.page,'/desk/responder'],
        ['intel',intel.page,'/desk/intel'],['account',inv.page,'/account'],['overview',inv.page,path],['manifest',inv.page,path+'/import'],
        ['readonly-manifest',resp.page,path+'/import'],['timeline',inv.page,path+'/timeline'],
        ['graph',inv.page,path+'/graph'],['detections',inv.page,path+'/detections'],['final-report',lead.page,path+'/report']
      ] as Array<[string,Page,string]>) await inspect(page,label,route);
      await writeFile(test.info().outputPath('visual-findings.json'),JSON.stringify(findings,null,2));
      // Complete provenance, including long filenames and SHA-256, must stay inside each card.
      for(const [page,route,selector] of [
        [inv.page,path+'/import','.tl-evidence-file-heading'],[inv.page,path+'/detections','.tl-provenance-text'],
        [resp.page,path+'/import','.role-ledger'],[lead.page,path+'/report','.tl-report-evidence-table']
      ] as Array<[Page,string,string]>){
        await page.setViewportSize({width:320,height:844});await page.goto(route);
        const region=page.locator(selector).filter({hasText:evidenceName}).first();
        await expect(region).toBeVisible();
        expect(await region.evaluate(el=>el.scrollWidth<=el.clientWidth+1)).toBe(true);
        const nameText=region.getByText(evidenceName,{exact:true});
        await expect(nameText.first()).toBeVisible();
        expect(await nameText.first().evaluate(el=>{
          const range=document.createRange();range.selectNodeContents(el);
          const rects=[...range.getClientRects()],host=el.closest('.tl-evidence-file-heading,.tl-provenance-text,.role-ledger,.tl-report-evidence-table')!.getBoundingClientRect();
          return rects.every(r=>r.left>=host.left-1 && r.right<=host.right+1);
        })).toBe(true);
        if(route.endsWith('/report')) {
          await region.screenshot({path:test.info().outputPath('audit-report-evidence-320.png')});
          await page.pdf({path:test.info().outputPath('audit-final-report-print.pdf'),format:'A4'});
        }else await region.screenshot({path:test.info().outputPath('audit-'+selector.replace(/[^a-z]-?/gi,'')+'-provenance.png')});
      }
      await inv.page.setViewportSize({width:1440,height:900});await inv.page.goto(path);
      await inv.page.getByRole('textbox',{name:'Filter case events'}).fill('no-such-synthetic-event');
      await expect(inv.page.locator('#splunkMatchCount')).toHaveText('0');
      await expect(inv.page.locator('#splunkEventDetail')).toContainText('No matching events.');
      await inv.page.getByRole('button',{name:'Clear case event filter'}).click();
      await expect(inv.page.locator('#splunkMatchCount')).toHaveText('17');
      await inv.page.locator('.splunk-event-row').nth(1).press('Enter');
      await expect(inv.page.locator('.splunk-event-row').nth(1)).toHaveClass(/is-selected-row/);
      const range=inv.page.waitForResponse(r=>r.url().includes('/analytics/data?range=1h'));
      await inv.page.locator('#chartRangeFilter').selectOption('1h');expect((await range).status()).toBe(200);
      const cat=inv.page.waitForResponse(r=>r.url().includes('category=AUTH'));
      await inv.page.locator('#chartCategoryFilter').selectOption('AUTH');expect((await cat).status()).toBe(200);
      await inv.page.goto(path+'/timeline');
      await inv.page.locator('#liveSearchInput').fill('no-such-synthetic-account');
      await expect(inv.page.locator('#noMatchRow')).toBeVisible();
      await inv.page.locator('#clearSearchBtn').click();
      await expect(inv.page.locator('#noMatchRow')).toBeHidden();
      await inv.page.locator('#modeUnifiedBtn').click();await inv.page.locator('#modeSwimlanesBtn').click();
      await inv.page.getByRole('button',{name:'1h',exact:true}).click();await inv.page.getByRole('button',{name:'24h',exact:true}).click();
      await inv.page.getByRole('button',{name:'Fit all events',exact:true}).click();
      await inv.page.locator('#flaggedOnlyBtn').click();await inv.page.locator('#flaggedOnlyBtn').click();
      for(const width of [1440,768,390,320]){
        await inv.page.setViewportSize({width,height:844});
        await inv.page.locator('#eventsTableBody tr[data-id] button').first().click();
        await expect(inv.page.locator('#eventModal.show')).toBeVisible();
        await inv.page.screenshot({path:test.info().outputPath('audit-event-modal-'+width+'.png'),animations:'disabled'});
        const modal=await inv.page.locator('#eventModal .modal-content').boundingBox();
        if(!modal || modal.x<0 || modal.x+modal.width>width+1) findings.push({label:'event-modal',width,modal});
        await inv.page.locator('#eventModal .modal-footer button').click();await expect(inv.page.locator('#eventModal')).toBeHidden();
      }
      await inv.page.setViewportSize({width:1440,height:900});await inv.page.goto(path+'/graph');
      await inv.page.locator('#spSearchInput').fill('no-such-synthetic-entity');
      await expect(inv.page.locator('#spEntitiesEmpty')).toBeVisible();
      await inv.page.locator('#spResetBtn').click();
      await expect(inv.page.locator('#spEntitiesEmpty')).toBeHidden();
      await inv.page.locator('#spSortSelect').selectOption('value_asc');
      const entitiesTab=inv.page.getByRole('tab',{name:/Entities/});await entitiesTab.focus();await entitiesTab.press('ArrowRight');
      await expect(inv.page.locator('#spPaneLinks')).toBeVisible();
      await inv.page.getByRole('tab',{name:'Raw JSON'}).click();await expect(inv.page.locator('#spPaneRaw')).toBeVisible();
      await inv.page.getByRole('tab',{name:/Entities/}).click();
      const dl=inv.page.waitForEvent('download');await inv.page.locator('#spExportCsvBtn').click();expect((await dl).suggestedFilename()).toMatch(/\.csv$/);
      const jsonDl=inv.page.waitForEvent('download');await inv.page.locator('#spExportJsonBtn').click();expect((await jsonDl).suggestedFilename()).toMatch(/\.json$/);
      await inv.page.locator('.sp-copy-btn').first().click();
      await expect(inv.page.locator('#spStatusText')).toHaveText(/Value copied|Copy unavailable/);


      console.log('VISUAL_AUDIT '+JSON.stringify(findings.map(f=>({label:f.label,width:f.width,theme:f.theme,scroll:f.scroll,body:f.body,count:f.over?.length}))));
      await writeFile(test.info().outputPath('visual-findings.json'),JSON.stringify(findings,null,2));
      expect(findings.filter(f=>f.scroll>f.width+1 || f.modal)).toEqual([]);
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
    await legacy.goto(legacyPath+'/import');
    const arbitrary=Buffer.from('timestamp,account,ip_address,action,status\n2026-12-01T10:00:00Z,customer-test-user,203.0.113.9,login_success,success');
    await legacy.locator('#log_file').setInputFiles({name:'custom-customer-test.csv',mimeType:'text/csv',buffer:arbitrary});
    await legacy.waitForURL('**/timeline?imported=*');
    await expect(legacy.locator('[data-quick-search="customer-test-user"]')).toBeVisible();
    await expect(legacy.locator('[data-quick-search="203.0.113.9"]')).toBeVisible();
    await expect(legacy.locator('[data-quick-search="alice"],[data-quick-search="admin.finance"]')).toHaveCount(0);
    await legacy.locator('[data-quick-search="customer-test-user"]').click();
    await expect(legacy.locator('#liveSearchInput')).toHaveValue('customer-test-user');
    await expect(legacy.locator('#noMatchRow')).toBeHidden();

    expect(errors).toEqual([]);
  } finally {for(const c of contexts)await c.close();}
});
