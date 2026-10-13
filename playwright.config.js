import { defineConfig } from '@playwright/test';
export default defineConfig({
    testDir: './tests/browser', fullyParallel: false,
    use: { baseURL: 'http://127.0.0.1:8000', launchOptions: { executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE }, screenshot: 'only-on-failure' },
    reporter: 'list',
});
