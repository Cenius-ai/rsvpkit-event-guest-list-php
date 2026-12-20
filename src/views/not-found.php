<?php
/** @var string $title */
/** @var string $message */
echo render_view('public-layout', [
    'title'   => $title ?? 'Page not found',
    'content' => render_view('public-notice', [
        'heading'     => 'Page not found',
        'message'     => $message,
        'actionHref'  => '/',
        'actionLabel' => 'Back to Rsvpkit',
    ]),
]);
