<?php

declare(strict_types=1);

/**
 * Rsvpkit dependency-free test runner.
 *
 *   php tests/run.php
 *
 * Every test prints an `ok` / `FAIL` line, then the runner ALWAYS prints a
 * pass/fail summary and sets the process exit code:
 *
 *   --------------------------------------------------------------
 *   116 assertions · 116 passed · 0 failed
 *   PASS — all tests passed
 *
 * Exit codes: 0 when every assertion passed, 1 when any assertion failed,
 * any test threw, or setup / a fatal error aborted the run. The suite runs
 * against a throwaway SQLite file, never the real storage/app.sqlite.
 */

$root = dirname(__DIR__);

/* ---------------------------------------------------------------- harness */

$assertions = 0;
$passed = 0;
$failed = 0;
$failures = [];
$currentTest = 'setup';
$summaryPrinted = false;

/** Record one assertion. */
function check(bool $condition, string $message): void
{
    global $assertions, $passed, $failed, $failures, $currentTest;

    $assertions++;
    if ($condition) {
        $passed++;
        echo "  ok   {$message}\n";
        return;
    }

    $failed++;
    $failures[] = $currentTest . ' :: ' . $message;
    echo "  FAIL {$message}\n";
}

/** Record one strict-equality assertion. */
function check_same(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        $message .= ' (expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . ')';
    }
    check($expected === $actual, $message);
}

/** Run one named test, converting a thrown error into a recorded failure. */
function run_test(string $name, callable $body): void
{
    global $currentTest, $failed, $failures;

    $currentTest = $name;
    echo "\n# {$name}\n";
    try {
        $body();
    } catch (Throwable $error) {
        $failed++;
        $failures[] = $name . ' :: threw ' . get_class($error) . ': ' . $error->getMessage();
        echo '  FAIL threw ' . get_class($error) . ': ' . $error->getMessage() . "\n";
    }
}

/** Print the pass/fail summary exactly once, then exit 0 or 1. */
function summarise(): void
{
    global $assertions, $passed, $failed, $failures, $summaryPrinted;

    if ($summaryPrinted) {
        return;
    }
    $summaryPrinted = true;

    echo "\n" . str_repeat('-', 62) . "\n";
    printf("%d assertions · %d passed · %d failed\n", $assertions, $passed, $failed);

    if ($failed > 0) {
        echo "FAILED\n";
        foreach ($failures as $failure) {
            echo '  - ' . $failure . "\n";
        }
        exit(1);
    }

    echo "PASS — all tests passed\n";
    exit(0);
}

// Backstop: if a fatal error aborts the run before the final summary, still
// print one and exit non-zero so callers can never mistake a crash for success.
register_shutdown_function(static function (): void {
    global $summaryPrinted, $failed, $failures;

    if ($summaryPrinted) {
        return;
    }

    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        $failures[] = 'fatal: ' . $error['message'] . ' (' . $error['file'] . ':' . $error['line'] . ')';
        $failed++;
    }

    summarise();
});

/* ------------------------------------------------------------------ setup */

try {
    require_once $root . '/src/helpers.php';
    require_once $root . '/src/Database.php';
    require_once $root . '/src/Validation.php';
    require_once $root . '/src/App.php';
    require_once $root . '/src/Auth.php';
    require_once $root . '/src/EventRepository.php';
    require_once $root . '/src/AttendeeRepository.php';
    require_once $root . '/src/RsvpService.php';
    require_once $root . '/src/presenters.php';
    require_once $root . '/src/seed.php';

    $_SESSION = [];

    $tempDir = sys_get_temp_dir();
    if (!is_dir($tempDir) || !is_writable($tempDir)) {
        // Fall back to the project's own storage directory when /tmp is closed.
        $tempDir = $root . '/storage';
    }
    $dbPath = rtrim($tempDir, '/') . '/rsvpkit-test-' . bin2hex(random_bytes(6)) . '.sqlite';

    $pdo = Database::connect($dbPath);
    Database::migrate($pdo);

    $events = new EventRepository($pdo);
    $attendees = new AttendeeRepository($pdo);
    $rsvp = new RsvpService($pdo, $events, $attendees);
    $auth = new Auth($pdo);

    $eventInput = static fn (array $overrides = []): array => array_merge([
        'title'       => 'Rooftop Session',
        'venue'       => 'The Foundry, Brooklyn',
        'event_date'  => date('Y-m-d H:i:s', strtotime('+10 days 19:00')),
        'capacity'    => 3,
        'description' => 'A test event.',
    ], $overrides);
} catch (Throwable $error) {
    check(false, 'test setup failed: ' . get_class($error) . ': ' . $error->getMessage());
    summarise();
}

/* ------------------------------------------------------------------ tests */

run_test('data layer: schema bootstrap creates tables and is re-runnable', function () use ($pdo): void {
    $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' ORDER BY name")
        ->fetchAll(PDO::FETCH_COLUMN);
    foreach (['attendees', 'events', 'users'] as $table) {
        check(in_array($table, $tables, true), "table {$table} exists");
    }

    Database::migrate($pdo);
    check(true, 'migrate() runs a second time without error');

    $foreignKeys = (int) $pdo->query('PRAGMA foreign_keys')->fetchColumn();
    check_same(1, $foreignKeys, 'foreign key enforcement is on');
});

run_test('seed: demo organizer, events, waitlist and a checked-in guest', function () use ($pdo, $events): void {
    $summary = seed_database($pdo);
    check_same(1, $summary['users'], 'seed creates exactly one organizer');
    check($summary['events'] >= 3, 'seed creates at least three events');
    check($summary['attendees'] >= 20, 'seed creates a realistic guest list');

    $user = $pdo->query("SELECT * FROM users WHERE email = 'cenius@cenius.ai'")->fetch();
    check($user !== false, 'demo user email is seeded');
    check_same('cenius', $user['username'], 'demo username is cenius');
    check(str_starts_with((string) $user['password_hash'], '$2y$'), 'demo password is stored as a bcrypt hash');
    check($user['password_hash'] !== 'cenius', 'demo password is never stored in plain text');

    $secondRun = seed_database($pdo);
    check_same(0, $secondRun['users'], 're-running the seed inserts no duplicate user');
    check_same(0, $secondRun['events'], 're-running the seed inserts no duplicate event');
    check_same(0, $secondRun['attendees'], 're-running the seed inserts no duplicate attendee');

    $full = $events->findBySlug('spring-portfolio-review');
    check($full !== null, 'capacity event is seeded');
    check_same((int) $full['capacity'], $full['counts']['yes'], 'seeded capacity event is exactly full');
    check($full['counts']['waitlist'] > 0, 'seeded capacity event has a waitlist');

    $door = $events->findBySlug('foundry-rooftop-launch-night');
    check($door !== null && $door['counts']['checked_in'] > 0, 'seeded event has guests checked in at the door');
});

run_test('login: email or username verifies, wrong credentials never do', function () use ($auth): void {
    $byEmail = $auth->verify('cenius@cenius.ai', 'cenius');
    check($byEmail !== null, 'demo login works with the demo email');
    check_same('cenius@cenius.ai', $byEmail['email'] ?? null, 'the verified organiser is the demo account');
    check(!array_key_exists('password_hash', $byEmail ?? []), 'the verified user payload never contains the hash');

    $byUsername = $auth->verify('cenius', 'cenius');
    check($byUsername !== null, 'demo login works with the username');

    check_same(null, $auth->verify('cenius@cenius.ai', 'wrong-password'), 'a wrong password is rejected');
    check_same(null, $auth->verify('nobody@example.com', 'cenius'), 'an unknown account is rejected');
    check_same(null, $auth->verify('cenius@cenius.ai', ''), 'an empty password is rejected');

    $hash = Auth::hashPassword('cenius');
    check(password_verify('cenius', $hash), 'generated hashes verify through password_verify');
    check(!password_verify('Cenius', $hash), 'hash verification is exact');
});

run_test('validation: event fields are parsed and rejected at the boundary', function (): void {
    [$values, $errors] = Validation::event([
        'title'       => 'Warehouse Party',
        'venue'       => 'Pier 9',
        'event_date'  => '2026-07-04T20:30',
        'capacity'    => '45',
        'description' => 'Fireworks.',
    ]);
    check_same([], $errors, 'a well-formed event validates');
    check_same(45, $values['capacity'], 'capacity is cast to an integer');
    check_same('2026-07-04 20:30:00', $values['event_date'], 'datetime-local input is normalised for storage');

    [, $blankErrors] = Validation::event(['title' => '', 'venue' => '', 'event_date' => '', 'capacity' => '']);
    check(isset($blankErrors['title']), 'a blank title is rejected');
    check(isset($blankErrors['venue']), 'a blank venue is rejected');
    check(isset($blankErrors['event_date']), 'a blank date is rejected');
    check(isset($blankErrors['capacity']), 'a blank capacity is rejected');

    [, $badCapacity] = Validation::event(['capacity' => '0', 'title' => 'X', 'venue' => 'Y', 'event_date' => '2026-01-01T10:00']);
    check(isset($badCapacity['capacity']), 'capacity zero is rejected');

    [, $textCapacity] = Validation::event(['capacity' => 'ten', 'title' => 'X', 'venue' => 'Y', 'event_date' => '2026-01-01T10:00']);
    check(isset($textCapacity['capacity']), 'a non-numeric capacity is rejected');

    [, $badDate] = Validation::event(['event_date' => 'not-a-date', 'title' => 'X', 'venue' => 'Y', 'capacity' => '5']);
    check(isset($badDate['event_date']), 'an unparseable date is rejected');

    [$email, $emailError] = Validation::email('  Guest@Example.COM ');
    check_same('guest@example.com', $email, 'emails are trimmed and lower-cased');
    check_same(null, $emailError, 'a valid email passes');
    [$badEmail, $badEmailError] = Validation::email('not-an-email');
    check_same('not-an-email', $badEmail, 'an invalid email is kept so the form can redisplay it');
    check($badEmailError !== null, 'an invalid email reports an error');

    check_same('yes', Validation::response('YES')[0], 'responses are normalised to lower case');
    check(Validation::response('present')[1] !== null, 'an unknown response is rejected');
    check(Validation::capacity('100001')[1] !== null, 'an oversized capacity is rejected');
});

run_test('events: CRUD, unique slug and ownership scoping', function () use ($pdo, $events, $eventInput): void {
    $seedOther = $pdo->prepare(
        "INSERT OR IGNORE INTO users (name, username, email, password_hash, created_at)
         VALUES ('Other Organizer', 'other', 'other@example.com', 'x', '2026-01-01 00:00:00')"
    );
    $seedOther->execute();
    $otherId = (int) $pdo->query("SELECT id FROM users WHERE email = 'other@example.com'")->fetchColumn();
    $ownerId = (int) $pdo->query("SELECT id FROM users WHERE email = 'cenius@cenius.ai'")->fetchColumn();

    $created = $events->create($ownerId, $eventInput(['title' => 'Slug Test Party']));
    check_same('Slug Test Party', $created['title'], 'created event keeps its title');
    check($created['slug'] !== '', 'created event gets a slug');
    check(str_starts_with($created['slug'], 'slug-test-party-'), 'slug is derived from the title plus a random tail');
    check_same(0, $created['counts']['yes'], 'a new event starts with zero confirmed guests');

    $duplicate = $events->create($ownerId, $eventInput(['title' => 'Slug Test Party']));
    check($created['slug'] !== $duplicate['slug'], 'two events with the same title get different slugs');

    check_same(null, $events->findForUser((int) $created['id'], $otherId), 'another organiser cannot read the event');
    check($events->findForUser((int) $created['id'], $ownerId) !== null, 'the owner can read the event');

    $updated = $events->update((int) $created['id'], $ownerId, $eventInput(['title' => 'Slug Test Party', 'venue' => 'New Venue Hall']));
    check_same('New Venue Hall', $updated['venue'] ?? null, 'the venue update is persisted');
    check_same(null, $events->update((int) $created['id'], $otherId, $eventInput()), 'another organiser cannot update the event');

    $listed = $events->allForUser($ownerId);
    check(count($listed) > 0, 'the owner sees their events in the list');
    check_same(false, $events->delete((int) $created['id'], $otherId), 'another organiser cannot delete the event');
    check($events->delete((int) $created['id'], $ownerId), 'the owner can delete the event');
    check_same(null, $events->findForUser((int) $created['id'], $ownerId), 'a deleted event is gone');
    check($events->delete((int) $duplicate['id'], $ownerId), 'delete cleans up the duplicate test event');
});

run_test('RSVP + capacity: yes fills spots, overflow waits, maybe/no never consume capacity', function () use ($pdo, $events, $attendees, $rsvp, $eventInput): void {
    $ownerId = (int) $pdo->query("SELECT id FROM users WHERE email = 'cenius@cenius.ai'")->fetchColumn();
    $event = $events->create($ownerId, $eventInput(['title' => 'Capacity Test', 'capacity' => 2]));

    $first = $rsvp->rsvp($event, 'Ada Lovelace', 'ada@example.com', 'yes');
    check_same('confirmed', $first['outcome'], 'the first yes is confirmed');
    check_same(1, $first['counts']['yes'], 'confirmed count increments');

    $second = $rsvp->rsvp($event, 'Grace Hopper', 'grace@example.com', 'yes');
    check_same('confirmed', $second['outcome'], 'the second yes fits the capacity');
    check_same(2, $second['counts']['yes'], 'the event is now full');

    $third = $rsvp->rsvp($event, 'Alan Turing', 'alan@example.com', 'yes');
    check_same('waitlisted', $third['outcome'], 'a yes at capacity joins the waitlist');
    check_same(1, $third['waitlist_position'], 'the first waitlisted guest has position 1');
    check_same(2, $third['counts']['yes'], 'a waitlisted guest is not counted as confirmed');
    check_same(1, $third['counts']['waitlist'], 'the waitlist count reflects the queue');

    $maybe = $rsvp->rsvp($event, 'Katherine Johnson', 'katherine@example.com', 'maybe');
    check_same('maybe', $maybe['outcome'], 'a maybe is stored as maybe');
    check_same(2, $maybe['counts']['yes'], 'a maybe does not change the confirmed count');
    check_same(4, $maybe['counts']['total'], 'total rows = confirmed + waitlist + maybe');

    $no = $rsvp->rsvp($event, 'Barbara Liskov', 'barbara@example.com', 'no');
    check_same('declined', $no['outcome'], 'a no is stored as declined');
    check_same(2, $no['counts']['yes'], 'a no does not change the confirmed count');

    $resubmitted = $rsvp->rsvp($event, 'Grace Hopper', 'grace@example.com', 'maybe');
    check_same('maybe', $resubmitted['outcome'], 'resubmitting with the same email updates the response');
    check_same(5, $resubmitted['counts']['total'], 'resubmitting creates no duplicate attendee row');
    check_same(2, $resubmitted['counts']['yes'], 'the released spot is immediately refilled from the waitlist');
    check_same(2, $resubmitted['counts']['maybe'], 'counts reconcile after an update');

    $promoted = $attendees->findByEmail((int) $event['id'], 'alan@example.com');
    check_same('yes', $promoted['status'] ?? null, 'the earliest waitlisted guest is auto-promoted when a spot frees up');
    check_same(0, $resubmitted['counts']['waitlist'], 'the waitlist empties after promotion');

    $events->delete((int) $event['id'], $ownerId);
});

run_test('waitlist order and organizer capacity guard', function () use ($pdo, $events, $attendees, $rsvp, $eventInput): void {
    $ownerId = (int) $pdo->query("SELECT id FROM users WHERE email = 'cenius@cenius.ai'")->fetchColumn();
    $event = $events->create($ownerId, $eventInput(['title' => 'Queue Test', 'capacity' => 1]));

    $rsvp->rsvp($event, 'First Confirmed', 'first@example.com', 'yes');
    $q1 = $rsvp->rsvp($event, 'Queue One', 'queue1@example.com', 'yes');
    $q2 = $rsvp->rsvp($event, 'Queue Two', 'queue2@example.com', 'yes');
    check_same(1, $q1['waitlist_position'], 'first waitlisted guest is position 1');
    check_same(2, $q2['waitlist_position'], 'second waitlisted guest is position 2');

    $queueTwo = $attendees->findByEmail((int) $event['id'], 'queue2@example.com');

    $blocked = false;
    $message = '';
    try {
        $rsvp->setStatus($event, (int) $queueTwo['id'], 'yes');
    } catch (RsvpCapacityException $error) {
        $blocked = true;
        $message = $error->getMessage();
    }
    check($blocked, 'setting a waitlisted guest to yes at full capacity is refused');
    check(str_contains($message, 'full'), 'the refusal explains that the event is full');
    check_same('waitlist', $attendees->find((int) $event['id'], (int) $queueTwo['id'])['status'] ?? null, 'the refused guest stays on the waitlist');

    $confirmed = $attendees->findByEmail((int) $event['id'], 'first@example.com');
    $result = $rsvp->setStatus($event, (int) $confirmed['id'], 'no');
    check_same('no', $result['attendee']['status'], 'the confirmed guest is demoted to no');
    check($result['promoted'] !== null, 'a waitlisted guest is promoted automatically');
    check_same('Queue One', $result['promoted']['name'] ?? null, 'the earliest waitlisted guest is promoted, not the newest');
    check_same(1, $result['counts']['yes'], 'the confirmed count is restored by the promotion');
    check_same(1, $result['counts']['waitlist'], 'the waitlist shrinks by one');

    $events->delete((int) $event['id'], $ownerId);
});

run_test('door check-in: only confirmed guests, state persists and clears', function () use ($pdo, $events, $attendees, $rsvp, $eventInput): void {
    $ownerId = (int) $pdo->query("SELECT id FROM users WHERE email = 'cenius@cenius.ai'")->fetchColumn();
    $event = $events->create($ownerId, $eventInput(['title' => 'Door Test', 'capacity' => 5]));
    $rsvp->rsvp($event, 'Door Guest', 'door@example.com', 'yes');
    $rsvp->rsvp($event, 'Maybe Guest', 'maybe-door@example.com', 'maybe');

    $confirmed = $attendees->findByEmail((int) $event['id'], 'door@example.com');
    $maybe = $attendees->findByEmail((int) $event['id'], 'maybe-door@example.com');

    $checked = $rsvp->setCheckedIn($event, (int) $confirmed['id'], true);
    check($checked['attendee']['checked_in_at'] !== null, 'a confirmed guest can be checked in');
    check($checked['attendee']['checked_in_at'] !== null, 'check-in writes a timestamp');
    check_same(1, $checked['counts']['checked_in'], 'the checked-in count increases');

    $reloaded = $attendees->find((int) $event['id'], (int) $confirmed['id']);
    check_same($checked['attendee']['checked_in_at'], $reloaded['checked_in_at'], 'check-in state persists on a fresh read');

    $rejected = false;
    try {
        $rsvp->setCheckedIn($event, (int) $maybe['id'], true);
    } catch (RsvpCapacityException $error) {
        $rejected = true;
    }
    check($rejected, 'a non-confirmed guest cannot be checked in');

    $cleared = $rsvp->setCheckedIn($event, (int) $confirmed['id'], false);
    check_same(null, $cleared['attendee']['checked_in_at'], 'check-in can be undone');

    $rsvp->setCheckedIn($event, (int) $confirmed['id'], true);
    $rsvp->setStatus($event, (int) $confirmed['id'], 'no');
    $afterDemotion = $attendees->find((int) $event['id'], (int) $confirmed['id']);
    check_same(null, $afterDemotion['checked_in_at'], 'demoting a confirmed guest clears their check-in');

    $events->delete((int) $event['id'], $ownerId);
});

run_test('RSVP scoping: attendee ids cannot cross events', function () use ($pdo, $events, $attendees, $rsvp, $eventInput): void {
    $ownerId = (int) $pdo->query("SELECT id FROM users WHERE email = 'cenius@cenius.ai'")->fetchColumn();
    $eventA = $events->create($ownerId, $eventInput(['title' => 'Scope A', 'capacity' => 5]));
    $eventB = $events->create($ownerId, $eventInput(['title' => 'Scope B', 'capacity' => 5]));

    $rsvp->rsvp($eventA, 'Scoped Guest', 'scoped@example.com', 'maybe');
    $guest = $attendees->findByEmail((int) $eventA['id'], 'scoped@example.com');

    $blocked = false;
    try {
        $rsvp->setStatus($eventB, (int) $guest['id'], 'yes');
    } catch (RsvpNotFoundException $error) {
        $blocked = true;
    }
    check($blocked, 'a guest id from another event is treated as missing');
    check_same(null, $attendees->find((int) $eventB['id'], (int) $guest['id']), 'cross-event attendee reads return null');

    $events->delete((int) $eventA['id'], $ownerId);
    $events->delete((int) $eventB['id'], $ownerId);
});

run_test('public payload exposes counts but no organizer internals', function () use ($events): void {
    $event = $events->findBySlug('spring-portfolio-review');
    $payload = public_event_payload($event);
    foreach (['title', 'venue', 'event_date', 'capacity', 'counts', 'remaining', 'is_full'] as $key) {
        check(array_key_exists($key, $payload), "public payload includes {$key}");
    }
    foreach (['user_id', 'id', 'created_at', 'updated_at', 'public_url'] as $key) {
        check(!array_key_exists($key, $payload), "public payload omits organizer field {$key}");
    }
    check_same((int) $event['capacity'] - $event['counts']['yes'], $payload['remaining'], 'remaining capacity is computed server-side');
    check($payload['is_full'] === true, 'a full event reports is_full');
});

run_test('CSRF: tokens compare in constant time and reject mismatches', function (): void {
    $token = csrf_token();
    check(strlen($token) === 64, 'a 32-byte hex token is generated');
    check(csrf_valid($token), 'the session token validates');
    check(!csrf_valid('deadbeef'), 'a mismatched token is rejected');
    check(!csrf_valid(null), 'a missing token is rejected');
    check_same($token, csrf_token(), 'the token is stable for the session');
});

/* ---------------------------------------------------------------- cleanup */

foreach ([$dbPath, $dbPath . '-wal', $dbPath . '-shm'] as $file) {
    if (is_file($file)) {
        unlink($file);
    }
}

// Prints the summary ("N assertions · N passed · N failed") and exits 0 on
// success or 1 on any failure.
summarise();
