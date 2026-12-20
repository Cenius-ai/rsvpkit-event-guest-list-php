<?php

declare(strict_types=1);

/**
 * Organiser-facing attendee mutations: response status changes and door
 * check-in. Both the JSON API and the no-JS form posts run through the same
 * capacity-aware service.
 */
final class AttendeeController
{
    public function __construct(private RsvpService $rsvp)
    {
    }

    /**
     * PATCH /api/events/{eventId}/attendees/{attendeeId}
     * Body: {"status": "yes|maybe|no|waitlist"} and/or {"checked_in": true|false}
     */
    public function update(string $eventId, string $attendeeId): void
    {
        $user = require_api_user();
        require_csrf();

        $event = event_or_404((int) $eventId, (int) $user['id']);
        $body = request_body();
        $status = $body['status'] ?? null;
        $checkedIn = $body['checked_in'] ?? null;

        if ($status === null && $checkedIn === null) {
            json_response(['ok' => false, 'error' => 'Send a status or a checked_in flag.'], 422);
        }

        try {
            if ($status !== null) {
                [$normalised, $error] = Validation::response($status);
                if ($error !== null) {
                    json_response(['ok' => false, 'error' => $error, 'fields' => (object) ['status' => $error]], 422);
                }
                $result = $this->rsvp->setStatus($event, (int) $attendeeId, $normalised);
                $this->respond($event, $result, 'Response updated.');
            }

            if ($checkedIn !== null) {
                $flag = $this->toBool($checkedIn);
                if ($flag === null) {
                    json_response(['ok' => false, 'error' => 'checked_in must be true or false.'], 422);
                }
                $result = $this->rsvp->setCheckedIn($event, (int) $attendeeId, $flag);
                $this->respond($event, $result, $flag ? 'Guest checked in.' : 'Check-in cleared.');
            }
        } catch (RsvpNotFoundException $error) {
            json_response(['ok' => false, 'error' => $error->getMessage()], 404);
        } catch (RsvpCapacityException $error) {
            json_response(['ok' => false, 'error' => $error->getMessage()], 422);
        }
    }

    /** POST /events/{id}/attendees/{attendeeId}/status — form fallback. */
    public function updateStatusPage(string $eventId, string $attendeeId): void
    {
        $user = require_page_user();
        require_csrf();
        $event = event_or_404((int) $eventId, (int) $user['id']);

        $filter = $this->normaliseFilter($_POST['return_status'] ?? null);
        $target = '?status=' . $filter . '#guests';
        [$status, $error] = Validation::response($_POST['status'] ?? '');

        if ($error !== null) {
            flash('error', $error);
            redirect('/events/' . $event['id'] . $target);
        }

        try {
            $result = $this->rsvp->setStatus($event, (int) $attendeeId, $status);
            flash('success', 'Response updated to "' . status_label($status) . '".');
            if ($result['promoted'] !== null) {
                flash(
                    'info',
                    'A spot opened up: ' . $result['promoted']['name'] . ' was promoted from the waitlist to confirmed.'
                );
            }
        } catch (RsvpNotFoundException $error) {
            flash('error', $error->getMessage());
        } catch (RsvpCapacityException $error) {
            flash('error', $error->getMessage());
        }

        redirect('/events/' . $event['id'] . $target);
    }

    /** POST /events/{id}/attendees/{attendeeId}/checkin — form fallback. */
    public function checkInPage(string $eventId, string $attendeeId): void
    {
        $user = require_page_user();
        require_csrf();
        $event = event_or_404((int) $eventId, (int) $user['id']);

        $checkedIn = $this->toBool($_POST['checked_in'] ?? null) ?? true;

        try {
            $this->rsvp->setCheckedIn($event, (int) $attendeeId, $checkedIn);
            flash('success', $checkedIn ? 'Guest checked in.' : 'Check-in cleared.');
        } catch (RsvpNotFoundException | RsvpCapacityException $error) {
            flash('error', $error->getMessage());
        }

        redirect('/events/' . $event['id'] . '/checkin');
    }

    /** @param array<string,mixed> $result */
    private function respond(array $event, array $result, string $message): never
    {
        json_response([
            'ok'   => true,
            'data' => [
                'attendee'          => attendee_payload($result['attendee'], $result['waitlist_position'] ?? null),
                'counts'            => array_map('intval', $result['counts']),
                'event'             => event_payload(array_merge($event, ['counts' => $result['counts']])),
                'promoted'          => ($result['promoted'] ?? null) === null ? null : attendee_payload($result['promoted']),
                'message'           => $message,
            ],
        ]);
    }

    private function toBool(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value)) {
            return $value === 1;
        }
        if (is_string($value)) {
            return match (strtolower(trim($value))) {
                '1', 'true', 'yes', 'on'  => true,
                '0', 'false', 'no', 'off' => false,
                default                   => null,
            };
        }

        return null;
    }

    private function normaliseFilter(mixed $filter): string
    {
        return in_array($filter, ['yes', 'maybe', 'no', 'waitlist'], true) ? (string) $filter : 'all';
    }
}
