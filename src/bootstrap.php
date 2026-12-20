<?php

declare(strict_types=1);

/**
 * Web bootstrap: environment defaults, error handling, security headers,
 * session, database schema + demo seed, and the service container.
 *
 * Everything has a safe local default so a fresh clone boots with no .env.
 */

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Validation.php';
require_once __DIR__ . '/App.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/EventRepository.php';
require_once __DIR__ . '/AttendeeRepository.php';
require_once __DIR__ . '/RsvpService.php';
require_once __DIR__ . '/Router.php';
require_once __DIR__ . '/guards.php';
require_once __DIR__ . '/presenters.php';
require_once __DIR__ . '/seed.php';

// Optional local .env (never required): KEY=VALUE lines, existing env wins.
$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

date_default_timezone_set(getenv('RSVPKIT_TZ') ?: 'UTC');

// Errors go to the log; clients get generic pages (see render_server_error).
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

$isHttps = ($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
header(
    "Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; "
    . "img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self'; "
    . "base-uri 'none'; frame-ancestors 'none'"
);

// --- Session (HttpOnly, SameSite=Lax, Secure only when served over HTTPS) ---
session_name('rsvpkit_session');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => $isHttps,
]);
session_start();

// --- Database: auto-create schema, seed only when never populated ----------
try {
    $pdo = Database::connect();
    Database::migrate($pdo);
    seed_if_empty($pdo);
} catch (Throwable $error) {
    error_log('[rsvpkit] boot failure: ' . $error->getMessage());
    http_response_code(500);
    echo render_view('server-error', [
        'title'   => 'Database unavailable',
        'message' => 'The local database could not be opened. Check that storage/ is writable.',
    ]);
    exit;
}

App::$db = $pdo;
App::$events = new EventRepository($pdo);
App::$attendees = new AttendeeRepository($pdo);
App::$rsvp = new RsvpService($pdo, App::$events, App::$attendees);
App::$auth = new Auth($pdo);

set_exception_handler(static function (Throwable $error): void {
    render_server_error($error, str_starts_with(current_path(), '/api/'));
});
