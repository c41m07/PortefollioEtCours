import { test, expect } from '@playwright/test';
test('desktop projects, keyboard filter, case study and no JavaScript errors', async ({ page }) => {
    const errors = []; page.on('pageerror', error => errors.push(error.message));
    await page.goto('/');
    await expect(page.locator('h1')).toContainText('Moi, c’est Kévin');
    await page.getByRole('button', { name: 'JavaScript', exact: true }).focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('.project-card:visible')).toHaveCount(1);
    await expect(page.locator('[data-project-filter-target="status"]')).toContainText('1 projet affiché');
    await page.getByRole('button', { name: 'Tous les projets' }).click();
    await expect(page.locator('.project-card:visible')).toHaveCount(3);
    await page.getByRole('link', { name: 'Todo list', exact: true }).click();
    await expect(page.locator('h1')).toHaveText('Todo list');
    await expect(page.locator('#architecture')).toContainText('localStorage');
    expect(errors).toEqual([]);
});
test('mobile menu, Escape, responsive layout and contact labels', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    const menu = page.getByRole('button', { name: 'Menu' });
    await expect(menu).toHaveAttribute('aria-expanded', 'false');
    await menu.click(); await expect(menu).toHaveAttribute('aria-expanded', 'true');
    await page.keyboard.press('Escape'); await expect(menu).toHaveAttribute('aria-expanded', 'false');
    await expect(menu).toBeFocused();
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    await expect(page.getByLabel('Votre nom', { exact: true })).toBeVisible();
    await expect(page.getByLabel('Votre adresse e-mail')).toHaveAttribute('type', 'email');
    await page.screenshot({ path: '/tmp/portfolio-mobile.png', fullPage: true });
});
test('reduced motion and progressive enhancement without JavaScript', async ({ browser, page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' }); await page.goto('/');
    await expect(page.locator('body')).not.toHaveClass(/has-cursor-glow/);
    await expect(page.locator('[data-typewriter-target="text"]')).toHaveText('PHP & Symfony');
    expect(await page.locator('.reveal-pending').count()).toBe(0);
    const context = await browser.newContext({ javaScriptEnabled: false, viewport: { width: 390, height: 844 } });
    const plain = await context.newPage(); await plain.goto(page.url());
    await expect(plain.getByRole('link', { name: 'À propos', exact: true })).toBeVisible();
    await expect(plain.locator('.project-card')).toHaveCount(3);
    await context.close();
});
test('desktop visual capture and protected administration', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.goto('/'); await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.screenshot({ path: '/tmp/portfolio-desktop.png', fullPage: true });
    await page.goto('/admin/project/new'); await expect(page).toHaveURL(/\/connexion$/);
});
test('successful SMTP contact is delivered to the local inbox', async ({ page, request }) => {
    test.skip(!process.env.PORTFOLIO_MAILHOG_URL, 'Set PORTFOLIO_MAILHOG_URL to test local SMTP delivery.');
    const marker = `Portfolio browser delivery ${Date.now()}`;
    await page.goto('/');
    await page.getByLabel('Votre nom', { exact: true }).fill('Browser delivery test');
    await page.getByLabel('Votre adresse e-mail').fill('browser@example.test');
    await page.getByLabel('Votre message').fill(marker);
    await page.getByLabel('J’accepte que ces informations').check();
    await page.getByRole('button', { name: 'Envoyer mon message' }).click();
    await expect(page.locator('.alert-success')).toContainText('Votre message a été envoyé');
    await expect.poll(async () => {
        const list = await (await request.get(`${process.env.PORTFOLIO_MAILHOG_URL}/api/v2/messages`)).json();
        return list.items.some(message => {
            const body = message.Content.Body.replace(/=\r?\n/g, '').replace(/=([0-9a-f]{2})/gi, (_, hex) => String.fromCharCode(parseInt(hex, 16)));
            return body.includes(marker);
        });
    }).toBe(true);
});
test('main public pages pass automated WCAG checks', async ({ page }) => {
    const { default: AxeBuilder } = await import('@axe-core/playwright');
    for (const path of ['/', '/projets/todo-list', '/connexion']) {
        await page.goto(path); await page.emulateMedia({ reducedMotion: 'reduce' });
        const report = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
        expect(report.violations.map(item => ({ id: item.id, nodes: item.nodes.map(node => node.target) }))).toEqual([]);
    }
});

test('local administrator alias can log in and log out', async ({ page }) => {
    test.skip(!process.env.PORTFOLIO_TEST_LOCAL_ADMIN_PASSWORD, 'Supply the local test account password explicitly.');
    await page.goto('/connexion');
    await page.getByLabel('Identifiant ou adresse e-mail').fill('admin');
    await page.getByLabel('Mot de passe', { exact: true }).fill(process.env.PORTFOLIO_TEST_LOCAL_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Se connecter' }).click();
    await expect(page).toHaveURL(/\/admin/);
    await page.getByRole('button', { name: /admin@portfolio\.localhost/ }).first().click();
    await page.getByRole('button', { name: 'Se déconnecter' }).first().click();
    await page.goto('/admin'); await expect(page).toHaveURL(/\/connexion$/);
});
