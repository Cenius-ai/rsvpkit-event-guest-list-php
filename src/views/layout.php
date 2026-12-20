<?php
/** @var string $content */
/** @var string $title */
/** @var string $active */
/** @var array<string,mixed>|null $authUser */
/** @var list<array<string,mixed>> $navEvents */
$flashes = take_flashes();
?>
<!doctype html>
<html lang="en">
<head>
    <?php require __DIR__ . '/partials/head.php'; ?>
</head>
<body class="app-body">
<a class="skip-link" href="#main">Skip to content</a>
<div class="shell">
    <?php require __DIR__ . '/partials/rail.php'; ?>
    <div class="workspace">
        <?php require __DIR__ . '/partials/flashes.php'; ?>
        <main id="main" class="main">
            <?= $content ?>
        </main>
        <footer class="foot">
            <span class="mono">rsvpkit</span>
            <span class="foot-sep" aria-hidden="true">·</span>
            <span>Local-first RSVP desk for small events</span>
            <span class="foot-sep" aria-hidden="true">·</span>
            <span class="mono">php <?= e(PHP_VERSION) ?> / sqlite</span>
        </footer>
    </div>
</div>
<?php require __DIR__ . '/partials/dialog.php'; ?>
</body>
</html>
