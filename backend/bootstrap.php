<?php

declare(strict_types=1);

const APP_ROOT = __DIR__ . '/..';

$configPath = __DIR__ . '/config.php';

if (!file_exists($configPath)) {
    throw new RuntimeException('Файл конфигурации backend/config.php не найден.');
}

$appConfig = require $configPath;

if (!is_array($appConfig)) {
    throw new RuntimeException('Файл конфигурации backend/config.php должен возвращать массив.');
}

function app_config(): array
{
    global $appConfig;

    return $appConfig;
}

function app_pdo(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = app_config()['db'];
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $config['host'],
        $config['port'],
        $config['name'],
        $config['charset']
    );

    $pdo = new PDO(
        $dsn,
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}

function json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function ensure_session_started(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function current_admin(): ?string
{
    ensure_session_started();

    return isset($_SESSION['admin_user']) ? (string) $_SESSION['admin_user'] : null;
}

function require_admin(): string
{
    $username = current_admin();

    if ($username === null) {
        header('Location: login.php');
        exit;
    }

    return $username;
}

function create_csrf_token(): string
{
    ensure_session_started();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    ensure_session_started();

    if (!isset($_SESSION['csrf_token']) || !is_string($token)) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

function normalize_phone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';

    if (str_starts_with($digits, '8')) {
        $digits = '7' . substr($digits, 1);
    }

    if (!str_starts_with($digits, '7')) {
        $digits = '7' . ltrim($digits, '7');
    }

    $local = substr($digits, 1, 10);

    if ($local === false) {
        $local = '';
    }

    $local = str_pad(substr($local, 0, 10), 10, '', STR_PAD_RIGHT);

    if (strlen($local) < 10) {
        return '';
    }

    return sprintf(
        '+7 %s %s-%s-%s',
        substr($local, 0, 3),
        substr($local, 3, 3),
        substr($local, 6, 2),
        substr($local, 8, 2)
    );
}
