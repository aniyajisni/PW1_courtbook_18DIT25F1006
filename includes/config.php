<?php
/*
 * Full Name: [Your Full Name]
 * Student Reg. Number: 18DIT25F1006
 * Class: DIT2B
 * Track & Group: [Your Track & Group]
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

date_default_timezone_set('Asia/Kuala_Lumpur');

define('APP_NAME', 'CourtBook');
define('LOG_FILE', __DIR__ . '/../logs/app.log');
define('SESSION_TIMEOUT', 600); // 10 minit (tukar sementara ke 10 untuk uji q1f-timeout.png)
define('MAX_LOGIN_ATTEMPTS', 3);
define('LOCKOUT_SECONDS', 300); // 5 minit
define('PREFERRED_COURT_COOKIE', 'preferred_court');
define('COOKIE_LIFETIME_SECONDS', 30 * 24 * 60 * 60); // 30 hari

function isHttpsRequest(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

function escapeOutput(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function logError(string $message): void
{
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[{$timestamp}] {$message}" . PHP_EOL;
    error_log($logEntry, 3, LOG_FILE);
}

function isUserLoggedIn(): bool
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']);
}

function destroyUserSession(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'] ?: '/',
            'domain' => $params['domain'] ?: '',
            'secure' => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => $params['samesite'] ?: 'Lax',
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function generateCsrfToken(): string
{
    if (empty($_SESSION['csrfToken'])) {
        $_SESSION['csrfToken'] = bin2hex(random_bytes(32));
    }

    return (string) $_SESSION['csrfToken'];
}

function verifyCsrfToken(?string $submittedToken): bool
{
    if (!isset($_SESSION['csrfToken']) || $submittedToken === null) {
        return false;
    }

    return hash_equals((string) $_SESSION['csrfToken'], $submittedToken);
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => isHttpsRequest(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}