import {test, expect} from '@playwright/test';
import {createHash, randomUUID} from 'node:crypto';

const header = 'timestamp,account,ip_address,action,status';
const valid = header + '\n2026-11-07 02:14:05,qa,192.0.2.10,login_failed,failed';
test.describe('mentor demo regression', () => {
  test('retired public demo redirects and professional public pages have no playground links', async ({page}) => {
    for (const path of ['/playground','/playground?sample=windows-event-4624-logon-analyzer']) {
      const firstResponse=await page.request.get(path,{maxRedirects:0});
      expect(firstResponse.status()).toBe(302);
      expect(firstResponse.headers().location).toBe('/inquire');
      await page.goto(path);
      await expect(page).toHaveURL(/\/inquire$/);
      await expect(page.locator('#playgroundTimeline')).toHaveCount(0);
    }
    for(const path of ['/','/inquire','/logs','/login','/register']) {
      await page.goto(path);
      await expect(page.locator('a[href*="/playground"]')).toHaveCount(0);
      await expect(page.getByText(/playground/i)).toHaveCount(0);
    }
  });
  test('published SIEM guides retain synthetic snippets and request investigation links', async ({page}) => {
    for (const slug of ['windows-event-4624-logon-analyzer','palo-alto-traffic-exfiltration-timeline','ssh-auth-log-brute-force-visualizer','apache-access-log-analyzer']) {
      await page.goto('/logs/'+slug);
      await expect(page.getByRole('heading',{name:/Raw Log Snippet/})).toBeVisible();
      expect((await page.locator('pre').innerText()).length).toBeGreaterThan(100);
      await expect(page.locator('a[href*="/playground"]')).toHaveCount(0);
      await page.getByRole('link',{name:'Request an Investigation',exact:true}).click();
      await expect(page).toHaveURL(/\/inquire$/);
    }
  });
  test('dedicated inquiry navigation, validation and successful isolated submission', async ({page}) => {
    const errors:string[]=[];
    page.on('pageerror',error=>errors.push(error.message));
    await page.goto('/#inquire');
    await expect(page.locator('#inquiryForm')).toHaveCount(0);
    await expect(page.locator('nav a[href="/inquire"]')).toHaveText('Request investigation');
    const cta=page.locator('.hero-vanta-content a[href="/inquire"]');
    await expect(cta).toHaveCount(1);
    await expect(cta).toHaveText('Request an Investigation');
    await expect(page.locator('main a[href="/inquire"]')).toHaveCount(1);
    await expect(page.locator('.hero-vanta-content .btn-primary')).toHaveCount(1);
    await expect(page.locator('#inquire')).toBeVisible();
    await expect(page.locator('footer a[href="/inquire"]')).toHaveCount(1);
    for(const width of [1440,390,320]) {
      await page.setViewportSize({width,height:900});
      await page.goto('/');
      await expect(cta).toBeVisible();
      await expect(cta).toBeInViewport();
      expect(await cta.evaluate(el=>Math.round(el.getBoundingClientRect().height))).toBeGreaterThanOrEqual(58);
      await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1)).toBe(true);
      if(width<576) {
        const bounds=await cta.boundingBox();
        const wrapper=await page.locator('#inquire').boundingBox();
        expect(bounds!.width).toBeGreaterThanOrEqual(wrapper!.width-1);
      }
      await page.screenshot({path:test.info().outputPath(`hero-request-${width}.png`),animations:'disabled'});
    }
    await page.setViewportSize({width:1440,height:900});
    await page.goto('/#inquire');
    await page.locator('#inquire').getByRole('link',{name:'Request an Investigation',exact:true}).click();
    await expect(page).toHaveURL(/\/inquire$/);
    await expect(page.getByRole('heading',{name:'Request an Investigation',exact:true})).toBeVisible();
    await expect(page.locator('#inquiryForm')).toBeVisible();
    await expect(page.locator('#inquiryForm input[name="sources[]"]')).toHaveCount(5);

    for(const width of [1440,390,320]) {
      await page.setViewportSize({width,height:900});
      await expect.poll(()=>page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1)).toBe(true);
      expect(await page.locator('#inq_company').evaluate(el=>el.getBoundingClientRect().height)).toBeGreaterThanOrEqual(44);
      expect(await page.locator('#inq_details').evaluate(el=>el.getBoundingClientRect().height)).toBeGreaterThanOrEqual(100);
      await page.screenshot({path:test.info().outputPath(`public-inquiry-${width}.png`),fullPage:true,animations:'disabled'});
    }
    await page.setViewportSize({width:1440,height:900});

    // Preserve old account-help URLs and the link from the sign-in screen.
    await page.goto('/?help=access#inquire');
    expect(new URL(page.url()).pathname).toBe('/inquire');
    await expect(page.locator('#inq_urgency')).toHaveValue('support');
    await expect(page.locator('#inq_details')).toHaveJSProperty('required',true);
    await page.goto('/login');
    await page.getByRole('link',{name:'Need help signing in?'}).click();
    expect(new URL(page.url()).pathname).toBe('/inquire');
    await expect(page.locator('#inq_urgency')).toHaveValue('support');
    await page.goto('/inquire');

    await page.locator('#inq_company').fill('   ');
    await page.locator('#inq_email').fill('not-an-email');
    await page.locator('#inq_urgency').selectOption('critical');
    await page.locator('#inquiryForm button[type=submit]').click();
    await expect(page.locator('#inq_company')).toHaveJSProperty('validationMessage','Enter at least two non-space characters.');
    await page.locator('#inq_company').fill('QA synthetic client');
    expect(await page.locator('#inq_email').evaluate((el:HTMLInputElement)=>el.validity.typeMismatch)).toBe(true);
    await page.locator('#inq_email').fill('qa@example.test');
    await page.locator('#inquiryForm button[type=submit]').click();
    await expect(page.locator('#inq_details')).toHaveJSProperty('validationMessage','Describe the request using at least 10 characters.');
    const description='Synthetic QA inquiry only; no real incident.';
    await page.locator('#inq_details').fill(description);
    await expect(page.locator('#inq_details_count')).toHaveText(description.length+' / 2000');
    await page.getByRole('checkbox',{name:'Windows Event Logs'}).check();

    const csrf=page.locator('#inquiryForm input[name="csrf_token"]');
    const validCsrf=await csrf.inputValue();
    expect((await page.request.post('/inquiries',{data:{company:'QA synthetic client',contact_email:'qa@example.test',urgency:'critical',details:description,sources:['windows']}})).status()).toBe(403);
    expect((await page.request.post('/inquiries',{data:{csrf_token:validCsrf,company:'QA synthetic client',contact_email:'qa@example.test',urgency:'invalid',details:description,sources:['windows']}})).status()).toBe(422);
    expect((await page.request.post('/inquiries',{data:{csrf_token:validCsrf,company:'QA synthetic client',contact_email:'qa@example.test',urgency:'critical',details:'short',sources:['windows']}})).status()).toBe(422);

    // A rejected request preserves the user's draft and allows a retry.
    await csrf.evaluate((el:HTMLInputElement)=>el.value='invalid');
    await page.locator('#inquiryForm button[type=submit]').click();
    await expect(page.locator('#inquiryErrorAlert')).toBeVisible();
    await expect(page.locator('#inq_details')).toHaveValue(description);
    await expect(page.getByRole('checkbox',{name:'Windows Event Logs'})).toBeChecked();
    await expect(page.locator('#inquiryForm button[type=submit]')).toBeEnabled();
    await csrf.evaluate((el:HTMLInputElement,value)=>el.value=value,validCsrf);
    await page.locator('#inquiryForm button[type=submit]').click();
    await expect(page.locator('#inquirySuccessState')).toBeVisible();
    await expect(page.locator('#inquiryRefCode')).toContainText('#INQ-');
    await expect(page.locator('#inquiryForm')).toBeHidden();
    await expect(page.getByRole('link',{name:'Submit another request'})).toBeVisible();
    expect(errors).toEqual([]);
  });
  test('register, import, timeline, graph, detections, report and sign out using isolated fixture', async ({page}) => {
    const email='qa-'+randomUUID()+'@example.test', password='QA-'+randomUUID();
    await page.goto('/register');
    await page.locator('#reg_name').fill('QA synthetic user');
    await page.locator('#reg_email').fill(email);
    await page.locator('#reg_role').selectOption('Investigator');
    await page.locator('#reg_password').fill(password);
    await page.locator('#reg_password_confirm').fill(password);
    await page.locator('form[action="/register"] button[type=submit]').click();
    await page.waitForURL('**/investigations');
    await expect(page.getByRole('heading',{name:'No Investigations Yet'})).toBeVisible();
    await page.click('#startOnboardingBtn');
    await expect(page.locator('#onboardingPopover')).toBeVisible();
    await expect(page.locator('#onboardingProgress')).toContainText('Step 1 of 7');
    await page.click('#onboardingNextBtn');
    await expect(page.locator('#onboardingProgress')).toContainText('Step 2 of 7');
    await page.click('#onboardingSkipBtn');
    await expect(page.locator('#onboardingPopover')).toBeHidden();
    await page.getByRole('link',{name:'Create First Investigation'}).click();
    await page.fill('#title','Synthetic evidence review');
    await page.locator('form[action="/investigations"] button[type=submit]').click();
    await page.waitForURL('**/investigations/**/import*');
    const id=Number(new URL(page.url()).pathname.split('/')[2]);
    expect(id).toBeGreaterThan(0);
    await page.locator('#log_file').setInputFiles({name:'qa.csv',mimeType:'text/csv',buffer:Buffer.from(valid)});
    await page.waitForURL('**/timeline?imported=*');
    const report=await page.request.get('/investigations/'+id+'/report/draft/json');
    expect(report.status()).toBe(200);
    const data=await report.json();
    expect(data.summary_metrics.total_events_normalized).toBe(1);
    expect(data.evidence_files[0].sha256_hash).toBe(createHash('sha256').update(valid).digest('hex'));
    for (const route of ['graph','timeline','detections','report']) {
      const response=await page.goto('/investigations/'+id+'/'+route); expect(response?.status()).toBe(200);
    }
    const forbidden=await page.goto('/inquiries');
    expect(forbidden?.status()).toBe(403);
    await page.locator('form[action="/logout"] button').first().click();
    await page.waitForURL('**/login');
    await page.goto('/login');
    await page.locator('#email').fill(email);
    await page.locator('#password').fill('wrong-'+password);
    await page.locator('form[action="/login"] button[type=submit]').click();
    await expect(page.getByRole('alert')).toContainText('Invalid');
    await page.locator('#password').fill(password);
    await page.locator('form[action="/login"] button[type=submit]').click();
    await page.waitForURL('**/investigations**');
    await page.locator('form[action="/logout"] button').first().click();
    await page.waitForURL('**/login');
    await page.goto('/investigations');
    expect(page.url()).toContain('/login');
  });
  test('17-event mentor evidence retains digest, scoring source and pivot reset', async ({page}) => {
    const email='qa-'+randomUUID()+'@example.test', password='QA-'+randomUUID();
    await page.goto('/register');
    await page.locator('#reg_name').fill('QA synthetic user');
    await page.locator('#reg_email').fill(email);
    await page.locator('#reg_role').selectOption('Investigator');
    await page.locator('#reg_password').fill(password);
    await page.locator('#reg_password_confirm').fill(password);
    await page.locator('form[action="/register"] button[type=submit]').click();
    await page.waitForURL('**/investigations');
    await expect(page.getByRole('heading',{name:'No Investigations Yet'})).toBeVisible();
    await page.getByRole('link',{name:'Create First Investigation'}).click();
    await page.fill('#title','Synthetic evidence review');
    await page.locator('form[action="/investigations"] button[type=submit]').click();
    await page.waitForURL('**/investigations/**/import*');
    const id=Number(new URL(page.url()).pathname.split('/')[2]);
    expect(id).toBeGreaterThan(0);
    await page.locator('#log_file').setInputFiles('sample_data/scenario_1_brute_force.csv');
    await page.waitForURL('**/timeline?imported=*');
    const base='/investigations/'+id;
    const report=await (await page.request.get(base+'/report/draft/json')).json();
    expect(report.summary_metrics.total_events_normalized).toBe(17);
    expect(report.summary_metrics.unique_entities_identified).toBe(15);
    expect(report.evidence_files[0].sha256_hash).toBe('d16f7c6fbb515ccff1e24e1192cb6a7d4a9dc9347bc69ce17dabba3edfffc2a1');
    expect(['CONTEXTUAL_IF_V2','ISOLATION_FOREST','HEURISTIC_PYTHON','HEURISTIC_PHP']).toContain(report.scoring.engine);
    expect(report.provenance_trace.filter(f=>f.detection_source==='RULE_BASED')).toHaveLength(11);
    await page.goto(base+'/timeline?device=DEV-EXT-999');
    const rows=page.locator('#eventsTableBody [data-id]:visible');
    await expect(rows).toHaveCount(9);
    await page.locator('button[onclick="clearEntityIsolation()"]').click();
    await expect(rows).toHaveCount(17);
    await page.goto(base+'/detections');
    await page.evaluate(()=>document.documentElement.dataset.theme='dark');
    const ratio=await page.locator('a.btn-primary[href$="/report"]').first().evaluate(el=>{
      const style=getComputedStyle(el);
      function luminance(rgb:string) {
        const [r,g,b]=rgb.match(/\d+/g)!.map(v=>Number(v)/255)
          .map(c=>c<=0.04045?c/12.92:((c+0.055)/1.055)**2.4);
        return r*0.2126+g*0.7152+b*0.0722;
      }
      const fg=luminance(style.color), bg=luminance(style.backgroundColor);
      return (Math.max(fg,bg)+0.05)/(Math.min(fg,bg)+0.05);
    });
    expect.soft(ratio).toBeGreaterThanOrEqual(4.5);
    await page.goto(base+'/report');
    await page.evaluate(()=>document.documentElement.dataset.theme='dark');
    await page.emulateMedia({media:'print'});
    await expect(page.locator('.tl-report-sheet .text-secondary').first()).toHaveCSS('color','rgb(15, 23, 42)');
  });
  test('narrow mobile pages fit and theme toggles', async ({page}) => {
    await page.setViewportSize({width:390,height:844});
    for(const route of ['/','/inquire','/logs','/login','/register']) {
      await page.goto(route);
      expect(await page.evaluate(()=>document.documentElement.scrollWidth <= window.innerWidth),route).toBe(true);
    }
    await page.goto('/');
    await page.getByRole('button',{name:'Toggle navigation'}).click();
    const pre=await page.locator('html').getAttribute('data-theme');
    await page.getByRole('button',{name:'Toggle light or dark theme'}).click();
    await expect(page.locator('html')).not.toHaveAttribute('data-theme',pre!);
  });
});
