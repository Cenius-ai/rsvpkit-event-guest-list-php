<?php
/** @var string $active */
/** @var array<string,mixed>|null $authUser */
/** @var list<array<string,mixed>> $navEvents */
$active = $active ?? '';
$authUser = $authUser ?? null;
$navEvents = $navEvents ?? [];
$activeEventId = isset($activeEventId) ? (int) $activeEventId : null;
?>
<aside class="rail" aria-label="Workspace">
    <a class="brand" href="/dashboard">
        <span class="prompt" aria-hidden="true">&gt;</span>
        <span class="brand-name">rsvpkit</span>
        <span class="cursor" aria-hidden="true"></span>
    </a>
    <p class="rail-tag">Event guest list</p>

    <nav class="rail-nav" aria-label="Workspace">
        <p class="chip-label">Workspace</p>
        <a class="rail-link<?= $active === 'dashboard' ? ' is-active' : '' ?>" href="/dashboard"
           <?= $active === 'dashboard' ? 'aria-current="page"' : '' ?>>
            <?= icon('grid') ?> Dashboard
        </a>
        <a class="rail-link<?= $active === 'new-event' ? ' is-active' : '' ?>" href="/events/new"
           <?= $active === 'new-event' ? 'aria-current="page"' : '' ?>>
            <?= icon('plus') ?> New event
        </a>
    </nav>

    <?php if ($navEvents !== []): ?>
        <nav class="rail-nav rail-nav-events" aria-label="Your events">
            <p class="chip-label">Events</p>
            <?php foreach ($navEvents as $navEvent): ?>
                <?php $isCurrent = $activeEventId === (int) $navEvent['id']; ?>
                <a class="rail-link rail-event<?= $isCurrent ? ' is-active' : '' ?>"
                   href="/events/<?= (int) $navEvent['id'] ?>"
                   <?= $isCurrent ? 'aria-current="page"' : '' ?>>
                    <span class="rail-event-title"><?= e($navEvent['title']) ?></span>
                    <span class="rail-event-date"><?= e(format_event_day($navEvent['event_date'])) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if ($authUser !== null): ?>
        <div class="rail-user">
            <p class="chip-label">Signed in</p>
            <div class="rail-user-row">
                <span class="monogram" aria-hidden="true"><?= e(initials((string) $authUser['name'])) ?></span>
                <div class="rail-user-text">
                    <p class="rail-user-name"><?= e($authUser['name']) ?></p>
                    <p class="rail-user-email"><?= e($authUser['email']) ?></p>
                </div>
            </div>
            <form method="post" action="/logout" class="rail-logout">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-ghost btn-sm btn-block">Log out</button>
            </form>
        </div>
    <?php endif; ?>
</aside>
