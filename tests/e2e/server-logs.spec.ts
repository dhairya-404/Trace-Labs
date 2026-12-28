import {test, expect} from '@playwright/test';
import {createHash, randomUUID} from 'node:crypto';
import {readFile} from 'node:fs/promises';

test('client signs back in, creates a case, imports server logs and exports the analysis', async ({page}) => {
  test.setTimeout(180000);
  const errors: string[] = [];
  page.on('pageerror', err => errors.push(err.message));
  const email = randomUUID()+'@example.test', password = 'Demo-'+randomUUID();
  await page.goto('/register');
  await page.fill('#reg_name','Synthetic Analyst');
  await page.fill('#reg_email',email);
  await page.selectOption('#reg_role','Investigator');
  await page.fill('#reg_password',password);
  await page.fill('#reg_password_confirm',password);
  await page.click('form[action="/register"] button[type=submit]');
  await page.waitForURL('**/investigations');
  await expect(page.getByRole('heading',{name:'No Investigations Yet'})).toBeVisible();
  await page.locator('form[action="/logout"] button').first().click();
  await page.waitForURL('**/login');
  await page.fill('#email',email);
  await page.fill('#password',password);
  await page.click('form[action="/login"] button[type=submit]');
  await page.waitForURL('**/investigations');
  await expect(page.getByRole('heading',{name:'No Investigations Yet'})).toBeVisible();
  await page.getByRole('link',{name:'Create First Investigation'}).click();
  await page.fill('input[name=title]','Server fixture review');
  await page.fill('textarea[name=description]','Isolated synthetic evidence');
  await page.fill('input[name=lead_analyst]','Test Examiner');
  await page.click('form[action="/investigations"] button[type=submit]');
  await page.waitForURL('**/investigations/**/import*');
  const base = new URL(page.url()).pathname.split('/import')[0];
  const examples: Record<string, string> = {
    'palo.csv':'2026-01-02T12:00:00Z,192.0.2.1,198.51.100.22,443,ssl,100000000,25,end',
    'members.tsv':'timestamp\taccount\taction\n2026-02-01T03:01:00Z\tqa\tread',
    'iis.w3c':'#Fields: date time c-ip cs-method cs-uri-stem sc-status\n2026-02-01 03:02:00 192.0.2.2 GET /index 403',
    'secure':'<34>1 2026-02-01T03:03:00Z host sshd 432 - - Accepted publickey for qa from 192.0.2.4 port 1234 ssh2',
    'auth.log.1':'2026-02-01T03:04:00Z host sshd[5]: Failed password for qa from 192.0.2.5 port 1234 ssh2',
    'vpn.txt':'date=2026-02-01 time=03:05:00 tz="+0530" devname=gw srcip=192.0.2.6 action=deny',
    'error.log':'2026/02/01 03:06:00 [error] 523#12: *1 upstream timed out, client: 192.0.2.7, server: example.test',
    'access_log':'192.0.2.1 - - [10/Oct/2026:13:55:36 -0700] "GET /login HTTP/1.1" 200 2326',
    'container.jsonl':'{"time":"2026-02-01T03:06:01.123456789Z","log":"Started","stream":"stdout"}',
    'pod.log':'2026-02-01T03:06:02.123Z stderr F waiting for worker',
    'service.ndjson':'{"timestamp":"2026-02-01T03:09:00Z","action":"service_restart"}',
    'host.syslog':'2026-01-02T01:00:00Z server sshd[12]: Failed password for bob from 2001:db8::1 port 22 ssh2',
    'audit.json':'{"Records":[{"eventName":"ListBuckets","eventTime":"2026-02-01T03:07:00Z","sourceIPAddress":"192.0.2.10"}]}',
    'windows.xml':'\uFEFF<Event><System><EventID>4625</EventID><TimeCreated SystemTime="2026-02-01T03:08:00Z"/></System></Event>',
  };
  const files = Object.entries(examples).map(([name,body])=>({
    name, mimeType:'application/octet-stream', buffer:Buffer.from(body,name.endsWith('.xml')?'utf16le':'utf8')
  }));
  await page.locator('#log_file').setInputFiles(files);
  await page.waitForURL('**/timeline?imported=*');
  expect(new URL(page.url()).searchParams.get('rejected')).toBe('0');
  await expect(page.locator('#eventsTableBody [data-id]')).toHaveCount(files.length);
  await page.goto(base+'/graph');
  for(const ext of ['Csv','Json']) {
    const ready=page.waitForEvent('download');
    await page.click('#spExport'+ext+'Btn');
    const bytes=await readFile(await (await ready).path(),'utf8');
    if(ext==='Json') expect(JSON.parse(bytes).entities.length).toBeGreaterThan(0);
    else expect(bytes).toContain('entity,type,status');
  }
  await page.goto(base+'/detections');
  await page.click('form[action$="/detections/rerun"] button');
  await page.waitForURL('**/detections?analyzed=1');
  await page.goto(base+'/report');
  const ready=page.waitForEvent('download');
  await page.locator('a[href$="/report/draft/json"]').first().click();
  const report=JSON.parse(await readFile(await (await ready).path(),'utf8'));
  expect(report.full_event_timeline).toHaveLength(files.length);
  expect(report.evidence_files).toHaveLength(files.length);
  for(const f of files) {
    expect(report.evidence_files).toContainEqual(expect.objectContaining({
      filename:f.name, sha256_hash:createHash('sha256').update(f.buffer).digest('hex')
    }));
  }
  expect((await page.pdf({format:'A4'})).subarray(0,4).toString()).toBe('%PDF');
  expect(errors).toEqual([]);
});

test('uploaded SSH group drills into individual records across viewport sizes', async ({page}) => {
  test.setTimeout(180000);
  const errors: string[] = [];
  page.on('pageerror', err => errors.push(err.message));
  const email = randomUUID()+'@example.test', password = 'Demo-'+randomUUID();
  await page.goto('/register');
  await page.fill('#reg_name','Synthetic Analyst');
  await page.fill('#reg_email',email);
  await page.selectOption('#reg_role','Investigator');
  await page.fill('#reg_password',password);
  await page.fill('#reg_password_confirm',password);
  await page.click('form[action="/register"] button[type=submit]');
  await page.waitForURL('**/investigations');
  await expect(page.getByRole('heading',{name:'No Investigations Yet'})).toBeVisible();
  await page.getByRole('link',{name:'Create First Investigation'}).click();
  await page.fill('#title','SSH fixture review');
  await page.locator('form[action="/investigations"] button[type=submit]').click();
  await page.waitForURL('**/investigations/**/import*');

  const burst = `2026-12-18T02:10:00Z demo-ssh sshd[42]: Failed password for demoops from 198.51.100.12 port 55000 ssh2
2026-12-18T02:10:10Z demo-ssh sshd[42]: Failed password for demoops from 198.51.100.12 port 55000 ssh2
2026-12-18T02:10:20Z demo-ssh sshd[42]: Failed password for demoops from 198.51.100.12 port 55000 ssh2
2026-12-18T02:10:30Z demo-ssh sshd[42]: Accepted publickey for demoops from 198.51.100.12 port 55000 ssh2`;
  const longFilename = 'ssh-' + 'unbroken'.repeat(28) + '.log';
  const digest = createHash('sha256').update(burst).digest('hex');
  await page.locator('#log_file').setInputFiles([
    {name:longFilename, mimeType:'text/plain', buffer:Buffer.from(burst)},
    {name:'service.csv', mimeType:'text/csv', buffer:Buffer.from('timestamp,account,action\n2026-12-18T11:00:00Z,qa,service_restart')}
  ]);
  await page.waitForURL('**/timeline?imported=*');
  const chart = page.locator('#chart');
  for (const width of [1280,390]) {
    await page.setViewportSize({width,height:850});
    await expect(chart.locator('.lane')).toHaveCount(2);
    await chart.getByRole('button',{name:/4 events/}).click();
    await expect(chart.locator('.lane')).toHaveCount(1);
    await expect(chart.locator('.failed')).toHaveCount(3);
    await expect(chart.locator('.success')).toHaveText(/Success/);
    await expect(page.locator('#context')).toContainText('3 failed');
    await chart.locator('.success').focus();
    await page.keyboard.press('Enter');
    const fileCard=page.locator('[data-provenance-field="filename"]');
    const hashCard=page.locator('[data-provenance-field="sha256"]');
    await expect(fileCard.locator('strong')).toHaveText(longFilename);
    await expect(hashCard.locator('code')).toHaveText(digest);
    await expect(page.locator('#eventModal.show')).toBeFocused();
    // The timeline groups differently on the narrowest view. Resize while the
    // same inspector is open to verify the provenance cards at 320px too.
    for (const checkWidth of width===390?[390,320]:[width]) {
      await page.setViewportSize({width:checkWidth,height:850});
      // Check actual text line rectangles: a block box alone can conceal overflowing text.
      for (const [card, selector] of [[fileCard,'strong'],[hashCard,'code']] as const) {
        await expect.poll(()=>card.evaluate((el,sel)=>{
          const value=el.querySelector(sel)!;
          const range=document.createRange();
          range.selectNodeContents(value);
          const bounds=el.getBoundingClientRect();
          const lines=Array.from(range.getClientRects());
          return lines.length>=(sel==='strong'?2:1) && lines.every(rect=>rect.left>=bounds.left-1 && rect.right<=bounds.right+1 && rect.top>=bounds.top-1 && rect.bottom<=bounds.bottom+1) &&
            el.scrollWidth<=el.clientWidth+1;
        },selector), {message:`Full ${selector} value wraps inside its card at ${checkWidth}px`}).toBe(true);
      }
      const fileBounds=(await fileCard.boundingBox())!;
      const hashBounds=(await hashCard.boundingBox())!;
      if(checkWidth>=768){
        expect(fileBounds.x+fileBounds.width).toBeLessThanOrEqual(hashBounds.x+1);
        expect(Math.abs(fileBounds.height-hashBounds.height)).toBeLessThanOrEqual(1);
      } else {
        expect(fileBounds.y+fileBounds.height).toBeLessThanOrEqual(hashBounds.y+1);
      }
      await page.locator('#eventModal').screenshot({path:test.info().outputPath(`event-provenance-${checkWidth}.png`)});
    }
    await page.setViewportSize({width,height:850});
    await expect(page.locator('#eventModalBody')).toContainText('line #4');
    await expect(page.locator('#eventModal.show')).toBeFocused();
    await page.keyboard.press('Escape');
    await expect(page.locator('#eventModal')).toBeHidden();
    await page.locator('[onclick="timelineFit()"]').click();
  }
  await page.locator('#modeUnifiedBtn').click();
  await expect(chart.locator('.lane')).toHaveCount(1);
  await page.fill('#liveSearchInput','absent-user');
  await expect(chart).toContainText('No events');
  await page.fill('#liveSearchInput','demoops');
  await expect(page.locator('#sequence button')).toHaveCount(4);
  expect(errors).toEqual([]);
});
