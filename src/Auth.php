<?php

declare(strict_types=1);

/**
 * Organiser authentication: bcrypt hashes via password_hash / password_verify,
 * session-backed identity, session id rotation on sign-in.
 */
final class Auth
{
    private ?array $cachedUser = null;

    public function __construct(private PDO $pdo)
    {
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    /**
     * Look up an organiser by email OR username and verify the password.
     * Returns the user row without the hash, or null — never reveals which half
     * of the credential was wrong.
     */
    public function verify(string $identifier, string $password): ?array
    {
        $identifier = trim($identifier);
        if ($identifier === '' || $password === '') {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT id, name, username, email, password_hash, created_at
               FROM users
              WHERE email = :identifier OR username = :identifier
              LIMIT 1'
        );
        $statement->execute(['identifier' => strtolower($identifier)]);
        $user = $statement->fetch();

        if ($user === false) {
            // Still run a hash comparison so a missing account and a wrong
            // password take comparable time.
            password_verify($password, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
            return null;
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            return null;
        }

        unset($user['password_hash']);

        return $user;
    }

    public function signIn(array $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user_id'] = (int) $user['id'];
        $this->cachedUser = $user;
    }

    public function signOut(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'],
                'domain'   => $params['domain'],
                'secure'   => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
            session_destroy();
        }
        $this->cachedUser = null;
    }

    public function user(): ?array
    {
        if ($this->cachedUser !== null) {
            return $this->cachedUser;
        }
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT id, name, username, email, created_at FROM users WHERE id = :id'
        );
        $statement->execute(['id' => (int) $id]);
        $user = $statement->fetch();

        if ($user === false) {
            unset($_SESSION['user_id']);
            return null;
        }

        return $this->cachedUser = $user;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function id(): ?int
    {
        $user = $this->user();

        return $user === null ? null : (int) $user['id'];
    }
}
