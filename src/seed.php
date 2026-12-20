<?php

declare(strict_types=1);

/**
 * Idempotent demo seed.
 *
 * The demo organiser owns five events: one happening today with guests already
 * checked in, one at capacity with a live waitlist, two more upcoming events,
 * and one past event. Every screen therefore renders real content on first
 * boot. Safe to run repeatedly — rows are matched on their natural keys.
 *
 * Run standalone with: php src/seed.php
 */

/** @return array{users:int,events:int,attendees:int} */
function seed_database(PDO $pdo): array
{
    $summary = ['users' => 0, 'events' => 0, 'attendees' => 0];

    $now = date('Y-m-d H:i:s');

    // --- Demo organiser ----------------------------------------------------
    $existingUser = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $existingUser->execute(['email' => 'cenius@cenius.ai']);
    $userId = $existingUser->fetchColumn();

    if ($userId === false) {
        $insertUser = $pdo->prepare(
            'INSERT INTO users (name, username, email, password_hash, created_at)
             VALUES (:name, :username, :email, :password_hash, :created_at)'
        );
        $insertUser->execute([
            'name'          => 'Cenius Demo Organizer',
            'username'      => 'cenius',
            'email'         => 'cenius@cenius.ai',
            'password_hash' => password_hash('cenius', PASSWORD_DEFAULT),
            'created_at'    => $now,
        ]);
        $userId = (int) $pdo->lastInsertId();
        $summary['users']++;
    }
    $userId = (int) $userId;

    // --- Guest ledger ------------------------------------------------------
    $people = [
        'amara.okafor@example.com'       => 'Amara Okafor',
        'diego.salcedo@example.com'      => 'Diego Salcedo',
        'priya.raman@example.com'        => 'Priya Raman',
        'noah.whitfield@example.com'     => 'Noah Whitfield',
        'lena.fischer@example.com'       => 'Lena Fischer',
        'tomas.herrera@example.com'      => 'Tomas Herrera',
        'yuki.tanaka@example.com'        => 'Yuki Tanaka',
        'marcus.bell@example.com'        => 'Marcus Bell',
        'sofia.lindqvist@example.com'    => 'Sofia Lindqvist',
        'elias.mensah@example.com'       => 'Elias Mensah',
        'ruth.adeyemi@example.com'       => 'Ruth Adeyemi',
        'hana.cohen@example.com'         => 'Hana Cohen',
        'owen.gallagher@example.com'     => 'Owen Gallagher',
        'camille.duval@example.com'      => 'Camille Duval',
        'idris.rahman@example.com'       => 'Idris Rahman',
        'beatriz.cardoso@example.com'    => 'Beatriz Cardoso',
        'jonah.pike@example.com'         => 'Jonah Pike',
        'mei.lin@example.com'            => 'Mei Lin',
        'alina.petrova@example.com'      => 'Alina Petrova',
        'gabriel.moreau@example.com'     => 'Gabriel Moreau',
        'nia.thompson@example.com'       => 'Nia Thompson',
        'felix.braun@example.com'        => 'Felix Braun',
        'sana.iqbal@example.com'         => 'Sana Iqbal',
        'marco.rossi@example.com'        => 'Marco Rossi',
        'ayla.demir@example.com'         => 'Ayla Demir',
        'peter.novak@example.com'        => 'Peter Novak',
        'grace.osei@example.com'         => 'Grace Osei',
        'luca.bianchi@example.com'       => 'Luca Bianchi',
        'fatima.zahra@example.com'       => 'Fatima Zahra',
        'henry.cole@example.com'         => 'Henry Cole',
        'ines.martins@example.com'       => 'Ines Martins',
        'samir.haddad@example.com'       => 'Samir Haddad',
        'nina.kovac@example.com'         => 'Nina Kovac',
        'oscar.lindgren@example.com'     => 'Oscar Lindgren',
        'talia.benami@example.com'       => 'Talia Ben-Ami',
        'victor.almeida@example.com'     => 'Victor Almeida',
        'zoe.ashford@example.com'        => 'Zoe Ashford',
        'kwame.boateng@example.com'      => 'Kwame Boateng',
        'rina.sato@example.com'          => 'Rina Sato',
        'daniel.osei@example.com'        => 'Daniel Osei',
    ];

    // Each RSVP: [email, status, checked-in at the door?]
    $events = [
        [
            'slug'        => 'foundry-rooftop-launch-night',
            'title'       => 'Foundry Rooftop Launch Night',
            'venue'       => 'The Foundry Rooftop · 42 Berry St, Brooklyn',
            'when'        => 'today 19:00',
            'capacity'    => 30,
            'description' => 'Drinks on the roof, a short set from DJ Marisol, and the first look at the new studio floor. Doors at 19:00, toast at 20:30.',
            'rsvps'       => [
                ['amara.okafor@example.com', 'yes', true],
                ['diego.salcedo@example.com', 'yes', true],
                ['priya.raman@example.com', 'yes', true],
                ['noah.whitfield@example.com', 'yes', true],
                ['lena.fischer@example.com', 'yes', true],
                ['tomas.herrera@example.com', 'yes', true],
                ['yuki.tanaka@example.com', 'yes', false],
                ['marcus.bell@example.com', 'yes', false],
                ['sofia.lindqvist@example.com', 'yes', false],
                ['elias.mensah@example.com', 'yes', false],
                ['ruth.adeyemi@example.com', 'yes', false],
                ['hana.cohen@example.com', 'yes', false],
                ['owen.gallagher@example.com', 'yes', false],
                ['camille.duval@example.com', 'yes', false],
                ['idris.rahman@example.com', 'yes', false],
                ['beatriz.cardoso@example.com', 'yes', false],
                ['jonah.pike@example.com', 'yes', false],
                ['mei.lin@example.com', 'yes', false],
                ['alina.petrova@example.com', 'yes', false],
                ['gabriel.moreau@example.com', 'yes', false],
                ['nia.thompson@example.com', 'yes', false],
                ['felix.braun@example.com', 'yes', false],
                ['sana.iqbal@example.com', 'yes', false],
                ['marco.rossi@example.com', 'yes', false],
                ['ayla.demir@example.com', 'yes', false],
                ['peter.novak@example.com', 'yes', false],
                ['grace.osei@example.com', 'maybe', false],
                ['luca.bianchi@example.com', 'maybe', false],
                ['fatima.zahra@example.com', 'maybe', false],
                ['henry.cole@example.com', 'no', false],
                ['ines.martins@example.com', 'no', false],
            ],
        ],
        [
            'slug'        => 'spring-portfolio-review',
            'title'       => 'Spring Portfolio Review',
            'venue'       => 'Studio B · 155 Rivington St, New York',
            'when'        => '+6 days 18:30',
            'capacity'    => 12,
            'description' => 'Six designers present work in progress, twenty minutes each, with notes from the room. Twelve seats, then the waitlist opens automatically.',
            'rsvps'       => [
                ['samir.haddad@example.com', 'yes', false],
                ['nina.kovac@example.com', 'yes', false],
                ['oscar.lindgren@example.com', 'yes', false],
                ['talia.benami@example.com', 'yes', false],
                ['victor.almeida@example.com', 'yes', false],
                ['zoe.ashford@example.com', 'yes', false],
                ['kwame.boateng@example.com', 'yes', false],
                ['rina.sato@example.com', 'yes', false],
                ['daniel.osei@example.com', 'yes', false],
                ['amara.okafor@example.com', 'yes', false],
                ['mei.lin@example.com', 'yes', false],
                ['priya.raman@example.com', 'yes', false],
                ['jonah.pike@example.com', 'waitlist', false],
                ['lena.fischer@example.com', 'waitlist', false],
                ['diego.salcedo@example.com', 'waitlist', false],
                ['yuki.tanaka@example.com', 'waitlist', false],
                ['marcus.bell@example.com', 'maybe', false],
                ['hana.cohen@example.com', 'maybe', false],
                ['felix.braun@example.com', 'no', false],
            ],
        ],
        [
            'slug'        => 'saturday-ceramics-workshop',
            'title'       => 'Saturday Ceramics Workshop',
            'venue'       => 'Kiln House · 88 Grand St, Brooklyn',
            'when'        => '+13 days 10:00',
            'capacity'    => 16,
            'description' => 'Wheel-throwing basics with Mira Okafor. Clay, tools and aprons provided; bring a towel and clothes you can get muddy.',
            'rsvps'       => [
                ['beatriz.cardoso@example.com', 'yes', false],
                ['noah.whitfield@example.com', 'yes', false],
                ['ruth.adeyemi@example.com', 'yes', false],
                ['idris.rahman@example.com', 'yes', false],
                ['camille.duval@example.com', 'yes', false],
                ['elias.mensah@example.com', 'yes', false],
                ['sofia.lindqvist@example.com', 'yes', false],
                ['tomas.herrera@example.com', 'yes', false],
                ['alina.petrova@example.com', 'yes', false],
                ['marcus.bell@example.com', 'maybe', false],
                ['gabriel.moreau@example.com', 'maybe', false],
                ['fatima.zahra@example.com', 'maybe', false],
                ['henry.cole@example.com', 'maybe', false],
                ['luca.bianchi@example.com', 'no', false],
            ],
        ],
        [
            'slug'        => 'winter-wrap-party',
            'title'       => 'Winter Wrap Party',
            'venue'       => 'The Bell House · 149 7th St, Brooklyn',
            'when'        => '-21 days 20:00',
            'capacity'    => 40,
            'description' => 'End-of-season party for the crew, the volunteers and everyone who helped build the studio. Photos and awards at 21:00.',
            'rsvps'       => [
                ['amara.okafor@example.com', 'yes', true],
                ['diego.salcedo@example.com', 'yes', true],
                ['priya.raman@example.com', 'yes', true],
                ['noah.whitfield@example.com', 'yes', true],
                ['lena.fischer@example.com', 'yes', true],
                ['tomas.herrera@example.com', 'yes', true],
                ['yuki.tanaka@example.com', 'yes', true],
                ['marcus.bell@example.com', 'yes', true],
                ['sofia.lindqvist@example.com', 'yes', true],
                ['elias.mensah@example.com', 'yes', true],
                ['ruth.adeyemi@example.com', 'yes', true],
                ['hana.cohen@example.com', 'yes', true],
                ['owen.gallagher@example.com', 'yes', true],
                ['camille.duval@example.com', 'yes', true],
                ['idris.rahman@example.com', 'yes', true],
                ['beatriz.cardoso@example.com', 'yes', true],
                ['jonah.pike@example.com', 'yes', true],
                ['mei.lin@example.com', 'yes', true],
                ['alina.petrova@example.com', 'yes', true],
                ['gabriel.moreau@example.com', 'yes', true],
                ['nia.thompson@example.com', 'yes', true],
                ['felix.braun@example.com', 'yes', true],
                ['sana.iqbal@example.com', 'yes', true],
                ['marco.rossi@example.com', 'yes', true],
                ['ayla.demir@example.com', 'yes', true],
                ['peter.novak@example.com', 'yes', true],
                ['grace.osei@example.com', 'yes', true],
                ['luca.bianchi@example.com', 'yes', true],
                ['fatima.zahra@example.com', 'yes', false],
                ['henry.cole@example.com', 'yes', false],
                ['ines.martins@example.com', 'yes', false],
                ['samir.haddad@example.com', 'maybe', false],
                ['nina.kovac@example.com', 'maybe', false],
                ['oscar.lindgren@example.com', 'no', false],
                ['talia.benami@example.com', 'no', false],
                ['victor.almeida@example.com', 'no', false],
            ],
        ],
        [
            'slug'        => 'members-listening-session',
            'title'       => "Members' Listening Session",
            'venue'       => 'Listening Room · 12 Ludlow St, New York',
            'when'        => '+30 days 19:30',
            'capacity'    => 8,
            'description' => 'Bring one record. We play side A on the big system, then talk about it. Eight chairs, no phones on the table.',
            'rsvps'       => [
                ['rina.sato@example.com', 'yes', false],
                ['kwame.boateng@example.com', 'yes', false],
                ['daniel.osei@example.com', 'yes', false],
                ['zoe.ashford@example.com', 'maybe', false],
            ],
        ],
        [
            'slug'        => 'print-fair-zine-swap',
            'title'       => 'Print Fair Zine Swap',
            'venue'       => 'Paper Hall · 231 Wythe Ave, Brooklyn',
            'when'        => '+3 days 12:00',
            'capacity'    => 25,
            'description' => 'Bring ten copies of something you made. Tables are first come, first served; coffee and pastries until noon.',
            'rsvps'       => [
                ['nina.kovac@example.com', 'yes', false],
                ['oscar.lindgren@example.com', 'yes', false],
                ['talia.benami@example.com', 'yes', false],
                ['victor.almeida@example.com', 'yes', false],
                ['zoe.ashford@example.com', 'yes', false],
                ['kwame.boateng@example.com', 'yes', false],
                ['rina.sato@example.com', 'yes', false],
                ['daniel.osei@example.com', 'yes', false],
                ['samir.haddad@example.com', 'yes', false],
                ['grace.osei@example.com', 'yes', false],
                ['peter.novak@example.com', 'yes', false],
                ['ayla.demir@example.com', 'yes', false],
                ['marco.rossi@example.com', 'yes', false],
                ['sana.iqbal@example.com', 'yes', false],
                ['felix.braun@example.com', 'maybe', false],
                ['henry.cole@example.com', 'maybe', false],
                ['ines.martins@example.com', 'maybe', false],
                ['luca.bianchi@example.com', 'no', false],
                ['fatima.zahra@example.com', 'no', false],
            ],
        ],
        [
            'slug'        => 'neighbourhood-clean-up',
            'title'       => 'Neighbourhood Clean-up',
            'venue'       => 'Meet at McCarren Park House · Bedford Ave',
            'when'        => '+20 days 09:30',
            'capacity'    => 20,
            'description' => 'Gloves, bags and coffee provided. Two hours, three streets, then breakfast on the studio. Wear closed shoes.',
            'rsvps'       => [
                ['amara.okafor@example.com', 'yes', false],
                ['diego.salcedo@example.com', 'yes', false],
                ['priya.raman@example.com', 'yes', false],
                ['noah.whitfield@example.com', 'yes', false],
                ['lena.fischer@example.com', 'yes', false],
                ['tomas.herrera@example.com', 'yes', false],
                ['yuki.tanaka@example.com', 'yes', false],
                ['marcus.bell@example.com', 'maybe', false],
                ['sofia.lindqvist@example.com', 'maybe', false],
                ['hana.cohen@example.com', 'no', false],
            ],
        ],
        [
            'slug'        => 'studio-planning-day',
            'title'       => 'Studio Planning Day',
            'venue'       => 'Foundry Studio · 42 Berry St, Brooklyn',
            'when'        => '-7 days 10:00',
            'capacity'    => 10,
            'description' => 'Closed session: season planning, budget review and the spring programme. Lunch brought in at 13:00.',
            'rsvps'       => [
                ['ruth.adeyemi@example.com', 'yes', true],
                ['elias.mensah@example.com', 'yes', true],
                ['owen.gallagher@example.com', 'yes', true],
                ['beatriz.cardoso@example.com', 'yes', false],
                ['camille.duval@example.com', 'no', false],
            ],
        ],
    ];

    $eventLookup = $pdo->prepare('SELECT id FROM events WHERE slug = :slug LIMIT 1');
    $insertEvent = $pdo->prepare(
        'INSERT INTO events (user_id, title, slug, description, venue, event_date, capacity, created_at, updated_at)
         VALUES (:user_id, :title, :slug, :description, :venue, :event_date, :capacity, :created_at, :updated_at)'
    );
    $insertAttendee = $pdo->prepare(
        "INSERT INTO attendees (event_id, name, email, status, checked_in_at, created_at, updated_at)
         VALUES (:event_id, :name, :email, :status, :checked_in_at, :created_at, :updated_at)
         ON CONFLICT(event_id, email) DO NOTHING"
    );

    foreach ($events as $index => $definition) {
        $eventTimestamp = strtotime($definition['when']);
        if ($eventTimestamp === false) {
            throw new RuntimeException('Invalid seed date for event ' . $definition['slug']);
        }
        $eventDate = date('Y-m-d H:i:s', $eventTimestamp);
        $createdAt = date('Y-m-d H:i:s', $eventTimestamp - 20 * 86400);

        $eventLookup->execute(['slug' => $definition['slug']]);
        $eventId = $eventLookup->fetchColumn();

        if ($eventId === false) {
            $insertEvent->execute([
                'user_id'     => $userId,
                'title'       => $definition['title'],
                'slug'        => $definition['slug'],
                'description' => $definition['description'],
                'venue'       => $definition['venue'],
                'event_date'  => $eventDate,
                'capacity'    => $definition['capacity'],
                'created_at'  => $createdAt,
                'updated_at'  => $createdAt,
            ]);
            $eventId = (int) $pdo->lastInsertId();
            $summary['events']++;
        }
        $eventId = (int) $eventId;

        foreach ($definition['rsvps'] as $position => [$email, $status, $checkedIn]) {
            $name = $people[$email] ?? null;
            if ($name === null) {
                throw new RuntimeException('Unknown seed guest: ' . $email);
            }
            // Each RSVP arrives two hours after the previous one so the
            // waitlist queue has a stable, explainable order.
            $rsvpAt = date('Y-m-d H:i:s', (int) strtotime($createdAt) + ($position + 1) * 7200);
            $checkedInAt = $checkedIn ? date('Y-m-d H:i:s', $eventTimestamp + 900 + $position * 60) : null;

            $insertAttendee->execute([
                'event_id'      => $eventId,
                'name'          => $name,
                'email'         => $email,
                'status'        => $status,
                'checked_in_at' => $checkedInAt,
                'created_at'    => $rsvpAt,
                'updated_at'    => $rsvpAt,
            ]);
            $summary['attendees'] += $insertAttendee->rowCount();
        }
    }

    return $summary;
}

/** Seed only when the database has never been populated. */
function seed_if_empty(PDO $pdo): void
{
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($userCount === 0) {
        seed_database($pdo);
    }
}

// CLI entrypoint: php src/seed.php — seeds, prints a summary, exits. Never serves.
if (PHP_SAPI === 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    require_once __DIR__ . '/Database.php';

    $pdo = Database::connect();
    Database::migrate($pdo);
    $result = seed_database($pdo);

    printf(
        "Rsvpkit seed complete: %d user(s), %d event(s), %d attendee(s) inserted.\n",
        $result['users'],
        $result['events'],
        $result['attendees']
    );
    echo "Demo organizer ready — the sign-in hint is on the login page and in README (\"Demo accounts\").\n";
    exit(0);
}
