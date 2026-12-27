const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');

module.exports = async function globalSetup() {
  const databasePath = path.resolve(__dirname, '..', '..', 'var', 'e2e.sqlite');
  fs.rmSync(databasePath, { force: true });

  const environment = {
    ...process.env,
    APP_ENV: 'test',
    APP_DEBUG: '0',
    DATABASE_URL: `sqlite:///${databasePath.replace(/\\/g, '/')}`,
  };
  const consolePath = path.resolve(__dirname, '..', '..', 'bin', 'console');

  const runConsole = (command, ...args) => {
    execFileSync('php', [consolePath, command, ...args, '--env=test', '--no-interaction'], {
      cwd: path.resolve(__dirname, '..', '..'),
      env: environment,
      stdio: 'inherit',
    });
  };

  runConsole('doctrine:schema:create');
  runConsole('doctrine:fixtures:load', '--group=e2e');
};
