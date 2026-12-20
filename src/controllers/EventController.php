<?php

declare(strict_types=1);

/**
 * Event CRUD for the JSON API and the server-rendered form pages. Every query
 * is scoped to the signed-in organiser.
 */
final class EventController
{
    public function __construct(private EventRepository $events)
    {
    }

    /** GET /api/events */
    public function index(): void
    {
        $user = require_api_user();
        $events = $this->events->allForUser((int) $user['id']);
        header('Cache-Control: no-store');
        json_response([
            'ok'   => true,
            'data' => ['events' => array_map('event_payload', $events)],
        ]);
    }

    /** POST /api/events */
    public function store(): void
    {
        $user = require_api_user();
        require_csrf();

        [$values, $errors] = Validation::event(request_body());
        if ($errors !== []) {
            json_response(['ok' => false, 'error' => 'Check the highlighted fields.', 'fields' => (object) $errors], 422);
        }

        $event = $this->events->create((int) $user['id'], $values);
        json_response([
            'ok'   => true,
            'data' => [
                'event'    => event_payload($event),
                'redirect' => '/events/' . $event['id'],
            ],
        ], 201);
    }

    /** GET /api/events/{id} */
    public function show(string $id): void
    {
        $user = require_api_user();
        $event = event_or_404((int) $id, (int) $user['id']);
        header('Cache-Control: no-store');
        json_response(['ok' => true, 'data' => $this->detail($event)]);
    }

    /** PUT /api/events/{id} */
    public function update(string $id): void
    {
        $user = require_api_user();
        require_csrf();

        $event = event_or_404((int) $id, (int) $user['id']);
        [$values, $errors] = Validation::event(request_body());
        if ($errors !== []) {
            json_response(['ok' => false, 'error' => 'Check the highlighted fields.', 'fields' => (object) $errors], 422);
        }

        $updated = $this->events->update((int) $event['id'], (int) $user['id'], $values);
        if ($updated === null) {
            render_not_found('That event no longer exists.');
        }

        json_response(['ok' => true, 'data' => ['event' => event_payload($updated)]]);
    }

    /** DELETE /api/events/{id} */
    public function destroy(string $id): void
    {
        $user = require_api_user();
        require_csrf();

        $event = event_or_404((int) $id, (int) $user['id']);
        $this->events->delete((int) $event['id'], (int) $user['id']);

        json_response(['ok' => true, 'data' => ['deleted' => (int) $event['id'], 'redirect' => '/dashboard']]);
    }

    /** POST /events — form fallback for the create page. */
    public function storePage(): void
    {
        $user = require_page_user();
        require_csrf();

        [$values, $errors] = Validation::event($_POST);
        if ($errors !== []) {
            http_response_code(422);
            render_page('event-form', [
                'title'  => 'New event',
                'mode'   => 'create',
                'values' => $this->formValues($values),
                'errors' => $errors,
                'event'  => null,
            ]);
            return;
        }

        $event = $this->events->create((int) $user['id'], $values);
        flash('success', 'Event created. Share the public link to start collecting RSVPs.');
        redirect('/events/' . $event['id']);
    }

    /** POST /events/{id} — form fallback for the edit page. */
    public function updatePage(string $id): void
    {
        $user = require_page_user();
        require_csrf();

        $event = event_or_404((int) $id, (int) $user['id']);
        [$values, $errors] = Validation::event($_POST);
        if ($errors !== []) {
            http_response_code(422);
            render_page('event-form', [
                'title'         => 'Edit event',
                'active'        => 'events',
                'activeEventId' => (int) $event['id'],
                'mode'          => 'edit',
                'values'        => $this->formValues($values),
                'errors'        => $errors,
                'event'         => $event,
            ]);
            return;
        }

        $updated = $this->events->update((int) $event['id'], (int) $user['id'], $values);
        if ($updated === null) {
            render_not_found('That event no longer exists.');
        }

        flash('success', 'Event updated.');
        redirect('/events/' . $event['id']);
    }

    /** POST /events/{id}/delete — form fallback for the delete confirmation. */
    public function destroyPage(string $id): void
    {
        $user = require_page_user();
        require_csrf();

        $event = event_or_404((int) $id, (int) $user['id']);
        $this->events->delete((int) $event['id'], (int) $user['id']);

        flash('success', 'Event "' . $event['title'] . '" and its guest list were deleted.');
        redirect('/dashboard');
    }

    /**
     * @param array<string,mixed> $values
     * @return array<string,string>
     */
    private function formValues(array $values): array
    {
        return [
            'title'       => (string) ($values['title'] ?? ''),
            'venue'       => (string) ($values['venue'] ?? ''),
            'event_date'  => datetime_local_value((string) ($values['event_date'] ?? '')),
            'capacity'    => (string) ($values['capacity'] ?? ''),
            'description' => (string) ($values['description'] ?? ''),
        ];
    }

    /** @return array<string,mixed> */
    private function detail(array $event): array
    {
        $attendees = App::$attendees->forEvent((int) $event['id']);
        $rows = [];
        foreach ($attendees as $attendee) {
            $position = $attendee['status'] === 'waitlist'
                ? App::$attendees->waitlistPosition((int) $event['id'], (int) $attendee['id'])
                : null;
            $rows[] = attendee_payload($attendee, $position);
        }

        return [
            'event'     => event_payload($event),
            'attendees' => $rows,
        ];
    }
}
