<?php

$projectDirectory = dirname(__DIR__, 2);
$databasePath = str_replace('\\', '/', $projectDirectory . '/var/e2e.sqlite');
$environment = [
    'APP_ENV' => 'test',
    'APP_DEBUG' => '0',
    'APP_SECRET' => getenv('APP_SECRET') ?: 'e2e-test-secret',
    'DATABASE_URL' => 'sqlite:///' . $databasePath,
    'E2E_USER_EMAIL' => getenv('E2E_USER_EMAIL') ?: 'e2e@example.test',
    'E2E_USER_PASSWORD' => getenv('E2E_USER_PASSWORD') ?: 'E2eTest!2026',
];

foreach ($environment as $name => $value) {
    $_SERVER[$name] = $_ENV[$name] = $value;
    putenv($name . '=' . $value);
}

$requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$staticFile = $projectDirectory . '/public' . $requestPath;
if ($requestPath !== '/' && is_file($staticFile)) {
    return false;
}

require $projectDirectory . '/public/index.php';
