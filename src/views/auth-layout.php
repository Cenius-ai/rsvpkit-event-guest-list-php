<?php
/** @var string $content */
/** @var string $title */
?>
<!doctype html>
<html lang="en">
<head>
    <?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body class="auth-body">
<a class="skip-link" href="#main">Skip to content</a>
<main id="main" class="auth-main">
    <?= $content ?>
</main>
<footer class="auth-foot">
    <span class="mono">rsvpkit</span>
    <span class="foot-sep" aria-hidden="true">·</span>
    <span>Event guest list · RSVPs, waitlist, door check-in</span>
</footer>
</body>
</html>
