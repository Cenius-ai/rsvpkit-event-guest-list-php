<?php

declare(strict_types=1);

/**
 * Server-rendered organiser screens: dashboard, event form, event detail and
 * the door check-in list. All data is loaded with the organiser's user id.
 */
final class PageController
{
    private const FILTERS = ['yes', 'maybe', 'no', 'waitlist'];

    /** GET /dashboard */
    public function dashboard(): void
    {
        $user = require_page_user();
        $events = [];
        $loadError = null;

        try {
            $events = App::$events->allForUser((int) $user['id']);
        } catch (Throwable $error) {
            error_log('[rsvpkit] dashboard load failed: ' . $error->getMessage());
            $loadError = 'We could not load your events. Retry, and check the server log if it keeps happening.';
        }

        $totals = ['events' => count($events), 'confirmed' => 0, 'waitlist' => 0, 'checked_in' => 0, 'maybe' => 0];
        $upcoming = [];
        $past = [];
        foreach ($events as $event) {
            $totals['confirmed'] += (int) $event['counts']['yes'];
            $totals['waitlist'] += (int) $event['counts']['waitlist'];
            $totals['checked_in'] += (int) $event['counts']['checked_in'];
            $totals['maybe'] += (int) $event['counts']['maybe'];
            if (is_past_event((string) $event['event_date'])) {
                $past[] = $event;
            } else {
                $upcoming[] = $event;
            }
        }

        render_page('dashboard', [
            'title'     => 'Dashboard',
            'active'    => 'dashboard',
            'user'      => $user,
            'events'    => $events,
            'upcoming'  => $upcoming,
            'past'      => $past,
            'totals'    => $totals,
            'loadError' => $loadError,
        ]);
    }

    /** GET /events/new */
    public function createForm(): void
    {
        require_page_user();

        render_page('event-form', [
            'title'  => 'New event',
            'active' => 'new-event',
            'mode'   => 'create',
            'event'  => null,
            'values' => [
                'title'       => '',
                'venue'       => '',
                'event_date'  => date('Y-m-d\TH:i', strtotime('tomorrow 19:00')),
                'capacity'    => '30',
                'description' => '',
            ],
            'errors' => [],
        ]);
    }

    /** GET /events/{id}/edit */
    public function editForm(string $id): void
    {
        $user = require_page_user();
        $event = event_or_404((int) $id, (int) $user['id']);

        render_page('event-form', [
            'title'         => 'Edit ' . $event['title'],
            'active'        => 'events',
            'activeEventId' => (int) $event['id'],
            'mode'          => 'edit',
            'event'  => $event,
            'values' => [
                'title'       => (string) $event['title'],
                'venue'       => (string) $event['venue'],
                'event_date'  => datetime_local_value((string) $event['event_date']),
                'capacity'    => (string) $event['capacity'],
                'description' => (string) ($event['description'] ?? ''),
            ],
            'errors' => [],
        ]);
    }

    /** GET /events/{id} */
    public function eventShow(string $id): void
    {
        $user = require_page_user();
        $event = event_or_404((int) $id, (int) $user['id']);

        $requested = $_GET['status'] ?? 'all';
        $filter = is_string($requested) && in_array($requested, self::FILTERS, true) ? $requested : 'all';

        $attendees = App::$attendees->forEvent((int) $event['id'], $filter === 'all' ? null : $filter);
        $rows = [];
        foreach ($attendees as $attendee) {
            $position = $attendee['status'] === 'waitlist'
                ? App::$attendees->waitlistPosition((int) $event['id'], (int) $attendee['id'])
                : null;
            $attendee['waitlist_position'] = $position;
            $rows[] = $attendee;
        }

        render_page('event-detail', [
            'title'     => (string) $event['title'],
            'active'        => 'events',
            'activeEventId' => (int) $event['id'],
            'event'         => $event,
            'attendees' => $rows,
            'filter'    => $filter,
            'shareUrl'  => public_event_url((string) $event['slug']),
        ]);
    }

    /** GET /events/{id}/checkin */
    public function checkin(string $id): void
    {
        $user = require_page_user();
        $event = event_or_404((int) $id, (int) $user['id']);

        $guests = App::$attendees->confirmed((int) $event['id']);
        $counts = App::$attendees->counts((int) $event['id']);
        $checkedIn = 0;
        foreach ($guests as $guest) {
            if ($guest['checked_in_at'] !== null) {
                $checkedIn++;
            }
        }

        render_page('checkin', [
            'title'         => 'Door check-in · ' . $event['title'],
            'active'        => 'events',
            'activeEventId' => (int) $event['id'],
            'event'         => $event,
            'guests'        => $guests,
            'counts'        => $counts,
            'checkedInCount'=> $checkedIn,
        ]);
    }
}
