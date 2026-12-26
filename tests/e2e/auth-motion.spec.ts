import { test, expect, type Page } from '@playwright/test';

async function expectMode(page: Page, mode: 'login' | 'register') {
  const login = mode === 'login';
  for (const [id, selected] of [['Login', login], ['Register', !login]] as const) {
    const tab = page.locator('#tab' + id);
    const panel = page.locator('#panel' + id);
    await expect(tab).toHaveAttribute('aria-selected', String(selected));
    await expect(tab).toHaveAttribute('tabindex', selected ? '0' : '-1');
    await expect(panel).toHaveAttribute('aria-hidden', String(!selected));
    await expect(panel).toHaveJSProperty('inert', !selected);
    if (selected) await expect(panel).toBeVisible();
    else await expect(panel).toBeHidden();
  }
}

test('switches desktop and narrow mobile forms with compact geometry and preserved drafts', async ({ page }) => {
  for (const viewport of [{ width: 1280, height: 800 }, { width: 390, height: 844 }, {width: 320, height: 640}]) {
    await page.setViewportSize(viewport);
    await page.goto('/login');
    await expectMode(page, 'login');
    await page.locator('#email').fill('qa@example.test');
    await page.locator('#password').fill('qa-test-draft');
    const initialHeight = await page.locator('#authPanels').evaluate(el => (el as HTMLElement).offsetHeight);
    // No hidden sign-up form may reserve blank space; toolbar stays above the card.
    const compact = await page.evaluate(() => {
      const box = (selector: string) => document.querySelector(selector)!.getBoundingClientRect();
      return { gap: box('#panelLogin').top - box('#authTabs').bottom,
        footerGap: box('.tl-auth-card > .border-top').top - box('#panelLogin').bottom,
        toolbarGap: box('.tl-auth-card').top - box('.tl-auth-toolbar').bottom,
        hiddenHeight: box('#panelRegister').height };
    });
    expect(compact.gap).toBeLessThan(32);
    expect(compact.footerGap).toBeLessThan(32);
    expect(compact.toolbarGap).toBeGreaterThanOrEqual(0);
    expect(compact.hiddenHeight).toBe(0);
    await page.locator('#tabRegister').click();
    await expectMode(page, 'register');
    const registerHeight = await page.locator('#authPanels').evaluate(el => (el as HTMLElement).offsetHeight);
    expect(registerHeight).toBeGreaterThan(initialHeight);
    await page.locator('#reg_name').fill('Draft name');
    await page.locator('#reg_password').fill('draft-password');
    await page.locator('#reg_password_confirm').fill('draft-password');
    await page.locator('#panelRegister button[aria-label="Show or hide password"]').click();
    await expect(page.locator('#reg_password')).toHaveAttribute('type', 'text');
    await expect(page.locator('#reg_password_confirm')).toHaveAttribute('type', 'text');
    await page.locator('#panelRegister button[aria-label="Show or hide password"]').click();
    await page.locator('#tabLogin').click();
    await expectMode(page, 'login');
    await expect(page.locator('#email')).toHaveValue('qa@example.test');
    await expect(page.locator('#password')).toHaveValue('qa-test-draft');
    await page.locator('#tabRegister').click();
    await expectMode(page, 'register');
    await expect(page.locator('#reg_name')).toHaveValue('Draft name');
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    await page.locator('form[action="/register"] button[type=submit]').scrollIntoViewIfNeeded();
    await expect(page.locator('form[action="/register"] button[type=submit]')).toBeInViewport();
  }
});

test('rapid reversals, keyboard tabs, resize, and light theme agree with the active form', async ({ page }) => {
  await page.goto('/login');
  await page.locator('#tabLogin').focus();
  await page.keyboard.press('ArrowRight');
  await expect(page.locator('#tabRegister')).toBeFocused();
  await expectMode(page, 'register');
  await page.keyboard.press('Home');
  await expect(page.locator('#tabLogin')).toBeFocused();
  await expectMode(page, 'login');
  await page.keyboard.press('End');
  await expect(page.locator('#tabRegister')).toBeFocused();
  await expectMode(page, 'register');
  await page.keyboard.press('Tab');
  await expect(page.locator('#reg_name')).toBeFocused();

  await page.evaluate(async () => {
    for (let i = 0; i < 9; i++) {
      document.getElementById(i % 2 ? 'tabRegister' : 'tabLogin')!.click();
      await new Promise(resolve => setTimeout(resolve, 28));
    }
  });
  await expectMode(page, 'login');
  await page.setViewportSize({ width: 360, height: 700 });
  await page.getByRole('button', {name:'Toggle light or dark theme'}).click();
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'light');
  await page.locator('#tabRegister').click();
  await expectMode(page, 'register');
  expect(await page.locator('#authPanels').evaluate(el => getComputedStyle(el).transitionProperty)).not.toContain('height');
  expect(await page.locator('#panelRegister').evaluate(el => getComputedStyle(el).filter)).toBe('none');
});

test('direct register route and reduced motion keep controls accessible', async ({page}) => {
  await page.emulateMedia({ reducedMotion: 'reduce' });
  await page.goto('/register');
  await expectMode(page, 'register');
  await expect(page.locator('#email')).not.toBeFocused();
  await page.locator('#tabLogin').click();
  await expectMode(page, 'login');
  const duration = await page.locator('#panelLogin').evaluate(el => getComputedStyle(el).animationDuration);
  expect(duration.split(',').every(d => parseFloat(d) < 0.01)).toBe(true);
});
