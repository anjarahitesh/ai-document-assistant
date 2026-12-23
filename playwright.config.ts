import { defineConfig, devices } from '@playwright/test';

/** PHP's own server answers one request at a time, so desktop and mobile each get one and run side by side. */
const DESKTOP_URL = 'http://127.0.0.1:8031';
const MOBILE_URL = 'http://127.0.0.1:8032';
const FAKE_AI_PORT = '8038';

/** The browser tests have their own database, servers, queue worker and a stand-in for the AI provider. */
const env = {
    APP_ENV: 'e2e',
    APP_DEBUG: 'false',
    DB_DATABASE: 'assistant_e2e',
    OPENAI_API_KEY: 'stand-in',
    OPENAI_URL: `http://127.0.0.1:${FAKE_AI_PORT}`,
    ASSISTANT_QUALITY_REPORT: 'tests/e2e/fixtures/quality-report.json',
    ASSISTANT_UPLOADS_PER_HOUR: '1000',
    ASSISTANT_QUESTIONS_PER_MINUTE: '1000',
    ASSISTANT_QUESTIONS_PER_DAY: '1000',
};

const serve = (url: string) => `php artisan serve --no-reload --host=127.0.0.1 --port=${new URL(url).port}`;

export default defineConfig({
    testDir: 'tests/e2e',
    fullyParallel: true,
    workers: 4,
    reporter: 'list',
    // A document is prepared in the background, which takes a while on a busy computer.
    timeout: 60_000,
    expect: { timeout: 15_000 },
    // A trace of every test makes the run several times slower; add `--trace on` to study one test.
    use: { screenshot: 'only-on-failure' },
    projects: [
        { name: 'desktop', workers: 2, use: { ...devices['Desktop Chrome'], channel: 'chrome', baseURL: DESKTOP_URL } },
        { name: 'mobile', workers: 2, use: { ...devices['Pixel 7'], channel: 'chrome', baseURL: MOBILE_URL } },
    ],
    // Started one after the other: the tables exist before anything else runs.
    webServer: [
        { command: `php artisan migrate:fresh --force && ${serve(DESKTOP_URL)}`, url: `${DESKTOP_URL}/up`, env },
        { command: serve(MOBILE_URL), url: `${MOBILE_URL}/up`, env },
        { command: 'php artisan queue:work --sleep=0.2 --tries=1', env },
        {
            command: 'node scripts/fake-ai.mjs',
            port: Number(FAKE_AI_PORT),
            env: { FAKE_AI_PORT, FAKE_AI_DELAY: '5' },
        },
    ],
});
