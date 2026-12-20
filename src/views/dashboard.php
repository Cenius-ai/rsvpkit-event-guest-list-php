<?php
/** @var array<string,mixed> $user */
/** @var list<array<string,mixed>> $events */
/** @var list<array<string,mixed>> $upcoming */
/** @var list<array<string,mixed>> $past */
/** @var array<string,int> $totals */
/** @var string|null $loadError */
?>
<header class="page-head">
    <div class="page-head-text">
        <p class="eyebrow"><span class="prompt" aria-hidden="true">&gt;</span> workspace / dashboard</p>
        <h1 class="page-title">Guest list<span class="cursor" aria-hidden="true"></span></h1>
        <p class="lede">Signed in as <?= e($user['name']) ?> · <span class="mono"><?= e($user['email']) ?></span></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="/events/new"><?= icon('plus') ?> New event</a>
    </div>
</header>

<?php if ($loadError !== null): ?>
    <div class="alert alert-error" role="alert">
        <span class="alert-mark" aria-hidden="true">!</span>
        <p><?= e($loadError) ?></p>
        <a class="link" href="/dashboard">Retry</a>
    </div>
<?php endif; ?>

<section class="kpi-row" aria-label="Totals">
    <div class="kpi">
        <p class="kpi-label">Events</p>
        <p class="kpi-value mono"><?= (int) $totals['events'] ?></p>
        <p class="kpi-meta"><?= count($upcoming) ?> upcoming · <?= count($past) ?> past</p>
    </div>
    <div class="kpi">
        <p class="kpi-label">Confirmed</p>
        <p class="kpi-value mono"><?= (int) $totals['confirmed'] ?></p>
        <p class="kpi-meta">yes responses across events</p>
    </div>
    <div class="kpi">
        <p class="kpi-label">Waitlist</p>
        <p class="kpi-value mono"><?= (int) $totals['waitlist'] ?></p>
        <p class="kpi-meta">queued for a spot</p>
    </div>
    <div class="kpi">
        <p class="kpi-label">Checked in</p>
        <p class="kpi-value mono"><?= (int) $totals['checked_in'] ?></p>
        <p class="kpi-meta">arrived at the door</p>
    </div>
    <div class="kpi">
        <p class="kpi-label">Maybe</p>
        <p class="kpi-value mono"><?= (int) $totals['maybe'] ?></p>
        <p class="kpi-meta">not holding a spot</p>
    </div>
</section>

<?php if ($events === []): ?>
    <section class="empty-state" aria-labelledby="empty-title">
        <p class="chip-label">Empty</p>
        <h2 class="empty-title" id="empty-title">Create your first event</h2>
        <p class="empty-body">Add a venue, a date and a capacity. You get a public RSVP link the moment it saves.</p>
        <a class="btn btn-primary" href="/events/new"><?= icon('plus') ?> New event</a>
    </section>
<?php else: ?>
    <section class="section" aria-labelledby="upcoming-heading">
        <div class="section-head">
            <h2 class="chip-label" id="upcoming-heading">Upcoming</h2>
            <span class="rule" aria-hidden="true"></span>
            <span class="section-meta mono"><?= count($upcoming) ?> event<?= count($upcoming) === 1 ? '' : 's' ?></span>
        </div>
        <?php if ($upcoming === []): ?>
            <div class="empty-inline">
                <p>No upcoming events. <a class="link" href="/events/new">Create one</a> to start collecting RSVPs.</p>
            </div>
        <?php else: ?>
            <div class="event-list">
                <?php foreach ($upcoming as $event): ?>
                    <?php require __DIR__ . '/partials/event-row.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="section" aria-labelledby="past-heading">
        <div class="section-head">
            <h2 class="chip-label" id="past-heading">Past</h2>
            <span class="rule" aria-hidden="true"></span>
            <span class="section-meta mono"><?= count($past) ?> event<?= count($past) === 1 ? '' : 's' ?></span>
        </div>
        <?php if ($past === []): ?>
            <div class="empty-inline">
                <p>Nothing in the archive yet. Past events move here after their date.</p>
            </div>
        <?php else: ?>
            <div class="event-list">
                <?php foreach ($past as $event): ?>
                    <?php require __DIR__ . '/partials/event-row.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
