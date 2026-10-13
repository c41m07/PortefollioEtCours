import { test, expect } from '@playwright/test';
test('admin-managed external projects and keyboard filters', async ({ page }) => {
    test.skip(!process.env.PORTFOLIO_TEST_LOCAL_ADMIN_PASSWORD, 'Supply the local administrator password to create temporary browser fixtures.');
    const errors = []; page.on('pageerror', error => errors.push(error.message));
    await page.goto('/connexion');
    await page.getByLabel('Identifiant ou adresse e-mail').fill('admin');
    await page.getByLabel('Mot de passe', { exact: true }).fill(process.env.PORTFOLIO_TEST_LOCAL_ADMIN_PASSWORD);
    await page.getByRole('button', { name: 'Se connecter' }).click();
    const created = []; const categories = []; const stamp = Date.now();
    try {
        for (const [index, label] of ['Browser JavaScript', 'Browser Front-end'].entries()) {
            const name = `${label} ${stamp}`;
            await page.goto('/admin/category/new');
            await page.locator('[name="Category[name]"]').fill(name);
            await page.locator('[name="Category[slug]"]').fill(`browser-category-${stamp}-${index}`);
            await page.getByRole('button', { name: /^(Create|Créer)$/ }).click();
            await expect(page).toHaveURL(/\/admin\/category$/);
            categories.push({ id: await page.locator('tr[data-id]').filter({ hasText: name }).getAttribute('data-id'), name });
        }
        for (const [index, category] of categories.entries()) {
            const title = `Browser fixture ${stamp}-${index}`;
            const slug = `browser-fixture-${stamp}-${index}`;
            const url = `https://example.test/${slug}`;
            await page.goto('/admin/project/new');
            await page.locator('[name="Project[title]"]').fill(title);
            await page.locator('[name="Project[slug]"]').fill(slug);
            await page.locator('[name="Project[summary]"]').fill('Temporary browser fixture; removed after this test.');
            await page.locator('[name="Project[category]"]').selectOption({ label: category.name }, { force: true });
            await page.locator('[name="Project[demoUrl]"]').fill(url);
            await page.locator('[name="Project[isPublished]"]').check({ force: true });
            await page.getByRole('button', { name: /^(Create|Créer)$/ }).click();
            await expect(page).toHaveURL(/\/admin\/project$/);
            const row = page.locator('tr[data-id]').filter({ hasText: title });
            created.push({ id: await row.getAttribute('data-id'), title, url });
        }
        await page.goto('/');
        await expect(page.locator('h1')).toContainText('Moi, c’est Kévin');
        for (const fixture of created) await expect(page.getByRole('link', { name: fixture.title, exact: true })).toHaveAttribute('href', fixture.url);
        await page.getByRole('button', { name: categories[0].name, exact: true }).focus(); await page.keyboard.press('Enter');
        await expect(page.getByRole('link', { name: created[0].title, exact: true })).toBeVisible();
        await expect(page.getByRole('link', { name: created[1].title, exact: true })).not.toBeVisible();
        await page.getByRole('button', { name: 'Tous les projets' }).click();
        await expect(page.getByRole('link', { name: created[1].title, exact: true })).toBeVisible();
        await page.route(created[0].url, route => route.fulfill({ contentType: 'text/html', body: '<h1>External project destination</h1>' }));
        await page.getByRole('link', { name: created[0].title, exact: true }).click();
        await expect(page).toHaveURL(created[0].url);
        expect(errors).toEqual([]);
    } catch (error) {
        console.log('External project test failed:', error.message);
        console.log('Form errors:', await page.locator('.invalid-feedback, .form-error-message').allTextContents());
        throw error;
    } finally {
        await page.goto('/admin/project');
        for (const fixture of created) {
            const token = await page.locator('#action-confirmation-form input[name="token"]').inputValue();
            const status = await page.evaluate(async ({ id, token }) => (await fetch(`/admin/project/${id}/delete`, { method: 'POST', body: new URLSearchParams({ token }) })).status, { id: fixture.id, token });
            expect(status).toBe(200);
        }
        await page.goto('/admin/category');
        for (const category of categories) {
            const token = await page.locator('#action-confirmation-form input[name="token"]').inputValue();
            const status = await page.evaluate(async ({ id, token }) => (await fetch(`/admin/category/${id}/delete`, { method: 'POST', body: new URLSearchParams({ token }) })).status, { id: category.id, token });
            expect(status).toBe(200);
        }
    }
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
    await expect(plain.locator('.project-card')).toHaveCount(await page.locator('.project-card').count());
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
    for (const path of ['/', '/mentions-legales', '/connexion']) {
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
