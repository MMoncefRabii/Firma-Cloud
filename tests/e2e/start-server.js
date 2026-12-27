const { spawn } = require('node:child_process');
const path = require('node:path');

const projectDirectory = path.resolve(__dirname, '..', '..');
const databasePath = path.resolve(projectDirectory, 'var', 'e2e.sqlite').replace(/\\/g, '/');
const server = spawn('php', [
  '-S',
  '127.0.0.1:8000',
  '-t',
  'public',
  path.join('tests', 'e2e', 'router.php'),
], {
  cwd: projectDirectory,
  env: {
    ...process.env,
    APP_ENV: 'test',
    APP_DEBUG: '0',
    APP_SECRET: process.env.APP_SECRET || 'e2e-test-secret',
    DATABASE_URL: `sqlite:///${databasePath}`,
    E2E_USER_EMAIL: process.env.E2E_USER_EMAIL || 'e2e@example.test',
    E2E_USER_PASSWORD: process.env.E2E_USER_PASSWORD || 'E2eTest!2026',
  },
  stdio: 'inherit',
});

server.on('exit', (code) => {
  process.exit(code ?? 0);
});

for (const signal of ['SIGINT', 'SIGTERM']) {
  process.on(signal, () => server.kill(signal));
}
