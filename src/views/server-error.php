<?php
/** @var string $title */
/** @var string $message */
$message = $message ?? 'Something broke while handling that request. The error was logged — reload the page to try again.';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Something broke') ?> · Rsvpkit</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="public-body">
<header class="public-bar">
    <a class="brand" href="/">
        <span class="prompt" aria-hidden="true">&gt;</span>
        <span class="brand-name">rsvpkit</span>
    </a>
    <span class="chip-label">Error</span>
</header>
<main id="main" class="public-main">
    <article class="rsvp-card notice-card">
        <p class="chip-label">500</p>
        <h1 class="rsvp-title"><?= e($title ?? 'Something broke') ?></h1>
        <p class="rsvp-desc"><?= e($message) ?></p>
        <a class="btn btn-secondary" href="/">Reload Rsvpkit</a>
    </article>
</main>
<footer class="public-foot">
    <span>Guest list by <span class="mono">rsvpkit</span></span>
</footer>
</body>
</html>
