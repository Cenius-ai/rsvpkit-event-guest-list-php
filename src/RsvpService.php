<?php

declare(strict_types=1);

/**
 * The heart of the product: RSVP writes, capacity enforcement and waitlist
 * auto-promotion. Every mutation runs inside one immediate transaction so two
 * simultaneous yes responses can never push an event past capacity.
 */
final class RsvpService
{
    public function __construct(
        private PDO $pdo,
        private EventRepository $events,
        private AttendeeRepository $attendees
    ) {
    }

    /**
     * Public RSVP: create or update the row for this email, apply capacity and
     * waitlist rules, then promote the queue if a confirmed spot was released.
     *
     * @param array<string,mixed> $event
     * @return array<string,mixed>
     */
    public function rsvp(array $event, string $name, string $email, string $response): array
    {
        $eventId = (int) $event['id'];
        $capacity = (int) $event['capacity'];
        $email = strtolower($email);

        return $this->transaction(function () use ($eventId, $capacity, $name, $email, $response): array {
            $now = date('Y-m-d H:i:s');
            $existing = $this->attendees->findByEmail($eventId, $email);
            $counts = $this->attendees->counts($eventId);

            $status = $response;
            if ($response === 'yes') {
                $confirmedWithoutMe = $counts['yes'] - ($existing !== null && $existing['status'] === 'yes' ? 1 : 0);
                if ($confirmedWithoutMe >= $capacity) {
                    $status = 'waitlist';
                }
            }

            if ($existing !== null) {
                $attendeeId = (int) $existing['id'];
                $this->attendees->updateResponse($attendeeId, $name, $email, $status, $now);
                $released = $existing['status'] === 'yes' && $status !== 'yes';
            } else {
                $attendeeId = $this->attendees->create($eventId, [
                    'name'       => $name,
                    'email'      => $email,
                    'status'     => $status,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $released = false;
            }

            $promoted = $released ? $this->promoteWaitlist($eventId, $now) : null;

            $attendee = $this->attendees->find($eventId, $attendeeId);
            if ($attendee === null) {
                throw new RuntimeException('Attendee disappeared during RSVP write.');
            }

            // The released-spot promotion may have promoted this very guest.
            $outcome = match ($attendee['status']) {
                'yes'      => 'confirmed',
                'waitlist' => 'waitlisted',
                'maybe'    => 'maybe',
                default    => 'declined',
            };

            return [
                'attendee'         => $attendee,
                'counts'           => $this->attendees->counts($eventId),
                'outcome'          => $outcome,
                'waitlist_position'=> $this->attendees->waitlistPosition($eventId, $attendeeId),
                'promoted'         => $promoted,
                'released_spot'    => $released,
            ];
        });
    }

    /**
     * Organiser status change. Setting a guest to yes is refused when the event
     * is full; demoting a confirmed yes auto-promotes the queue front.
     *
     * @return array<string,mixed>
     * @throws RsvpCapacityException when the event cannot accept another yes
     */
    public function setStatus(array $event, int $attendeeId, string $status): array
    {
        $eventId = (int) $event['id'];
        $capacity = (int) $event['capacity'];

        return $this->transaction(function () use ($eventId, $capacity, $attendeeId, $status): array {
            $now = date('Y-m-d H:i:s');
            $attendee = $this->attendees->find($eventId, $attendeeId);
            if ($attendee === null) {
                throw new RsvpNotFoundException('That guest is not on this event.');
            }

            $counts = $this->attendees->counts($eventId);
            if ($status === 'yes' && $attendee['status'] !== 'yes') {
                if ($counts['yes'] >= $capacity) {
                    throw new RsvpCapacityException('The event is full — there is no confirmed spot left. Free one by moving a confirmed guest to no.');
                }
            }

            $wasYes = $attendee['status'] === 'yes';
            $this->attendees->setStatus($attendeeId, $status, $now);
            $promoted = $wasYes && $status !== 'yes' ? $this->promoteWaitlist($eventId, $now) : null;

            $updated = $this->attendees->find($eventId, $attendeeId);
            if ($updated === null) {
                throw new RuntimeException('Attendee disappeared during status update.');
            }

            return [
                'attendee'          => $updated,
                'counts'            => $this->attendees->counts($eventId),
                'promoted'          => $promoted,
                'waitlist_position' => $this->attendees->waitlistPosition($eventId, $attendeeId),
            ];
        });
    }

    /**
     * Door check-in. Only confirmed guests can be checked in; un-confirmed rows
     * are rejected rather than silently written.
     *
     * @return array<string,mixed>
     */
    public function setCheckedIn(array $event, int $attendeeId, bool $checkedIn): array
    {
        $eventId = (int) $event['id'];

        return $this->transaction(function () use ($eventId, $attendeeId, $checkedIn): array {
            $attendee = $this->attendees->find($eventId, $attendeeId);
            if ($attendee === null) {
                throw new RsvpNotFoundException('That guest is not on this event.');
            }
            if ($attendee['status'] !== 'yes') {
                throw new RsvpCapacityException('Only confirmed guests can be checked in at the door.');
            }

            $now = date('Y-m-d H:i:s');
            $this->attendees->setCheckedIn($attendeeId, $checkedIn ? $now : null, $now);
            $updated = $this->attendees->find($eventId, $attendeeId);
            if ($updated === null) {
                throw new RuntimeException('Attendee disappeared during check-in.');
            }

            return [
                'attendee' => $updated,
                'counts'   => $this->attendees->counts($eventId),
            ];
        });
    }

    /**
     * Promote the earliest waitlisted guest to yes while capacity allows.
     *
     * @return array<string,mixed>|null the promoted attendee, if any
     */
    private function promoteWaitlist(int $eventId, string $now): ?array
    {
        $event = $this->pdo->prepare('SELECT capacity FROM events WHERE id = :id');
        $event->execute(['id' => $eventId]);
        $capacity = (int) $event->fetchColumn();

        $promoted = null;
        while (true) {
            $counts = $this->attendees->counts($eventId);
            if ($counts['yes'] >= $capacity) {
                break;
            }
            $next = $this->attendees->nextWaitlisted($eventId);
            if ($next === null) {
                break;
            }
            $this->attendees->setStatus((int) $next['id'], 'yes', $now);
            $promoted = $this->attendees->find($eventId, (int) $next['id']);
        }

        return $promoted;
    }

    /**
     * @template T
     * @param callable():T $work
     * @return T
     */
    private function transaction(callable $work)
    {
        // BEGIN IMMEDIATE takes the write lock up front so two simultaneous
        // capacity decisions cannot interleave.
        $this->pdo->query('BEGIN IMMEDIATE');
        try {
            $result = $work();
            $this->pdo->query('COMMIT');

            return $result;
        } catch (Throwable $error) {
            try {
                $this->pdo->query('ROLLBACK');
            } catch (Throwable $rollbackFailure) {
                // SQLite may have already rolled the transaction back itself.
                error_log('[rsvpkit] rollback failed: ' . $rollbackFailure->getMessage());
            }
            throw $error;
        }
    }
}

final class RsvpCapacityException extends RuntimeException
{
}

final class RsvpNotFoundException extends RuntimeException
{
}
