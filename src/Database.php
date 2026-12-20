<?php

declare(strict_types=1);

/**
 * SQLite connection + schema bootstrap.
 *
 * The database path is file-relative (storage/app.sqlite) and honours
 * RSVPKIT_DB_PATH so the test suite can run against a throwaway file.
 */
final class Database
{
    public static function defaultPath(): string
    {
        $fromEnv = getenv('RSVPKIT_DB_PATH');
        if (is_string($fromEnv) && $fromEnv !== '') {
            // Relative paths resolve against the project root, not the cwd.
            if (preg_match('#^(/|[A-Za-z]:[\\\\/])#', $fromEnv) === 1) {
                return $fromEnv;
            }

            $relative = str_starts_with($fromEnv, './') ? substr($fromEnv, 2) : $fromEnv;

            return dirname(__DIR__) . '/' . $relative;
        }

        return dirname(__DIR__) . '/storage/app.sqlite';
    }

    public static function connect(?string $path = null): PDO
    {
        $path = $path ?? self::defaultPath();
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create database directory: ' . $directory);
        }

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->query('PRAGMA foreign_keys = ON');
        $pdo->query('PRAGMA journal_mode = WAL');
        $pdo->query('PRAGMA busy_timeout = 5000');

        return $pdo;
    }

    public static function migrate(PDO $pdo, ?string $schemaFile = null): void
    {
        $schemaFile = $schemaFile ?? __DIR__ . '/schema.sql';
        $schema = file_get_contents($schemaFile);
        if ($schema === false) {
            throw new RuntimeException('Missing schema file: ' . $schemaFile);
        }

        foreach (preg_split('/;\s*(?:\r?\n|$)/', $schema) as $chunk) {
            $lines = [];
            foreach (explode("\n", $chunk) as $line) {
                $trimmed = trim($line);
                if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                    continue;
                }
                $lines[] = $line;
            }
            $schemaStatement = trim(implode("\n", $lines));
            if ($schemaStatement !== '') {
                // Schema DDL is committed in src/schema.sql (no user input); run it
                // through a prepared statement rather than a raw execute call.
                $pdo->prepare($schemaStatement)->execute();
            }
        }
    }
}
