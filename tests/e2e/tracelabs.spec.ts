import { test, expect } from '@playwright/test';

test.describe('TraceLabs Inside-Out E2E Suite', () => {
  test('1. Landing page loads with TraceLabs branding', async ({ page }) => {
    const res = await page.goto('/');
    expect(res?.status()).toBe(200);
    await expect(page).toHaveTitle(/TraceLab/i);
  });

  test('2. Login page renders authentication form', async ({ page }) => {
    const res = await page.goto('/login');
    expect(res?.status()).toBe(200);
    await expect(page.locator('form[action="/login"]')).toBeVisible();
    await expect(page.locator('form[action="/login"] input[type="password"]')).toBeVisible();
  });

  test('3. Register page renders registration form', async ({ page }) => {
    const res = await page.goto('/register');
    expect(res?.status()).toBe(200);
    await expect(page.locator('form[action="/register"]')).toBeVisible();
  });

  test('4. Python ML Microservice health & scoring API', async ({ request }) => {
    const health = await request.get('http://127.0.0.1:8001/');
    expect(health.status()).toBe(200);
    const body = await health.json();
    expect(body.status).toBe('online');

    const scoreRes = await request.post('http://127.0.0.1:8001/api/score', {
      data: {
        investigation_id: 1,
        events: [
          {
            timestamp: '2026-01-01T03:00:00Z',
            account: 'alice',
            ip_address: '185.220.101.1',
            action: 'LOGIN_FAIL',
            status: 'FAILED',
          },
          {
            timestamp: '2026-01-01T09:00:00Z',
            account: 'bob',
            ip_address: '10.0.0.5',
            action: 'LOGIN_SUCCESS',
            status: 'SUCCESS',
          },
        ],
      },
    });
    expect(scoreRes.status()).toBe(200);
    const scoreJson = await scoreRes.json();
    expect(scoreJson.total_events_analyzed).toBe(2);
    expect(scoreJson.anomalies_detected).toBeGreaterThanOrEqual(1);
  });

  test('5. PHP /health endpoint & security headers', async ({ request }) => {
    const res = await request.get('/health');
    expect(res.status()).toBe(200);
    expect(res.headers()['x-content-type-options']).toBe('nosniff');
    expect(res.headers()['x-frame-options']).toBe('SAMEORIGIN');
    const body = await res.json();
    expect(body.status).toBe('healthy');
  });
});
