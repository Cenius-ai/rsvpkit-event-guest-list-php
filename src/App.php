<?php

declare(strict_types=1);

/**
 * Shared services, wired once in bootstrap.php (and re-wired by the test suite).
 */
final class App
{
    public static PDO $db;
    public static EventRepository $events;
    public static AttendeeRepository $attendees;
    public static RsvpService $rsvp;
    public static Auth $auth;
}
