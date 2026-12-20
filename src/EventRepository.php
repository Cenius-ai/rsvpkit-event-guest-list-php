<?php

declare(strict_types=1);

/**
 * Event persistence. Every read and write is scoped by user_id so an event id
 * owned by somebody else behaves exactly like a missing id (404).
 */
final class EventRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string,mixed>> */
    public function allForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM events WHERE user_id = :user_id ORDER BY event_date ASC, id ASC'
        );
        $statement->execute(['user_id' => $userId]);
        $events = $statement->fetchAll();
        if ($events === []) {
            return [];
        }

        $counts = $this->countsForUser($userId);
        foreach ($events as &$event) {
            $event['counts'] = $counts[(int) $event['id']] ?? $this->emptyCounts();
        }
        unset($event);

        $now = date('Y-m-d H:i:s');
        $upcoming = [];
        $past = [];
        foreach ($events as $event) {
            if ($event['event_date'] >= $now) {
                $upcoming[] = $event;
            } else {
                $past[] = $event;
            }
        }
        // Upcoming: soonest first. Past: most recent first.
        usort($upcoming, static fn (array $a, array $b): int => [$a['event_date'], $a['id']] <=> [$b['event_date'], $b['id']]);
        usort($past, static fn (array $a, array $b): int => [$b['event_date'], $b['id']] <=> [$a['event_date'], $a['id']]);

        return array_merge($upcoming, $past);
    }

    /** Compact list for the rail navigation (upcoming first, capped). @return list<array<string,mixed>> */
    public function navList(int $userId, int $limit = 6): array
    {
        $statement = $this->pdo->prepare(
            "SELECT id, title, event_date FROM events WHERE user_id = :user_id ORDER BY event_date ASC, id ASC"
        );
        $statement->bindValue("user_id", $userId, PDO::PARAM_INT);
        $statement->execute();
        $rows = $statement->fetchAll();

        $now = date("Y-m-d H:i:s");
        $upcoming = array_values(array_filter($rows, static fn (array $row): bool => $row["event_date"] >= $now));
        $past = array_reverse(array_values(array_filter($rows, static fn (array $row): bool => $row["event_date"] < $now)));

        return array_slice(array_merge($upcoming, $past), 0, $limit);
    }

    /** @return array<string,mixed>|null */
    public function findForUser(int $eventId, int $userId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM events WHERE id = :id AND user_id = :user_id LIMIT 1'
        );
        $statement->execute(['id' => $eventId, 'user_id' => $userId]);
        $event = $statement->fetch();

        return $event === false ? null : $this->withCounts($event);
    }

    /** @return array<string,mixed>|null */
    public function findBySlug(string $slug): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM events WHERE slug = :slug LIMIT 1');
        $statement->execute(['slug' => $slug]);
        $event = $statement->fetch();

        return $event === false ? null : $this->withCounts($event);
    }

    /**
     * @param array{title:string,venue:string,event_date:string,capacity:int,description:?string} $data
     * @return array<string,mixed>
     */
    public function create(int $userId, array $data): array
    {
        $now = date('Y-m-d H:i:s');
        $slug = $this->uniqueSlug($data['title']);

        $statement = $this->pdo->prepare(
            'INSERT INTO events (user_id, title, slug, description, venue, event_date, capacity, created_at, updated_at)
             VALUES (:user_id, :title, :slug, :description, :venue, :event_date, :capacity, :created_at, :updated_at)'
        );
        $statement->execute([
            'user_id'     => $userId,
            'title'       => $data['title'],
            'slug'        => $slug,
            'description' => $data['description'],
            'venue'       => $data['venue'],
            'event_date'  => $data['event_date'],
            'capacity'    => $data['capacity'],
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);

        $event = $this->findForUser((int) $this->pdo->lastInsertId(), $userId);
        if ($event === null) {
            throw new RuntimeException('Event could not be read back after insert.');
        }

        return $event;
    }

    /**
     * @param array{title:string,venue:string,event_date:string,capacity:int,description:?string} $data
     * @return array<string,mixed>|null
     */
    public function update(int $eventId, int $userId, array $data): ?array
    {
        $statement = $this->pdo->prepare(
            'UPDATE events
                SET title = :title,
                    description = :description,
                    venue = :venue,
                    event_date = :event_date,
                    capacity = :capacity,
                    updated_at = :updated_at
              WHERE id = :id AND user_id = :user_id'
        );
        $statement->execute([
            'title'       => $data['title'],
            'description' => $data['description'],
            'venue'       => $data['venue'],
            'event_date'  => $data['event_date'],
            'capacity'    => $data['capacity'],
            'updated_at'  => date('Y-m-d H:i:s'),
            'id'          => $eventId,
            'user_id'     => $userId,
        ]);

        if ($statement->rowCount() === 0) {
            return null;
        }

        return $this->findForUser($eventId, $userId);
    }

    public function delete(int $eventId, int $userId): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM events WHERE id = :id AND user_id = :user_id');
        $statement->execute(['id' => $eventId, 'user_id' => $userId]);

        return $statement->rowCount() > 0;
    }

    /** @return array<string,int> */
    public function countsForEvent(int $eventId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT SUM(CASE WHEN status = 'yes' THEN 1 ELSE 0 END)      AS yes,
                    SUM(CASE WHEN status = 'maybe' THEN 1 ELSE 0 END)    AS maybe,
                    SUM(CASE WHEN status = 'no' THEN 1 ELSE 0 END)       AS no,
                    SUM(CASE WHEN status = 'waitlist' THEN 1 ELSE 0 END) AS waitlist,
                    SUM(CASE WHEN checked_in_at IS NOT NULL THEN 1 ELSE 0 END) AS checked_in,
                    COUNT(*) AS total
               FROM attendees
              WHERE event_id = :event_id"
        );
        $statement->execute(['event_id' => $eventId]);

        return $this->normaliseCounts($statement->fetch() ?: []);
    }

    /** @return array<int,array<string,int>> keyed by event id, scoped to one organizer */
    public function countsForUser(int $userId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT a.event_id,
                    SUM(CASE WHEN a.status = 'yes' THEN 1 ELSE 0 END)      AS yes,
                    SUM(CASE WHEN a.status = 'maybe' THEN 1 ELSE 0 END)    AS maybe,
                    SUM(CASE WHEN a.status = 'no' THEN 1 ELSE 0 END)       AS no,
                    SUM(CASE WHEN a.status = 'waitlist' THEN 1 ELSE 0 END) AS waitlist,
                    SUM(CASE WHEN a.checked_in_at IS NOT NULL THEN 1 ELSE 0 END) AS checked_in,
                    COUNT(*) AS total
               FROM attendees a
               JOIN events e ON e.id = a.event_id
              WHERE e.user_id = :user_id
              GROUP BY a.event_id"
        );
        $statement->execute(['user_id' => $userId]);

        $counts = [];
        foreach ($statement->fetchAll() as $row) {
            $counts[(int) $row['event_id']] = $this->normaliseCounts($row);
        }

        return $counts;
    }

    /** @param array<string,mixed> $row @return array<string,int> */
    private function normaliseCounts(array $row): array
    {
        return [
            'yes'        => (int) ($row['yes'] ?? 0),
            'maybe'      => (int) ($row['maybe'] ?? 0),
            'no'         => (int) ($row['no'] ?? 0),
            'waitlist'   => (int) ($row['waitlist'] ?? 0),
            'checked_in' => (int) ($row['checked_in'] ?? 0),
            'total'      => (int) ($row['total'] ?? 0),
        ];
    }

    /** @param array<string,mixed> $event @return array<string,mixed> */
    private function withCounts(array $event): array
    {
        $event['counts'] = $this->countsForEvent((int) $event['id']);

        return $event;
    }

    /** @return array<string,int> */
    private function emptyCounts(): array
    {
        return ['yes' => 0, 'maybe' => 0, 'no' => 0, 'waitlist' => 0, 'checked_in' => 0, 'total' => 0];
    }

    private function uniqueSlug(string $title): string
    {
        $base = $this->slugify($title);
        $slug = $base;
        $suffix = 2;
        while ($this->slugExists($slug)) {
            $slug = $base . '-' . $suffix;
            $suffix++;
        }

        return $slug;
    }

    public function slugExists(string $slug): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM events WHERE slug = :slug LIMIT 1');
        $statement->execute(['slug' => $slug]);

        return $statement->fetchColumn() !== false;
    }

    private function slugify(string $title): string
    {
        $slug = strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        if ($slug === '') {
            $slug = 'event';
        }
        $slug = substr($slug, 0, 48);
        $slug = rtrim($slug, '-');

        // A short random tail keeps public links unguessable (decision D5).
        return $slug . '-' . bin2hex(random_bytes(3));
    }
}
