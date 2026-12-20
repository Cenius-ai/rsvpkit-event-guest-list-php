<?php
/** @var array<string,mixed> $event */
/** @var list<array<string,mixed>> $guests */
/** @var array<string,int> $counts */
/** @var int $checkedInCount */
$eventId = (int) $event['id'];
$slug = (string) $event['slug'];
$isPast = is_past_event((string) $event['event_date']);
?>
<header class="page-head">
    <div class="page-head-text">
        <p class="eyebrow">
            <a class="crumb" href="/dashboard">dashboard</a>
            <span aria-hidden="true">/</span>
            <a class="crumb" href="/events/<?= $eventId ?>"><?= e($event['title']) ?></a>
            <span aria-hidden="true">/</span> door
        </p>
        <h1 class="page-title">Door check-in<span class="cursor" aria-hidden="true"></span></h1>
        <p class="lede">
            <?= e($event['venue']) ?>
            <span class="meta-dot" aria-hidden="true">·</span>
            <?= e(format_event_date((string) $event['event_date'])) ?>
            <span class="chip <?= $isPast ? 'chip-neutral' : 'chip-live' ?>"><?= e(relative_day((string) $event['event_date'])) ?></span>
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="/events/<?= $eventId ?>#guests"><?= icon('users') ?> Guest list</a>
    </div>
</header>

<section class="door-bar" aria-label="Door controls">
    <div class="door-counts">
        <div class="door-count">
            <p class="stat-label">Checked in</p>
            <p class="stat-value mono" data-checked-count><?= (int) $checkedInCount ?></p>
        </div>
        <p class="door-sep mono" aria-hidden="true">/</p>
        <div class="door-count">
            <p class="stat-label">Confirmed</p>
            <p class="stat-value mono" data-confirmed-count><?= (int) $counts['yes'] ?></p>
        </div>
    </div>
    <div class="field search-field">
        <label class="label" for="guest-search">Search the door list</label>
        <div class="input-group">
            <input class="input" id="guest-search" type="search" autocomplete="off"
                   placeholder="Name or email" data-guest-search
                   aria-describedby="search-hint">
            <kbd class="kbd" aria-hidden="true">/</kbd>
        </div>
        <p class="hint" id="search-hint">Type to filter the list. Press <kbd class="kbd">/</kbd> from anywhere to jump here.</p>
    </div>
</section>

<?php if ($guests === []): ?>
    <div class="empty-state">
        <p class="empty-title">No confirmed guests yet</p>
        <p class="empty-body">Only yes responses appear at the door. Share the public link to collect some.</p>
        <a class="btn btn-secondary" href="<?= e(public_event_path($slug)) ?>" target="_blank" rel="noopener"><?= icon('link') ?> Open public link</a>
    </div>
<?php else: ?>
    <p class="sr-only" aria-live="polite" data-live-status></p>
    <p class="list-count" data-search-count><?= count($guests) ?> confirmed guest<?= count($guests) === 1 ? '' : 's' ?> on the door list</p>

    <ul class="door-list">
        <?php foreach ($guests as $guest): ?>
            <?php
            $attendeeId = (int) $guest['id'];
            $isCheckedIn = $guest['checked_in_at'] !== null;
            $searchText = mb_strtolower((string) $guest['name'] . ' ' . (string) $guest['email']);
            ?>
            <li class="door-row<?= $isCheckedIn ? ' is-checked' : '' ?>" data-guest-row data-search="<?= e($searchText) ?>">
                <div class="guest-cell">
                    <span class="monogram" aria-hidden="true"><?= e(initials((string) $guest['name'])) ?></span>
                    <div class="guest-text">
                        <p class="guest-name"><?= e($guest['name']) ?></p>
                        <p class="guest-email mono"><?= e($guest['email']) ?></p>
                    </div>
                </div>
                <p class="door-time mono" data-checked-time><?= $isCheckedIn ? 'in at ' . e(format_event_time((string) $guest['checked_in_at'])) : 'not arrived' ?></p>
                <form class="checkin-form" method="post"
                      action="/events/<?= $eventId ?>/attendees/<?= $attendeeId ?>/checkin"
                      data-checkin-form
                      data-patch-url="/api/events/<?= $eventId ?>/attendees/<?= $attendeeId ?>"
                      data-checked="<?= $isCheckedIn ? '1' : '0' ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="checked_in" value="<?= $isCheckedIn ? '0' : '1' ?>">
                    <button type="submit" class="btn btn-check<?= $isCheckedIn ? ' is-checked' : '' ?>"
                            aria-pressed="<?= $isCheckedIn ? 'true' : 'false' ?>">
                        <?= icon('check') ?><span class="btn-label"><?= $isCheckedIn ? 'Checked in' : 'Check in' ?></span>
                    </button>
                </form>
                <p class="row-error" role="alert" hidden></p>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="empty-state" data-search-empty hidden>
        <p class="empty-title">No guests match that search</p>
        <p class="empty-body" data-search-empty-text>Try another name or part of an email address.</p>
        <button class="btn btn-secondary" type="button" data-clear-search>Clear search</button>
    </div>
<?php endif; ?>
