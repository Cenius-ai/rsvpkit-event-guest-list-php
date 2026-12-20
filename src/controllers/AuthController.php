<?php

declare(strict_types=1);

/**
 * Authenticated organiser endpoints: login, logout, session probe.
 */
final class AuthController
{
    public function __construct(private Auth $auth)
    {
    }

    /** GET /login */
    public function showLogin(): void
    {
        if ($this->auth->check()) {
            redirect('/dashboard');
        }

        render_page('login', [
            'title' => 'Organizer sign in',
            'email' => '',
            'error' => null,
            'fieldErrors' => [],
        ], 'auth-layout');
    }

    /**
     * POST /api/login (JSON or form; the form path redirects for no-JS clients).
     */
    public function login(): void
    {
        $json = wants_json();
        $input = request_body();

        if (!csrf_valid(csrf_from_request())) {
            $this->rejectCsrf($json);
        }

        [$email, $password, $errors] = Validation::credentials($input);
        if ($errors !== []) {
            $this->fail($json, $errors, $email, 422, 'Check the highlighted fields.');
        }

        if ($this->tooManyAttempts()) {
            $this->fail(
                $json,
                [],
                $email,
                429,
                'Too many sign-in attempts. Wait a minute and try again.'
            );
        }

        $user = $this->auth->verify($email, $password);
        if ($user === null) {
            $this->recordFailure();
            $this->fail(
                $json,
                [],
                $email,
                401,
                "That email or password doesn't match an organizer account."
            );
        }

        unset($_SESSION['login_failures']);
        $this->auth->signIn($user);

        $next = $this->safeNext($input['next'] ?? ($_GET['next'] ?? null));

        if ($json) {
            json_response([
                'ok'       => true,
                'data'     => ['user' => $user, 'redirect' => $next ?? '/dashboard'],
            ]);
        }

        redirect($next ?? '/dashboard');
    }

    /** POST /api/logout */
    public function logout(): void
    {
        if (!csrf_valid(csrf_from_request())) {
            $this->rejectCsrf(wants_json());
        }
        $this->auth->signOut();

        if (wants_json()) {
            json_response(['ok' => true, 'data' => ['redirect' => '/login']]);
        }
        redirect('/login');
    }

    /** GET /api/session */
    public function session(): void
    {
        $user = $this->auth->user();
        header('Cache-Control: no-store');
        json_response(['ok' => true, 'data' => ['user' => $user]]);
    }

    /**
     * @param array<string,string> $fieldErrors
     */
    private function fail(bool $json, array $fieldErrors, string $email, int $status, string $message): never
    {
        if ($json) {
            json_response([
                'ok'     => false,
                'error'  => $message,
                'fields' => (object) $fieldErrors,
            ], $status);
        }

        http_response_code($status);
        render_page('login', [
            'title'       => 'Organizer sign in',
            'email'       => $email,
            'error'       => $message,
            'fieldErrors' => $fieldErrors,
        ], 'auth-layout');
        exit;
    }

    private function rejectCsrf(bool $json): never
    {
        if ($json) {
            json_response(['ok' => false, 'error' => 'Your session expired. Reload the page and try again.'], 419);
        }
        http_response_code(419);
        render_page('login', [
            'title'       => 'Organizer sign in',
            'email'       => '',
            'error'       => 'Your session expired. Reload the page and try again.',
            'fieldErrors' => [],
        ], 'auth-layout');
        exit;
    }

    private function tooManyAttempts(): bool
    {
        $failures = $_SESSION['login_failures'] ?? [];
        if (!is_array($failures)) {
            return false;
        }
        $cutoff = time() - 600;
        $recent = array_filter($failures, static fn ($at): bool => is_int($at) && $at > $cutoff);

        return count($recent) >= 8;
    }

    private function recordFailure(): void
    {
        $failures = $_SESSION['login_failures'] ?? [];
        if (!is_array($failures)) {
            $failures = [];
        }
        $failures[] = time();
        $_SESSION['login_failures'] = array_slice($failures, -20);
    }

    /** Only allow same-origin relative paths as post-login destinations. */
    private function safeNext(mixed $next): ?string
    {
        if (!is_string($next) || $next === '') {
            return null;
        }
        if (!str_starts_with($next, '/') || str_starts_with($next, '//') || str_contains($next, '\\')) {
            return null;
        }
        if (str_starts_with($next, '/login') || str_starts_with($next, '/api/')) {
            return null;
        }

        return $next;
    }
}
