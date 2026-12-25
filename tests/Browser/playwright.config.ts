import { defineConfig } from '@playwright/test';

/** The five journeys, against the running Docker stack with a freshly seeded database. */
export default defineConfig({
    testDir: '.',
    testMatch: '*.spec.ts',
    fullyParallel: false,
    workers: 1,
    retries: 0,
    timeout: 60_000,
    reporter: [['list']],
    use: {
        baseURL: process.env.BASE_URL ?? 'http://localhost:8000',
        trace: 'retain-on-failure',
    },
});
