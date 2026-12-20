<?php
/** @var string $content */
/** @var string $title */
?>
<!doctype html>
<html lang="en">
<head>
    <?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body class="public-body">
<a class="skip-link" href="#main">Skip to content</a>
<header class="public-bar">
    <a class="brand" href="/">
        <span class="prompt" aria-hidden="true">&gt;</span>
        <span class="brand-name">rsvpkit</span>
    </a>
    <span class="chip-label">Public RSVP</span>
</header>
<main id="main" class="public-main">
    <?= $content ?>
</main>
<footer class="public-foot">
    <span>Guest list by <span class="mono">rsvpkit</span> — no account needed to RSVP.</span>
</footer>
</body>
</html>
