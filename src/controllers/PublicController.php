<?php

declare(strict_types=1);

/**
 * Public, account-free RSVP: one shareable page per event plus the JSON API the
 * page talks to. No organiser data (owner, guest list, check-in state) leaks
 * through these responses.
 */
final class PublicController
{
    public function __construct(
        private EventRepository $events,
        private AttendeeRepository $attendees,
        private RsvpService $rsvp
    ) {
    }

    /** GET /e/{slug} */
    public function show(string $slug): void
    {
        $event = $this->events->findBySlug($slug);
        if ($event === null) {
            $this->renderMissingEvent();
        }

        $this->renderRsvpPage($event, [], [
            'name'  => '',
            'email' => '',
            'response' => 'yes',
        ]);
    }

    /** POST /e/{slug} — form fallback for the public RSVP page. */
    public function submitPage(string $slug): void
    {
        $event = $this->events->findBySlug($slug);
        if ($event === null) {
            $this->renderMissingEvent();
        }
        require_csrf();

        [$values, $errors] = $this->validateRsvp($_POST);
        if ($errors !== []) {
            http_response_code(422);
            $this->renderRsvpPage($event, $errors, $values);
            return;
        }

        try {
            $result = $this->rsvp->rsvp($event, $values['name'], $values['email'], $values['response']);
        } catch (Throwable $error) {
            error_log('[rsvpkit] public rsvp failed for ' . $event['slug'] . ': ' . $error->getMessage());
            http_response_code(500);
            $this->renderRsvpPage($event, ['form' => 'Could not save your RSVP just now. Please try again.'], $values);
            return;
        }

        $this->rememberResponse($slug, $values['email']);
        redirect('/e/' . rawurlencode($slug) . '?r=1');
    }

    /** GET /api/public/events/{slug} */
    public function apiShow(string $slug): void
    {
        $event = $this->events->findBySlug($slug);
        if ($event === null) {
            json_response(['ok' => false, 'error' => 'This RSVP link is not valid.'], 404);
        }

        header('Cache-Control: no-store');
        json_response(['ok' => true, 'data' => ['event' => public_event_payload($event)]]);
    }

    /** POST /api/public/events/{slug}/rsvp */
    public function apiRsvp(string $slug): void
    {
        $event = $this->events->findBySlug($slug);
        if ($event === null) {
            json_response(['ok' => false, 'error' => 'This RSVP link is not valid.'], 404);
        }
        require_csrf();

        [$values, $errors] = $this->validateRsvp(request_body());
        if ($errors !== []) {
            json_response([
                'ok'     => false,
                'error'  => 'Check the highlighted fields.',
                'fields' => (object) $errors,
            ], 422);
        }

        try {
            $result = $this->rsvp->rsvp($event, $values['name'], $values['email'], $values['response']);
        } catch (Throwable $error) {
            error_log('[rsvpkit] public rsvp API failed for ' . $event['slug'] . ': ' . $error->getMessage());
            json_response(['ok' => false, 'error' => 'Could not save your RSVP just now. Please try again.'], 500);
        }

        $this->rememberResponse($slug, $values['email']);
        $updatedEvent = $this->events->findBySlug($slug) ?? $event;
        $copy = rsvp_outcome_copy(
            $result['attendee'],
            $result['counts'],
            $result['waitlist_position'],
            $updatedEvent
        );

        json_response([
            'ok'   => true,
            'data' => [
                'outcome'           => $result['outcome'],
                'status'            => $result['attendee']['status'],
                'waitlist_position' => $result['waitlist_position'],
                'counts'            => array_map('intval', $result['counts']),
                'event'             => public_event_payload($updatedEvent),
                'confirmation'      => $copy,
                'redirect'          => '/e/' . rawurlencode($slug) . '?r=1',
                'attendee'          => attendee_payload($result['attendee'], $result['waitlist_position']),
            ],
        ], 201);
    }

    /**
     * @param array<string,string> $errors
     * @param array<string,string> $values
     */
    private function renderRsvpPage(array $event, array $errors, array $values): void
    {
        $confirmation = null;
        $remembered = $_SESSION['rsvp'][$event['slug']] ?? null;

        if (($_GET['r'] ?? '') === '1' && is_string($remembered)) {
            $attendee = $this->attendees->findByEmail((int) $event['id'], $remembered);
            if ($attendee !== null) {
                $counts = $this->attendees->counts((int) $event['id']);
                $position = $attendee['status'] === 'waitlist'
                    ? $this->attendees->waitlistPosition((int) $event['id'], (int) $attendee['id'])
                    : null;
                $confirmation = [
                    'attendee' => attendee_payload($attendee, $position),
                    'counts'   => $counts,
                    'copy'     => rsvp_outcome_copy($attendee, $counts, $position, $event),
                ];
                $values = [
                    'name'     => (string) $attendee['name'],
                    'email'    => (string) $attendee['email'],
                    'response' => $attendee['status'] === 'waitlist' ? 'yes' : (string) $attendee['status'],
                ];
            }
        }

        $event = $this->events->findBySlug($event['slug']) ?? $event;

        render_page('public-rsvp', [
            'title'        => $event['title'] . ' · RSVP',
            'event'        => $event,
            'values'       => $values,
            'errors'       => $errors,
            'confirmation' => $confirmation,
        ], 'public-layout');
    }

    private function renderMissingEvent(): never
    {
        http_response_code(404);
        echo render_view('public-layout', [
            'title'   => 'RSVP link not found',
            'content' => render_view('public-notice', [
                'heading'     => 'This RSVP link is not valid',
                'message'     => 'The link may have been mistyped, or the event was removed by the organizer. Ask for a fresh link and try again.',
                'actionHref'  => '/',
                'actionLabel' => 'Back to Rsvpkit',
            ]),
        ]);
        exit;
    }

    /**
     * @param array<string,mixed> $input
     * @return array{0:array<string,string>,1:array<string,string>}
     */
    private function validateRsvp(array $input): array
    {
        $errors = [];

        [$name, $nameError] = Validation::text($input['name'] ?? '', 'Your name', 2, 120);
        if ($nameError !== null) {
            $errors['name'] = $nameError;
        }

        [$email, $emailError] = Validation::email($input['email'] ?? '');
        if ($emailError !== null) {
            $errors['email'] = $emailError;
        }

        [$response, $responseError] = Validation::response($input['response'] ?? '');
        if ($responseError !== null) {
            $errors['response'] = $responseError;
        }

        return [[
            'name'     => $name,
            'email'    => $email,
            'response' => $response,
        ], $errors];
    }

    private function rememberResponse(string $slug, string $email): void
    {
        $_SESSION['rsvp'] = $_SESSION['rsvp'] ?? [];
        $_SESSION['rsvp'][$slug] = strtolower($email);
    }
}
