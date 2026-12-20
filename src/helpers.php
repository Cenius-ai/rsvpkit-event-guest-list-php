<?php

declare(strict_types=1);

/**
 * Small helpers shared by controllers and views: escaping, CSRF, formatting,
 * HTTP responses and view rendering. Nothing here reaches into request input
 * without escaping it at the sink.
 */

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $token): bool
{
    $expected = $_SESSION['csrf_token'] ?? null;
    if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
        return false;
    }

    return hash_equals($expected, $token);
}

/** Reads the token from the X-CSRF-Token header or the _csrf form field. */
function csrf_from_request(): ?string
{
    $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (is_string($header) && $header !== '') {
        return $header;
    }
    $field = $_POST['_csrf'] ?? null;

    return is_string($field) ? $field : null;
}

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

/** @return list<array{type:string,message:string}> */
function take_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);

    return is_array($flashes) ? array_values($flashes) : [];
}


function redirect(string $location, int $status = 303): never
{
    header('Location: ' . $location, true, $status);
    exit;
}

/** @param array<string,mixed> $payload */
function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/** @return array<string,mixed> */
function request_body(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    return $_POST;
}

function wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $path = current_path();

    return str_starts_with($path, '/api/')
        || stripos($accept, 'application/json') !== false
        || strtolower($requestedWith) === 'fetch';
}

function current_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($uri, PHP_URL_PATH);

    return is_string($path) && $path !== '' ? $path : '/';
}

function current_method(): string
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method === 'POST') {
        $override = $_POST['_method'] ?? null;
        if (is_string($override) && in_array(strtoupper($override), ['PUT', 'PATCH', 'DELETE'], true)) {
            return strtoupper($override);
        }
    }

    return $method;
}

function absolute_url(string $path): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
    $https = ($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off';
    $scheme = $https ? 'https' : 'http';

    return $scheme . '://' . $host . $path;
}

function public_event_path(string $slug): string
{
    return '/e/' . rawurlencode($slug);
}

function public_event_url(string $slug): string
{
    return absolute_url(public_event_path($slug));
}

function format_event_date(?string $datetime): string
{
    if (!is_string($datetime) || $datetime === '') {
        return 'Date to be confirmed';
    }
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return 'Date to be confirmed';
    }

    return date('D j M Y', $timestamp) . ' · ' . date('H:i', $timestamp);
}

function format_event_day(?string $datetime): string
{
    $timestamp = is_string($datetime) ? strtotime($datetime) : false;
    if ($timestamp === false) {
        return 'TBC';
    }

    return date('D j M', $timestamp);
}

function format_event_time(?string $datetime): string
{
    $timestamp = is_string($datetime) ? strtotime($datetime) : false;

    return $timestamp === false ? '--:--' : date('H:i', $timestamp);
}

/** Unambiguous relative label: today / tomorrow / in 6 days / 21 days ago. */
function relative_day(?string $datetime): string
{
    $timestamp = is_string($datetime) ? strtotime($datetime) : false;
    if ($timestamp === false) {
        return 'unscheduled';
    }
    $today = new DateTimeImmutable('today');
    $day = new DateTimeImmutable(date('Y-m-d', $timestamp));
    $diff = (int) $today->diff($day)->format('%r%a');

    return match (true) {
        $diff === 0  => 'today',
        $diff === 1  => 'tomorrow',
        $diff === -1 => 'yesterday',
        $diff > 1    => 'in ' . $diff . ' days',
        default      => abs($diff) . ' days ago',
    };
}

function is_past_event(?string $datetime): bool
{
    $timestamp = is_string($datetime) ? strtotime($datetime) : false;

    return $timestamp !== false && $timestamp < time();
}

function datetime_local_value(?string $datetime): string
{
    $timestamp = is_string($datetime) ? strtotime($datetime) : false;

    return $timestamp === false ? '' : date('Y-m-d\TH:i', $timestamp);
}

/** @return array{remaining:int,is_full:bool,percent:int,yes:int,capacity:int} */
function capacity_state(array $event): array
{
    $capacity = max(1, (int) ($event['capacity'] ?? 1));
    $yes = (int) ($event['counts']['yes'] ?? 0);
    $percent = (int) round(min(100, ($yes / $capacity) * 100));

    return [
        'yes'       => $yes,
        'capacity'  => $capacity,
        'remaining' => max(0, $capacity - $yes),
        'is_full'   => $yes >= $capacity,
        'percent'   => $percent,
    ];
}

function status_label(string $status): string
{
    return match ($status) {
        'yes'      => 'Going',
        'maybe'    => 'Maybe',
        'no'       => "Can't go",
        'waitlist' => 'Waitlist',
        default    => ucfirst($status),
    };
}

function status_class(string $status): string
{
    return match ($status) {
        'yes'      => 'chip-yes',
        'maybe'    => 'chip-maybe',
        'no'       => 'chip-no',
        'waitlist' => 'chip-waitlist',
        default    => 'chip-neutral',
    };
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        if (mb_strlen($letters) === 2) {
            break;
        }
    }

    return $letters === '' ? '?' : $letters;
}

/**
 * Public RSVP outcome copy for the confirmation panel.
 *
 * @return array{heading:string,message:string,tone:string}
 */
function rsvp_outcome_copy(array $attendee, array $counts, ?int $position, array $event): array
{
    $capacity = capacity_state($event + ['counts' => $counts]);

    return match ($attendee['status']) {
        'yes' => [
            'heading' => "You're on the list",
            'message' => $capacity['remaining'] > 0
                ? $capacity['remaining'] . ' of ' . $capacity['capacity'] . ' spots still open. See you at ' . $event['venue'] . '.'
                : 'The room is now full — you hold one of the ' . $capacity['capacity'] . ' confirmed spots.',
            'tone'    => 'ok',
        ],
        'waitlist' => [
            'heading' => "You're on the waitlist",
            'message' => 'Position ' . ($position ?? 1) . ' of ' . $counts['waitlist'] . '. You are moved to confirmed automatically when a spot opens — no email needed, just check this link again.',
            'tone'    => 'wait',
        ],
        'maybe' => [
            'heading' => 'Marked as maybe',
            'message' => 'Your spot is not held. Update this page to yes once you know — capacity stays as it is until then.',
            'tone'    => 'neutral',
        ],
        default => [
            'heading' => "You're marked as not going",
            'message' => 'Thanks for letting us know. Open this link again any time to change your response.',
            'tone'    => 'neutral',
        ],
    };
}

/** Render a view file into a string with the given data in scope. */
function render_view(string $view, array $data = []): string
{
    $file = __DIR__ . '/views/' . $view . '.php';
    if (!is_file($file)) {
        throw new RuntimeException('Missing view: ' . $view);
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;

    return (string) ob_get_clean();
}

/**
 * Render a page inside a layout. The app layout gets the organiser's event
 * links automatically so the rail is identical on every screen.
 */
function render_page(string $view, array $data = [], string $layout = 'layout'): void
{
    $authUser = App::$auth->user();
    $data['authUser'] = $authUser;
    if ($layout === 'layout' && $authUser !== null && !isset($data['navEvents'])) {
        $data['navEvents'] = App::$events->navList((int) $authUser['id']);
    }
    $data['content'] = render_view($view, $data);
    echo render_view($layout, $data);
}

/** Friendly 404: inside the app shell when signed in, public shell otherwise. */
function render_not_found(string $message = 'We could not find that page.'): never
{
    http_response_code(404);
    $authUser = App::$auth->user();
    if ($authUser === null) {
        echo render_view('not-found', [
            'title'   => 'Page not found',
            'message' => $message,
        ]);

        exit;
    }

    echo render_view('layout', array_merge([
        'title'    => 'Page not found',
        'active'   => '',
        'authUser' => $authUser,
        'navEvents'=> App::$events->navList((int) $authUser['id']),
        'content'  => render_view('not-found-app', ['message' => $message]),
    ]));

    exit;
}

/** 500 page: generic copy to the client, stack trace to the log. */
function render_server_error(Throwable $error, bool $json): never
{
    error_log('[rsvpkit] ' . $error->getMessage() . ' @ ' . $error->getFile() . ':' . $error->getLine());
    if ($json) {
        json_response(['ok' => false, 'error' => 'Something went wrong on our side. Please retry.'], 500);
    }
    http_response_code(500);
    echo render_view('server-error', ['title' => 'Something broke']);
    exit;
}
