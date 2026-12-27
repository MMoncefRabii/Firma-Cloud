const { test, expect } = require('@playwright/test');
const { execFileSync } = require('node:child_process');
const path = require('node:path');

const email = process.env.E2E_USER_EMAIL;
const password = process.env.E2E_USER_PASSWORD;
const projectDirectory = path.resolve(__dirname, '..', '..');

test('signing in reaches the home page and persists the online state', async ({ page }) => {
  await page.goto('/user/login');
  await page.locator('#email').fill(email);
  await page.locator('#password').fill(password);
  await page.getByRole('button', { name: 'Se connecter' }).click();

  await expect(page).toHaveURL(/\/homepage$/);
  await expect(page.locator('body')).not.toContainText('Se connecter');

  const databaseResult = execFileSync('php', [
    path.join(projectDirectory, 'bin', 'console'),
    'doctrine:query:sql',
    `SELECT is_online FROM user WHERE email = '${email.replace(/'/g, "''")}'`,
    '--env=test',
    '--no-interaction',
  ], {
    cwd: projectDirectory,
    env: process.env,
    encoding: 'utf8',
  });

  const onlineValues = databaseResult
    .split(/\r?\n/)
    .map((line) => line.trim())
    .filter((value) => /^(?:0|1|true|false)$/i.test(value));

  expect(onlineValues).toContain('1');
});

test('invalid credentials stay on the login page', async ({ page }) => {
  await page.goto('/user/login');
  await page.locator('#email').fill(email);
  await page.locator('#password').fill('incorrect-e2e-password');
  await page.getByRole('button', { name: 'Se connecter' }).click();

  await expect(page).toHaveURL(/\/user\/login$/);
  await expect(page.locator('.error-message')).toBeVisible();
});
