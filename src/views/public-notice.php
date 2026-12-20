<?php
/** @var string $heading */
/** @var string $message */
/** @var string|null $actionHref */
/** @var string|null $actionLabel */
$actionHref = $actionHref ?? null;
$actionLabel = $actionLabel ?? null;
?>
<article class="rsvp-card notice-card">
    <p class="chip-label">Rsvpkit</p>
    <h1 class="rsvp-title"><?= e($heading) ?></h1>
    <p class="rsvp-desc"><?= e($message) ?></p>
    <?php if ($actionHref !== null && $actionLabel !== null): ?>
        <a class="btn btn-secondary" href="<?= e($actionHref) ?>"><?= e($actionLabel) ?></a>
    <?php endif; ?>
</article>
