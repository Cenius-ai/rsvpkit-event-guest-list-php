<?php

declare(strict_types=1);

/**
 * Attendee persistence. All lookups are scoped to an event so a row can never
 * be read or mutated across events.
 */
final class AttendeeRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string,mixed>> */
    public function forEvent(int $eventId, ?string $status = null): array
    {
        $sql = 'SELECT * FROM attendees WHERE event_id = :event_id';
        $params = ['event_id' => $eventId];
        if ($status !== null) {
            $sql .= ' AND status = :status';
            $params['status'] = $status;
        }
        // Waitlist keeps queue order; every other bucket shows the newest RSVP first.
        $sql .= $status === 'waitlist'
            ? ' ORDER BY created_at ASC, id ASC'
            : " ORDER BY CASE status WHEN 'yes' THEN 0 WHEN 'maybe' THEN 1 WHEN 'waitlist' THEN 2 ELSE 3 END, created_at ASC, id ASC";

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    /** @return list<array<string,mixed>> */
    public function confirmed(int $eventId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT * FROM attendees
              WHERE event_id = :event_id AND status = 'yes'
              ORDER BY checked_in_at IS NOT NULL ASC, name COLLATE NOCASE ASC"
        );
        $statement->execute(['event_id' => $eventId]);

        return $statement->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function find(int $eventId, int $attendeeId): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM attendees WHERE id = :id AND event_id = :event_id LIMIT 1'
        );
        $statement->execute(['id' => $attendeeId, 'event_id' => $eventId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string,mixed>|null */
    public function findByEmail(int $eventId, string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM attendees WHERE event_id = :event_id AND email = :email LIMIT 1'
        );
        $statement->execute(['event_id' => $eventId, 'email' => strtolower($email)]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /** @return array<string,int> */
    public function counts(int $eventId): array
    {
        $statement = $this->pdo->prepare(
            "SELECT SUM(CASE WHEN status = 'yes' THEN 1 ELSE 0 END)      AS yes,
                    SUM(CASE WHEN status = 'maybe' THEN 1 ELSE 0 END)    AS maybe,
                    SUM(CASE WHEN status = 'no' THEN 1 ELSE 0 END)       AS no,
                    SUM(CASE WHEN status = 'waitlist' THEN 1 ELSE 0 END) AS waitlist,
                    SUM(CASE WHEN checked_in_at IS NOT NULL THEN 1 ELSE 0 END) AS checked_in,
                    COUNT(*) AS total
               FROM attendees WHERE event_id = :event_id"
        );
        $statement->execute(['event_id' => $eventId]);
        $row = $statement->fetch() ?: [];

        return [
            'yes'        => (int) ($row['yes'] ?? 0),
            'maybe'      => (int) ($row['maybe'] ?? 0),
            'no'         => (int) ($row['no'] ?? 0),
            'waitlist'   => (int) ($row['waitlist'] ?? 0),
            'checked_in' => (int) ($row['checked_in'] ?? 0),
            'total'      => (int) ($row['total'] ?? 0),
        ];
    }

    /**
     * @param array{name:string,email:string,status:string,checked_in_at?:?string,created_at?:string,updated_at?:string} $data
     */
    public function create(int $eventId, array $data): int
    {
        $now = $data['updated_at'] ?? date('Y-m-d H:i:s');
        $statement = $this->pdo->prepare(
            'INSERT INTO attendees (event_id, name, email, status, checked_in_at, created_at, updated_at)
             VALUES (:event_id, :name, :email, :status, :checked_in_at, :created_at, :updated_at)'
        );
        $statement->execute([
            'event_id'      => $eventId,
            'name'          => $data['name'],
            'email'         => strtolower($data['email']),
            'status'        => $data['status'],
            'checked_in_at' => $data['checked_in_at'] ?? null,
            'created_at'    => $data['created_at'] ?? $now,
            'updated_at'    => $now,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateResponse(int $attendeeId, string $name, string $email, string $status, ?string $updatedAt = null): void
    {
        $updatedAt = $updatedAt ?? date('Y-m-d H:i:s');

        // A guest who is no longer confirmed loses any door check-in.
        $sql = $status === 'yes'
            ? 'UPDATE attendees SET name = :name, email = :email, status = :status, updated_at = :updated_at WHERE id = :id'
            : 'UPDATE attendees SET name = :name, email = :email, status = :status, checked_in_at = NULL, updated_at = :updated_at WHERE id = :id';

        $this->pdo->prepare($sql)->execute([
            'name'       => $name,
            'email'      => strtolower($email),
            'status'     => $status,
            'updated_at' => $updatedAt,
            'id'         => $attendeeId,
        ]);
    }

    public function setStatus(int $attendeeId, string $status, ?string $updatedAt = null): void
    {
        $updatedAt = $updatedAt ?? date('Y-m-d H:i:s');

        $sql = $status === 'yes'
            ? 'UPDATE attendees SET status = :status, updated_at = :updated_at WHERE id = :id'
            : 'UPDATE attendees SET status = :status, checked_in_at = NULL, updated_at = :updated_at WHERE id = :id';

        $this->pdo->prepare($sql)->execute([
            'status'     => $status,
            'updated_at' => $updatedAt,
            'id'         => $attendeeId,
        ]);
    }

    public function setCheckedIn(int $attendeeId, ?string $checkedInAt, ?string $updatedAt = null): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE attendees SET checked_in_at = :checked_in_at, updated_at = :updated_at WHERE id = :id'
        );
        $statement->execute([
            'checked_in_at' => $checkedInAt,
            'updated_at'    => $updatedAt ?? date('Y-m-d H:i:s'),
            'id'            => $attendeeId,
        ]);
    }

    /** Earliest waitlisted guest, i.e. the front of the queue. @return array<string,mixed>|null */
    public function nextWaitlisted(int $eventId): ?array
    {
        $statement = $this->pdo->prepare(
            "SELECT * FROM attendees
              WHERE event_id = :event_id AND status = 'waitlist'
              ORDER BY created_at ASC, id ASC
              LIMIT 1"
        );
        $statement->execute(['event_id' => $eventId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    /** 1-based position in the waitlist queue, or null when not waitlisted. */
    public function waitlistPosition(int $eventId, int $attendeeId): ?int
    {
        $attendee = $this->find($eventId, $attendeeId);
        if ($attendee === null || $attendee['status'] !== 'waitlist') {
            return null;
        }
        $statement = $this->pdo->prepare(
            "SELECT COUNT(*) FROM attendees
              WHERE event_id = :event_id
                AND status = 'waitlist'
                AND (created_at < :created_at OR (created_at = :created_at AND id <= :id))"
        );
        $statement->execute([
            'event_id'   => $eventId,
            'created_at' => $attendee['created_at'],
            'id'         => (int) $attendee['id'],
        ]);

        return max(1, (int) $statement->fetchColumn());
    }
}
