<?php

declare(strict_types=1);

/**
 * JSON shapes shared by the API and the server-rendered views. Organiser
 * payloads include ownership-free event fields only; public payloads omit
 * everything an organiser owns.
 */

/** @return array<string,mixed> */
function event_payload(array $event): array
{
    $capacity = capacity_state($event);

    return [
        'id'             => (int) $event['id'],
        'title'          => (string) $event['title'],
        'slug'           => (string) $event['slug'],
        'description'    => $event['description'],
        'venue'          => (string) $event['venue'],
        'event_date'     => (string) $event['event_date'],
        'date_display'   => format_event_date((string) $event['event_date']),
        'relative_day'   => relative_day((string) $event['event_date']),
        'capacity'       => (int) $event['capacity'],
        'counts'         => array_map('intval', $event['counts']),
        'remaining'      => $capacity['remaining'],
        'percent'        => $capacity['percent'],
        'is_full'        => $capacity['is_full'],
        'is_past'        => is_past_event((string) $event['event_date']),
        'public_path'    => public_event_path((string) $event['slug']),
        'public_url'     => public_event_url((string) $event['slug']),
        'created_at'     => (string) $event['created_at'],
        'updated_at'     => (string) $event['updated_at'],
    ];
}

/** @return array<string,mixed> */
function public_event_payload(array $event): array
{
    $capacity = capacity_state($event);

    return [
        'title'       => (string) $event['title'],
        'slug'        => (string) $event['slug'],
        'description' => $event['description'],
        'venue'       => (string) $event['venue'],
        'event_date'  => (string) $event['event_date'],
        'date_display'=> format_event_date((string) $event['event_date']),
        'relative_day'=> relative_day((string) $event['event_date']),
        'capacity'    => (int) $event['capacity'],
        'counts'      => [
            'yes'      => (int) $event['counts']['yes'],
            'maybe'    => (int) $event['counts']['maybe'],
            'no'       => (int) $event['counts']['no'],
            'waitlist' => (int) $event['counts']['waitlist'],
        ],
        'remaining'   => $capacity['remaining'],
        'percent'     => $capacity['percent'],
        'is_full'     => $capacity['is_full'],
        'is_past'     => is_past_event((string) $event['event_date']),
    ];
}

/** @return array<string,mixed> */
function attendee_payload(array $attendee, ?int $waitlistPosition = null): array
{
    return [
        'id'                => (int) $attendee['id'],
        'name'              => (string) $attendee['name'],
        'email'             => (string) $attendee['email'],
        'status'            => (string) $attendee['status'],
        'status_label'      => status_label((string) $attendee['status']),
        'checked_in'        => $attendee['checked_in_at'] !== null,
        'checked_in_at'     => $attendee['checked_in_at'],
        'waitlist_position' => $waitlistPosition,
        'created_at'        => (string) $attendee['created_at'],
        'updated_at'        => (string) $attendee['updated_at'],
    ];
}

