<?php

declare(strict_types=1);

/** Auth gates used by every controller. */

/** @return array<string,mixed> authenticated organiser or a 401 JSON response */
function require_api_user(): array
{
    $user = App::$auth->user();
    if ($user === null) {
        json_response(['ok' => false, 'error' => 'Sign in to manage your guest list.'], 401);
    }

    return $user;
}

/** @return array<string,mixed> authenticated organiser or a redirect to /login */
function require_page_user(): array
{
    $user = App::$auth->user();
    if ($user === null) {
        $next = current_path();
        redirect('/login?next=' . rawurlencode($next), 302);
    }

    return $user;
}

/** CSRF gate for mutating endpoints. */
function require_csrf(): void
{
    if (csrf_valid(csrf_from_request())) {
        return;
    }
    if (wants_json()) {
        json_response(['ok' => false, 'error' => 'Your session expired. Reload the page and try again.'], 419);
    }
    http_response_code(419);
    flash('error', 'Your session expired. Reload the page and try again.');
    redirect(current_path(), 303);
}

/** 404 for both "missing" and "not yours" — never reveal the difference. */
function event_or_404(int $eventId, int $userId): array
{
    $event = App::$events->findForUser($eventId, $userId);
    if ($event === null) {
        if (wants_json()) {
            json_response(['ok' => false, 'error' => 'Event not found.'], 404);
        }
        render_not_found('That event does not exist, or it belongs to another organizer.');
    }

    return $event;
}
