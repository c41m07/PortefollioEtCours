import { HtmlValidate } from 'html-validate';
import { readFileSync } from 'node:fs';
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
    const inboxUrl = new URL('/api/v2/messages', process.env.PORTFOLIO_MAILHOG_URL);
    const inboxHost = inboxUrl.host;
    // Chromium resolves *.localhost itself; Node needs a loopback address.
    if (inboxUrl.hostname.endsWith('.localhost')) inboxUrl.hostname = '127.0.0.1';
    const marker = `Portfolio browser delivery ${Date.now()}`;
    await page.goto('/');
    await page.getByLabel('Votre nom', { exact: true }).fill('Browser delivery test');
    await page.getByLabel('Votre adresse e-mail').fill('browser@example.test');
    await page.getByLabel('Votre message').fill(marker);
    await page.getByLabel('J’accepte que ces informations').check();
    await page.getByRole('button', { name: 'Envoyer mon message' }).click();
    await expect(page.locator('.alert-success')).toContainText('Votre message a été envoyé');
    await expect.poll(async () => {
        const list = await (await request.get(inboxUrl.href, { headers: { Host: inboxHost } })).json();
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

test('real project screenshots, technology logos and alternating headings', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.goto('/');
    for (const [name, url] of [['Vite & Gourmand', 'http://localhost/'], ['Mémo Game', 'http://memory-game.localhost/'], ['CV perso', 'http://cv.localhost/'], ['Diablo Frame Lab', 'http://diablof.localhost/']]) {
        const card = page.locator('.project-card').filter({ has: page.getByRole('link', { name, exact: true }) });
        await expect(card.getByRole('link', { name, exact: true })).toHaveAttribute('href', url);
        const image = card.locator('img');
        await image.scrollIntoViewIfNeeded();
        await expect.poll(() => image.evaluate(element => element.complete && element.naturalWidth > 0)).toBe(true);
    }
    const cards = await page.locator('.project-card').evaluateAll(elements => elements.map(element => element.getBoundingClientRect().top));
    expect(cards).toHaveLength(4);
    expect(Math.max(...cards) - Math.min(...cards)).toBeLessThan(2);
    await expect(page.getByRole('link', { name: 'Connexion', exact: true })).toHaveAttribute('href', '/connexion');
    await page.locator('#skills').scrollIntoViewIfNeeded();
    await expect(page.locator('.technology-tile img')).toHaveCount(14);
    expect(await page.locator('.technology-tile img').evaluateAll(images => images.every(image => image.naturalWidth > 0))).toBe(true);
    const about = await page.locator('#about h2').boundingBox();
    const skills = await page.locator('#skills h2').boundingBox();
    const projects = await page.locator('#projects h2').boundingBox();
    const journey = await page.locator('#journey h2').boundingBox();
    expect(skills.x).toBeGreaterThan(about.x + 150);
    expect(journey.x).toBeGreaterThan(projects.x + 150);
    const tools = page.locator('.skill-card').filter({ has: page.getByRole('heading', { name: 'Outils de développement', exact: true }) });
    if (!(await tools.locator('.technology-tile').filter({ hasText: 'Docker' }).isVisible())) await tools.getByRole('button', { name: 'Outil suivant — Outils de développement' }).click();
    const tile = tools.locator('.technology-tile').filter({ hasText: 'Docker' });
    const name = await tile.locator('span').boundingBox(); const icon = await tile.locator('img').boundingBox();
    expect(icon.y).toBeGreaterThan(name.y + name.height);
    await page.setViewportSize({ width: 390, height: 844 });
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    expect(Math.abs((await page.locator('#skills h2').boundingBox()).x - (await page.locator('#about h2').boundingBox()).x)).toBeLessThan(2);
});

test('editor types coloured code and respects reduced motion', async ({ page }) => {
    await page.goto('/');
    const editor = page.locator('.editor-window');
    await expect(editor).toHaveClass(/is-typing/);
    const initial = await editor.locator('.editor-character.is-written').count();
    await expect.poll(() => editor.locator('.editor-character.is-written').count()).toBeGreaterThan(initial);
    await expect(editor).not.toHaveClass(/is-typing/, { timeout: 10000 });
    await expect(editor.locator('code .purple').first()).toBeVisible();
    const completed = await editor.locator('code').innerText();
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await expect(editor.locator('.editor-character')).toHaveCount(0);
    await expect(editor.locator('code')).toHaveText(completed);
    await page.reload();
    await expect(editor).not.toHaveClass(/is-typing/);
    await expect(editor.locator('code')).toContainText('final class');
});

test('public Twig pages generate valid HTML5', async ({ page }) => {
    const validator = new HtmlValidate(JSON.parse(readFileSync(new URL('../../.htmlvalidate.json', import.meta.url), 'utf8')));
    await page.goto('/');
    const projectPaths = await page.locator('.project-detail-link').evaluateAll(links => links.map(link => new URL(link.href).pathname));
    for (const route of ['/', '/connexion', '/mentions-legales', ...new Set(projectPaths)]) {
        const response = await page.goto(route);
        expect(response.ok()).toBe(true);
        const report = await validator.validateString(await response.text(), 'portfolio-rendered.html');
        const errors = report.results.flatMap(result => result.messages.map(message => `${route}:${message.line} ${message.ruleId}: ${message.message}`));
        expect(errors).toEqual([]);
    }
});

test('mobile menu remains usable without IntersectionObserver', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.addInitScript(() => { delete window.IntersectionObserver; });
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.goto('/');
    await page.getByRole('button', { name: /Menu/ }).click();
    await expect(page.getByRole('link', { name: 'À propos', exact: true })).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(page.getByRole('button', { name: /Menu/ })).toHaveAttribute('aria-expanded', 'false');
    expect(errors).toEqual([]);
});

test('toolbox carousels slide horizontally, keep equal heights and pause on hover', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 1000 });
    await page.goto('/');
    await page.locator('#skills').scrollIntoViewIfNeeded();
    const cards = page.locator('.skill-card');
    await expect(cards).toHaveCount(4);
    for (const card of await cards.all()) await expect(card.locator('.technology-tile:visible')).toHaveCount(1);
    const heights = await cards.evaluateAll(elements => elements.map(element => element.getBoundingClientRect().height));
    expect(Math.max(...heights) - Math.min(...heights)).toBeLessThan(2);
    const backend = cards.first();
    const currentTool = backend.locator('.technology-tile:visible:not([aria-hidden="true"]) > span');
    const initial = await currentTool.innerText();
    await expect(currentTool).not.toHaveText(initial, { timeout: 6500 });
    await expect(backend.locator('.technology-tile:visible')).toHaveCount(1);
    await backend.hover();
    const paused = await currentTool.innerText();
    await page.waitForTimeout(4500);
    await expect(currentTool).toHaveText(paused);
    await backend.getByRole('button', { name: 'Outil suivant — Back-end' }).click();
    await expect.poll(() => backend.locator('.technology-tile').evaluateAll(slides => slides.some(slide => slide.getAnimations().length > 0))).toBe(true);
    await expect(backend.locator('.technology-tile:visible')).toHaveCount(1);
    await expect(currentTool).not.toHaveText(paused);
    await backend.getByRole('button', { name: 'Outil suivant — Back-end' }).click();
    await backend.getByRole('button', { name: 'Outil précédent — Back-end' }).click();
    await expect(backend.locator('.technology-tile:visible')).toHaveCount(1);
    expect(await cards.evaluateAll(elements => elements.every(element => Math.abs(element.getBoundingClientRect().height - elements[0].getBoundingClientRect().height) < 2))).toBe(true);
});

test('toolbox carousels respect reduced motion and work without JavaScript', async ({ browser, page }) => {
    await page.emulateMedia({ reducedMotion: 'reduce' });
    await page.goto('/');
    await page.locator('#skills').scrollIntoViewIfNeeded();
    const card = page.locator('.skill-card').first();
    const tool = card.locator('.technology-tile:visible > span');
    await expect(tool).toHaveText('PHP');
    await page.waitForTimeout(4200);
    await expect(tool).toHaveText('PHP');
    await card.getByRole('button', { name: 'Outil suivant — Back-end' }).click();
    await expect(tool).toHaveText('Symfony');
    await expect(card.locator('.skill-carousel-counter')).toHaveCount(0);
    const context = await browser.newContext({ javaScriptEnabled: false });
    const plain = await context.newPage();
    await plain.goto(page.url());
    await expect(plain.locator('.technology-tile:visible')).toHaveCount(14);
    await expect(plain.locator('.skill-carousel-controls:visible')).toHaveCount(0);
    await context.close();
});
