<?php
/** @var array<string,mixed> $event */
$cap = capacity_state($event);
$counts = $event['counts'];
$isPast = is_past_event((string) $event['event_date']);
$timestamp = strtotime((string) $event['event_date']);
?>
<article class="event-row<?= $isPast ? ' is-past' : '' ?>">
    <div class="event-main">
        <h3 class="event-title">
            <a href="/events/<?= (int) $event['id'] ?>"><?= e($event['title']) ?></a>
        </h3>
        <p class="event-meta">
            <span class="event-venue"><?= e($event['venue']) ?></span>
            <span class="meta-dot" aria-hidden="true">·</span>
            <time datetime="<?= e($timestamp === false ? '' : date('c', $timestamp)) ?>"><?= e(format_event_date((string) $event['event_date'])) ?></time>
            <span class="chip <?= $isPast ? 'chip-neutral' : 'chip-live' ?>"><?= e(relative_day((string) $event['event_date'])) ?></span>
        </p>
    </div>
    <div class="event-cap">
        <progress class="meter" max="<?= $cap['capacity'] ?>" value="<?= $cap['yes'] ?>"><?= $cap['yes'] ?> of <?= $cap['capacity'] ?> confirmed</progress>
        <p class="event-cap-label"><span class="mono"><?= $cap['yes'] ?>/<?= $cap['capacity'] ?></span> confirmed</p>
    </div>
    <div class="event-counts">
        <span class="chip chip-yes"><?= $counts['yes'] ?> going</span>
        <span class="chip chip-waitlist"><?= $counts['waitlist'] ?> waitlist</span>
        <span class="chip chip-checked"><?= $counts['checked_in'] ?> checked in</span>
    </div>
    <div class="event-actions">
        <a class="btn btn-secondary btn-sm" href="/events/<?= (int) $event['id'] ?>">Manage</a>
        <a class="btn btn-ghost btn-sm" href="/events/<?= (int) $event['id'] ?>/checkin"><?= icon('door') ?> Door</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(public_event_path((string) $event['slug'])) ?>" target="_blank" rel="noopener"><?= icon('link') ?> Public</a>
    </div>
</article>
