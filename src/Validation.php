<?php

declare(strict_types=1);

/**
 * Boundary validation for every form / JSON payload the app accepts.
 *
 * Each helper returns [normalisedValue, errorMessage|null] so controllers can
 * collect per-field errors and re-render the form with the user's input intact.
 */
final class Validation
{
    public const RESPONSES = ['yes', 'no', 'maybe'];

    /** @return array{0:string,1:?string} */
    public static function text(mixed $value, string $label, int $min = 1, int $max = 120): array
    {
        $text = is_string($value) ? trim($value) : '';
        if ($text === '') {
            return [$text, $label . ' is required.'];
        }
        if (mb_strlen($text) < $min) {
            return [$text, $label . ' must be at least ' . $min . ' characters.'];
        }
        if (mb_strlen($text) > $max) {
            return [$text, $label . ' must be ' . $max . ' characters or fewer.'];
        }

        return [$text, null];
    }

    /** @return array{0:?string,1:?string} */
    public static function optionalText(mixed $value, string $label, int $max = 2000): array
    {
        $text = is_string($value) ? trim($value) : '';
        if ($text === '') {
            return [null, null];
        }
        if (mb_strlen($text) > $max) {
            return [$text, $label . ' must be ' . $max . ' characters or fewer.'];
        }

        return [$text, null];
    }

    /** @return array{0:string,1:?string} */
    public static function email(mixed $value): array
    {
        $email = is_string($value) ? strtolower(trim($value)) : '';
        if ($email === '') {
            return [$email, 'Email address is required.'];
        }
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return [$email, 'Enter a valid email address, like guest@example.com.'];
        }

        return [$email, null];
    }

    /** @return array{0:string,1:?string} */
    public static function response(mixed $value): array
    {
        $response = is_string($value) ? strtolower(trim($value)) : '';
        if (!in_array($response, self::RESPONSES, true)) {
            return [$response, 'Choose yes, no, or maybe.'];
        }

        return [$response, null];
    }

    /** @return array{0:int,1:?string} */
    public static function capacity(mixed $value): array
    {
        $raw = is_string($value) || is_int($value) ? trim((string) $value) : '';
        if ($raw === '') {
            return [0, 'Capacity is required.'];
        }
        if (!preg_match('/^\d{1,6}$/', $raw)) {
            return [0, 'Capacity must be a whole number between 1 and 100000.'];
        }
        $capacity = (int) $raw;
        if ($capacity < 1) {
            return [0, 'Capacity must be at least 1 guest.'];
        }
        if ($capacity > 100000) {
            return [0, 'Capacity must be 100000 guests or fewer.'];
        }

        return [$capacity, null];
    }

    /**
     * Accepts an html datetime-local value (2026-06-14T18:30, optionally with
     * seconds) or a storage-format value (2026-06-14 18:30:00) and normalises
     * it to the storage format.
     *
     * @return array{0:string,1:?string}
     */
    public static function dateTime(mixed $value): array
    {
        $raw = is_string($value) ? trim($value) : '';
        if ($raw === '') {
            return ['', 'Event date and time is required.'];
        }

        $normalised = str_replace('T', ' ', $raw);
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $normalised)
            ?: DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $normalised);
        if ($parsed === false) {
            return [$raw, 'Enter a valid date and time.'];
        }
        $errors = DateTimeImmutable::getLastErrors();
        if (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
            return [$raw, 'Enter a valid date and time.'];
        }

        return [$parsed->format('Y-m-d H:i:s'), null];
    }

    /**
     * Validates a full event payload (create or update).
     *
     * @param array<string,mixed> $input
     * @return array{0:array<string,mixed>,1:array<string,string>}
     */
    public static function event(array $input): array
    {
        $errors = [];

        [$title, $titleError] = self::text($input['title'] ?? '', 'Event title', 2, 120);
        if ($titleError !== null) {
            $errors['title'] = $titleError;
        }

        [$venue, $venueError] = self::text($input['venue'] ?? '', 'Venue', 2, 160);
        if ($venueError !== null) {
            $errors['venue'] = $venueError;
        }

        [$eventDate, $dateError] = self::dateTime($input['event_date'] ?? '');
        if ($dateError !== null) {
            $errors['event_date'] = $dateError;
        }

        [$capacity, $capacityError] = self::capacity($input['capacity'] ?? '');
        if ($capacityError !== null) {
            $errors['capacity'] = $capacityError;
        }

        [$description, $descriptionError] = self::optionalText($input['description'] ?? '', 'Description');
        if ($descriptionError !== null) {
            $errors['description'] = $descriptionError;
        }

        return [[
            'title'       => $title,
            'venue'       => $venue,
            'event_date'  => $eventDate,
            'capacity'    => $capacity,
            'description' => $description,
        ], $errors];
    }

    /**
     * Validate the shape of an organiser credential pair (not the password itself).
     *
     * @param array<string,mixed> $input
     * @return array{0:string,1:string,2:array<string,string>}
     */
    public static function credentials(array $input): array
    {
        $errors = [];
        $email = is_string($input['email'] ?? null) ? trim($input['email']) : '';
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';

        if ($email === '') {
            $errors['email'] = 'Enter your email or username.';
        }
        if ($password === '') {
            $errors['password'] = 'Enter your password.';
        }

        return [$email, $password, $errors];
    }
}
