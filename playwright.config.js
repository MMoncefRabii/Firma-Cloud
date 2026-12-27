const { defineConfig } = require('@playwright/test');
const path = require('node:path');

const databasePath = path.resolve(__dirname, 'var', 'e2e.sqlite').replace(/\\/g, '/');

process.env.APP_ENV = 'test';
process.env.APP_DEBUG = '0';
process.env.APP_SECRET = process.env.APP_SECRET || 'e2e-test-secret';
process.env.DATABASE_URL = `sqlite:///${databasePath}`;
process.env.E2E_USER_EMAIL = process.env.E2E_USER_EMAIL || 'e2e@example.test';
process.env.E2E_USER_PASSWORD = process.env.E2E_USER_PASSWORD || 'E2eTest!2026';

module.exports = defineConfig({
  testDir: './tests/e2e',
  fullyParallel: false,
  retries: 0,
  timeout: 60_000,
  reporter: 'list',
  use: {
    baseURL: 'http://127.0.0.1:8000',
    browserName: 'chromium',
    trace: 'retain-on-failure',
  },
  globalSetup: require.resolve('./tests/e2e/global-setup'),
  webServer: {
    command: 'node tests/e2e/start-server.js',
    url: 'http://127.0.0.1:8000/user/login',
    timeout: 120_000,
    reuseExistingServer: false,
    env: {
      APP_ENV: 'test',
      APP_DEBUG: '0',
      APP_SECRET: process.env.APP_SECRET,
      DATABASE_URL: process.env.DATABASE_URL,
      E2E_USER_EMAIL: process.env.E2E_USER_EMAIL,
      E2E_USER_PASSWORD: process.env.E2E_USER_PASSWORD,
    },
  },
});
