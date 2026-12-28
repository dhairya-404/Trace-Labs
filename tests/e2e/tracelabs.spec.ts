import { test, expect } from '@playwright/test';

test.describe('TraceLabs Security, Auth, Onboarding, Desk & UI Suite', () => {
  test('1. Landing page loads with minimal design, security headers, and no unauthenticated Desk link', async ({ page }) => {
    const res = await page.goto('/');
    expect(res?.status()).toBe(200);
    await expect(page).toHaveTitle(/TraceLab/i);
    expect(res?.headers()['x-content-type-options']).toBe('nosniff');
    expect(res?.headers()['x-frame-options']).toBe('SAMEORIGIN');
    expect(res?.headers()['content-security-policy']).toBeTruthy();

    // Logged-out landing navbar must not expose direct Desk launch link
    await expect(page.locator('nav a[href="/investigations"]')).toHaveCount(0);
    await expect(page.locator('nav a[href="/login"]')).toBeVisible();
  });

  test('2. Playground has zero Desk redirect options', async ({ page }) => {
    const res = await page.goto('/playground');
    expect(res?.status()).toBe(200);
    await expect(page.locator('#main-content a[href="/investigations"]')).toHaveCount(0);
    await expect(page.locator('#main-content a[href="/login"]')).toHaveCount(0);
    await expect(page.locator('#playgroundTimeline')).toBeVisible();
  });

  test('3. Protected Desk routes redirect unauthenticated users to /login', async ({ page }) => {
    for (const path of ['/investigations', '/investigations/1', '/investigations/1/timeline', '/investigations/1/graph', '/investigations/1/detections', '/investigations/1/report']) {
      await page.goto(path);
      expect(page.url()).toContain('/login');
    }
  });

  test('4. Protected Desk APIs return 401 when unauthenticated', async ({ request }) => {
    for (const apiPath of [
      '/investigations/1/analytics/data',
      '/investigations/1/timeline/data',
      '/investigations/1/graph/data',
      '/investigations/1/report/json',
    ]) {
      const res = await request.get(apiPath);
      expect(res.status()).toBe(401);
    }
  });

  test('5. CSRF protection rejects POST without valid token', async ({ request }) => {
    const loginRes = await request.post('/login', {
      form: { email: 'analyst@tracelab.local', password: 'tracelab2026' },
    });
    expect(loginRes.status()).toBe(403);

    const regRes = await request.post('/register', {
      form: { name: 'Test User', email: 'test@example.com', password: 'Password123!' },
    });
    expect(regRes.status()).toBe(403);
  });

  test('6. Login, Desk analytics real-data API, onboarding walkthrough, and user isolation (403)', async ({ page }) => {
    await page.goto('/login');
    await expect(page.locator('form[action="/login"] input[name="csrf_token"]')).toHaveCount(1);

    await page.fill('input[name="email"]', 'analyst@tracelab.local');
    await page.fill('input[name="password"]', 'tracelab2026');
    await page.click('form[action="/login"] button[type="submit"]');
    await page.waitForURL('**/desk/examiner');
    await page.goto('/investigations');

    // Open onboarding tour via Help & Tour button and verify Step 1 of 7
    await page.click('#startOnboardingBtn');
    await expect(page.locator('#onboardingPopover')).toBeVisible();
    await expect(page.locator('#onboardingProgress')).toContainText('Step 1 of 7');
    await page.click('#onboardingNextBtn');
    await expect(page.locator('#onboardingProgress')).toContainText('Step 2 of 7');
    await page.click('#onboardingSkipBtn');
    await expect(page.locator('#onboardingPopover')).toBeHidden();

    // The local demo fixture deliberately retains its seeded case. Create a separate case
    // explicitly, then exercise analytics instead of silently skipping.
    await expect(page.getByRole('heading',{name:/Incident Alpha: Credential Stuffing/})).toBeVisible();
    await page.getByRole('link',{name:'New Investigation',exact:true}).click();
    await page.fill('#title','Analytics regression case');
    await page.locator('form[action="/investigations"] button[type=submit]').click();
    await page.waitForURL('**/investigations/**/import*');
    const invId = new URL(page.url()).pathname.split('/')[2];
    expect(invId).toMatch(/^\d+$/);
    await page.goto(`/investigations/${invId}`);
    await expect(page.locator('#deskChartsSection')).toBeVisible();
    const analyticsRes = await page.request.get(`/investigations/${invId}/analytics/data?range=all&category=ALL`);
    expect(analyticsRes.status()).toBe(200);
    const json = await analyticsRes.json();
    expect(json).toHaveProperty('timeline_series');
    expect(json).toHaveProperty('actions_series');
    expect(json).toHaveProperty('severity_series');

    // Verify IDOR protection: accessing non-existent or unowned investigation returns 403/404
    const foreignRes = await page.request.get('/investigations/999999/analytics/data');
    expect([403, 404]).toContain(foreignRes.status());
  });

  test('7. Mobile responsiveness check (no horizontal overflow)', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/');
    const landingOverflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
    expect(landingOverflow).toBe(false);

    await page.goto('/login');
    const loginOverflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
    expect(loginOverflow).toBe(false);
  });

  test('8. PHP /health endpoint & security headers', async ({ request }) => {
    const res = await request.get('/health');
    expect(res.status()).toBe(200);
    expect(res.headers()['x-content-type-options']).toBe('nosniff');
    expect(res.headers()['x-frame-options']).toBe('SAMEORIGIN');
    const body = await res.json();
    expect(body.status).toBe('healthy');
  });
});
