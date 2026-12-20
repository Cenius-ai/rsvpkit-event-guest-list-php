<?php
/** @var string $message */
?>
<header class="page-head">
    <div class="page-head-text">
        <p class="eyebrow"><span class="prompt" aria-hidden="true">&gt;</span> 404</p>
        <h1 class="page-title">Page not found<span class="cursor" aria-hidden="true"></span></h1>
        <p class="lede"><?= e($message) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="/dashboard">Back to dashboard</a>
    </div>
</header>
<div class="empty-state">
    <p class="empty-title">Nothing here</p>
    <p class="empty-body">Check the link, or pick one of your events from the rail.</p>
    <a class="btn btn-primary" href="/events/new"><?= icon('plus') ?> New event</a>
</div>
