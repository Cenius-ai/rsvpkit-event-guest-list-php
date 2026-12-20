<?php
/** @var array<string,mixed> $event */
/** @var list<array<string,mixed>> $attendees */
/** @var string $filter */
/** @var string $shareUrl */
$counts = $event['counts'];
$cap = capacity_state($event);
$eventId = (int) $event['id'];
$slug = (string) $event['slug'];
$isPast = is_past_event((string) $event['event_date']);
$tabs = [
    'all'      => ['label' => 'All', 'count' => $counts['total']],
    'yes'      => ['label' => 'Yes', 'count' => $counts['yes']],
    'maybe'    => ['label' => 'Maybe', 'count' => $counts['maybe']],
    'no'       => ['label' => "No", 'count' => $counts['no']],
    'waitlist' => ['label' => 'Waitlist', 'count' => $counts['waitlist']],
];
?>
<header class="page-head">
    <div class="page-head-text">
        <p class="eyebrow">
            <a class="crumb" href="/dashboard">dashboard</a>
            <span aria-hidden="true">/</span> event
            <span aria-hidden="true">/</span>
            <span class="mono"><?= e($slug) ?></span>
        </p>
        <h1 class="page-title"><?= e($event['title']) ?></h1>
        <p class="lede">
            <?= e($event['venue']) ?>
            <span class="meta-dot" aria-hidden="true">·</span>
            <?= e(format_event_date((string) $event['event_date'])) ?>
            <span class="chip <?= $isPast ? 'chip-neutral' : 'chip-live' ?>"><?= e(relative_day((string) $event['event_date'])) ?></span>
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="/events/<?= $eventId ?>/checkin"><?= icon('door') ?> Door list</a>
        <a class="btn btn-secondary" href="/events/<?= $eventId ?>/edit"><?= icon('pencil') ?> Edit</a>
        <form method="post" action="/events/<?= $eventId ?>/delete"
              data-confirm-form
              data-confirm-title="Delete this event?"
              data-confirm-body="“<?= e($event['title']) ?>” and all <?= (int) $counts['total'] ?> guest responses will be removed. This cannot be undone."
              data-confirm-accept="Delete event">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger"><?= icon('trash') ?> Delete</button>
        </form>
    </div>
</header>

<section class="share-panel" aria-labelledby="share-heading">
    <div class="share-intro">
        <p class="chip-label" id="share-heading">Public RSVP link</p>
        <p class="hint">Guests RSVP from this link with no account. Re-sharing the same link never duplicates anyone.</p>
    </div>
    <div class="share-row">
        <input class="input mono" id="share-url" type="text" readonly value="<?= e($shareUrl) ?>" aria-label="Public RSVP link">
        <button class="btn btn-secondary" type="button" data-copy-target="share-url"><?= icon('copy') ?><span class="btn-label">Copy</span></button>
        <a class="btn btn-ghost" href="<?= e(public_event_path($slug)) ?>" target="_blank" rel="noopener"><?= icon('link') ?> Open</a>
    </div>
</section>

<section class="stat-strip" aria-label="RSVP totals">
    <div class="stat">
        <p class="stat-label">Confirmed</p>
        <p class="stat-value mono"><span data-count="yes"><?= (int) $counts['yes'] ?></span><span class="stat-sub">/<?= (int) $event['capacity'] ?></span></p>
        <p class="stat-meta"><?= $cap['is_full'] ? 'At capacity — waitlist open' : $cap['remaining'] . ' spot' . ($cap['remaining'] === 1 ? '' : 's') . ' left' ?></p>
    </div>
    <div class="stat">
        <p class="stat-label">Maybe</p>
        <p class="stat-value mono" data-count="maybe"><?= (int) $counts['maybe'] ?></p>
        <p class="stat-meta">not holding a spot</p>
    </div>
    <div class="stat">
        <p class="stat-label">No</p>
        <p class="stat-value mono" data-count="no"><?= (int) $counts['no'] ?></p>
        <p class="stat-meta">declined</p>
    </div>
    <div class="stat">
        <p class="stat-label">Waitlist</p>
        <p class="stat-value mono" data-count="waitlist"><?= (int) $counts['waitlist'] ?></p>
        <p class="stat-meta">queue order, oldest first</p>
    </div>
    <div class="stat">
        <p class="stat-label">Checked in</p>
        <p class="stat-value mono" data-count="checked_in"><?= (int) $counts['checked_in'] ?></p>
        <p class="stat-meta">of <?= (int) $counts['yes'] ?> confirmed</p>
    </div>
</section>

<section class="section" id="guests" aria-labelledby="guests-heading">
    <div class="section-head">
        <h2 class="chip-label" id="guests-heading">Guests</h2>
        <span class="rule" aria-hidden="true"></span>
        <span class="section-meta mono" data-shown-count><?= count($attendees) ?> shown</span>
    </div>

    <nav class="tabs" aria-label="Filter guests by response">
        <?php foreach ($tabs as $key => $tab): ?>
            <?php $isActive = $filter === $key; ?>
            <a class="tab<?= $isActive ? ' is-active' : '' ?>"
               href="/events/<?= $eventId ?><?= $key === 'all' ? '' : '?status=' . $key ?>#guests"
               <?= $isActive ? 'aria-current="page"' : '' ?>>
                <?= e($tab['label']) ?> <span class="tab-count mono" data-tab-count="<?= e($key) ?>"><?= (int) $tab['count'] ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?php if ($attendees === []): ?>
        <div class="empty-state">
            <?php if ($filter === 'all'): ?>
                <p class="empty-title">No RSVPs yet</p>
                <p class="empty-body">Share the public link above — the first response appears here immediately.</p>
                <a class="btn btn-secondary" href="<?= e(public_event_path($slug)) ?>" target="_blank" rel="noopener"><?= icon('link') ?> Open public link</a>
            <?php else: ?>
                <p class="empty-title">No <?= e(strtolower(status_label($filter))) ?> guests</p>
                <p class="empty-body">Nobody currently has that response.</p>
                <a class="btn btn-secondary" href="/events/<?= $eventId ?>#guests">Clear filter</a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Guest</th>
                        <th scope="col">Response</th>
                        <th scope="col">Door</th>
                        <th scope="col">Updated</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($attendees as $attendee): ?>
                        <?php
                        $attendeeId = (int) $attendee['id'];
                        $status = (string) $attendee['status'];
                        $isCheckedIn = $attendee['checked_in_at'] !== null;
                        ?>
                        <tr data-guest-row>
                            <td>
                                <div class="guest-cell">
                                    <span class="monogram" aria-hidden="true"><?= e(initials((string) $attendee['name'])) ?></span>
                                    <div class="guest-text">
                                        <p class="guest-name"><?= e($attendee['name']) ?></p>
                                        <p class="guest-email mono"><?= e($attendee['email']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <form class="status-form" method="post"
                                      action="/events/<?= $eventId ?>/attendees/<?= $attendeeId ?>/status"
                                      data-status-form
                                      data-patch-url="/api/events/<?= $eventId ?>/attendees/<?= $attendeeId ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="return_status" value="<?= e($filter) ?>">
                                    <div class="seg" role="group" aria-label="Response for <?= e($attendee['name']) ?>">
                                        <?php foreach (['yes' => 'Yes', 'maybe' => 'Maybe', 'no' => 'No', 'waitlist' => 'Waitlist'] as $value => $label): ?>
                                            <?php $selected = $status === $value; ?>
                                            <button type="submit" name="status" value="<?= $value ?>"
                                                    class="seg-btn<?= $selected ? ' is-active' : '' ?>"
                                                    aria-pressed="<?= $selected ? 'true' : 'false' ?>"><?= $label ?></button>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if ($status === 'waitlist' && $attendee['waitlist_position'] !== null): ?>
                                        <p class="row-meta mono">Waitlist #<?= (int) $attendee['waitlist_position'] ?></p>
                                    <?php endif; ?>
                                    <p class="row-error" role="alert" hidden></p>
                                </form>
                            </td>
                            <td>
                                <?php if ($isCheckedIn): ?>
                                    <span class="chip chip-checked"><?= icon('check') ?> In at <?= e(format_event_time((string) $attendee['checked_in_at'])) ?></span>
                                <?php elseif ($status === 'yes'): ?>
                                    <span class="muted">Not arrived</span>
                                <?php else: ?>
                                    <span class="muted">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="mono cell-muted"><?= e(format_event_day((string) $attendee['updated_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="hint table-foot">Changing a confirmed yes to no automatically promotes the earliest waitlisted guest.</p>
    <?php endif; ?>
</section>
