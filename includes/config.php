<?php
/*
 * Full Name: [Your Full Name]
 * Student Reg. Number: [Your Registration Number]
 * Class: [Your Class]
 * Track & Group: [Your Track & Group]
 * Course: DFP40443 - Full Stack Web Development
 * Assessment: Practical Work 1
 * Academic Session: Session II : 2026/2027
 */

date_default_timezone_set('Asia/Kuala_Lumpur');

define('APP_NAME', 'CourtBook');
define('APP_ROOT', dirname(__DIR__));
define('LOG_FILE', APP_ROOT . '/logs/app.log');

// Security & booking configuration constants
define('SESSION_TIMEOUT_SECONDS', 600);      // 10 minutes inactivity timeout
define('LOGIN_MAX_ATTEMPTS', 3);             // Lock after 3 consecutive failures
define('LOGIN_LOCKOUT_SECONDS', 300);        // 5 minutes lockout
define('PREFERRED_COURT_COOKIE', 'preferred_court');
define('PREFERRED_COURT_LIFETIME', 30 * 24 * 60 * 60); // 30 days

function isHttpsRequest(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
}

function initSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => isHttpsRequest(), // Automatically true on HTTPS, works on http://localhost
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function destroySessionCompletely(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => (bool) $params['secure'],
            'httponly' => (bool) $params['httponly'],
            'samesite' => ($params['samesite'] ?? '') !== '' ? $params['samesite'] : 'Lax',
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function logAppError(string $message, string $context = 'APP'): void
{
    $logDir = dirname(LOG_FILE);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    // Remove line breaks to prevent log forging
    $cleanMessage = str_replace(["\r", "\n"], ' ', $message);
    $cleanContext = str_replace(["\r", "\n"], ' ', $context);
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = sprintf("[%s] [%s] %s%s", $timestamp, $cleanContext, $cleanMessage, PHP_EOL);

    error_log($logEntry, 3, LOG_FILE);
}

initSecureSession();