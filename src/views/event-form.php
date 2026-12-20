<?php
/** @var string $mode */
/** @var array<string,string> $values */
/** @var array<string,string> $errors */
/** @var array<string,mixed>|null $event */
$isEdit = $mode === 'edit';
$action = $isEdit ? '/events/' . (int) $event['id'] : '/events';
$shareUrl = $isEdit ? public_event_url((string) $event['slug']) : '';
$errorFor = static fn (string $field): string => $errors[$field] ?? '';
$invalid = static fn (string $field): string => ($errors[$field] ?? '') !== '' ? ' aria-invalid="true"' : '';
?>
<header class="page-head">
    <div class="page-head-text">
        <p class="eyebrow">
            <a class="crumb" href="/dashboard">dashboard</a>
            <span aria-hidden="true">/</span>
            <?php if ($isEdit): ?>
                <a class="crumb" href="/events/<?= (int) $event['id'] ?>">event</a>
                <span aria-hidden="true">/</span> edit
            <?php else: ?>
                new event
            <?php endif; ?>
        </p>
        <h1 class="page-title"><?= $isEdit ? 'Edit event' : 'New event' ?><span class="cursor" aria-hidden="true"></span></h1>
        <p class="lede">Title, venue, date and capacity. Capacity gates confirmed yes responses — overflow joins the waitlist.</p>
    </div>
</header>

<div class="split">
    <form id="event-form" class="card form" method="post" action="<?= e($action) ?>" novalidate
          data-event-form data-mode="<?= $isEdit ? 'edit' : 'create' ?>"
          data-endpoint="<?= $isEdit ? '/api/events/' . (int) $event['id'] : '/api/events' ?>">
        <?= csrf_field() ?>

        <div class="field<?= $errorFor('title') !== '' ? ' has-error' : '' ?>">
            <label class="label" for="title">Event title</label>
            <input class="input" id="title" name="title" type="text" maxlength="120" required
                   value="<?= e($values['title']) ?>" autocomplete="off"
                   aria-describedby="title-hint title-error"<?= $invalid('title') ?>>
            <p class="hint" id="title-hint">Shown on the public RSVP page and in your dashboard.</p>
            <p class="field-error" id="title-error" role="alert"<?= $errorFor('title') === '' ? ' hidden' : '' ?>><?= e($errorFor('title')) ?></p>
        </div>

        <div class="field<?= $errorFor('venue') !== '' ? ' has-error' : '' ?>">
            <label class="label" for="venue">Venue</label>
            <input class="input" id="venue" name="venue" type="text" maxlength="160" required
                   value="<?= e($values['venue']) ?>" autocomplete="off"
                   aria-describedby="venue-hint venue-error"<?= $invalid('venue') ?>>
            <p class="hint" id="venue-hint">Room, building and street — guests see this on the RSVP page.</p>
            <p class="field-error" id="venue-error" role="alert"<?= $errorFor('venue') === '' ? ' hidden' : '' ?>><?= e($errorFor('venue')) ?></p>
        </div>

        <div class="field-row">
            <div class="field<?= $errorFor('event_date') !== '' ? ' has-error' : '' ?>">
                <label class="label" for="event_date">Date and time</label>
                <input class="input" id="event_date" name="event_date" type="datetime-local" required
                       value="<?= e($values['event_date']) ?>"
                       aria-describedby="event-date-error"<?= $invalid('event_date') ?>>
                <p class="field-error" id="event-date-error" role="alert"<?= $errorFor('event_date') === '' ? ' hidden' : '' ?>><?= e($errorFor('event_date')) ?></p>
            </div>

            <div class="field<?= $errorFor('capacity') !== '' ? ' has-error' : '' ?>">
                <label class="label" for="capacity">Capacity</label>
                <input class="input" id="capacity" name="capacity" type="number" min="1" max="100000" step="1"
                       inputmode="numeric" required value="<?= e($values['capacity']) ?>"
                       aria-describedby="capacity-hint capacity-error"<?= $invalid('capacity') ?>>
                <p class="hint" id="capacity-hint">Confirmed yes responses stop at this number.</p>
                <p class="field-error" id="capacity-error" role="alert"<?= $errorFor('capacity') === '' ? ' hidden' : '' ?>><?= e($errorFor('capacity')) ?></p>
            </div>
        </div>

        <div class="field<?= $errorFor('description') !== '' ? ' has-error' : '' ?>">
            <label class="label" for="description">Description <span class="label-optional">(optional)</span></label>
            <textarea class="input textarea" id="description" name="description" rows="4" maxlength="2000"
                      aria-describedby="description-hint description-error"<?= $invalid('description') ?>><?= e($values['description']) ?></textarea>
            <p class="hint" id="description-hint">What guests should know: doors time, dress code, what to bring.</p>
            <p class="field-error" id="description-error" role="alert"<?= $errorFor('description') === '' ? ' hidden' : '' ?>><?= e($errorFor('description')) ?></p>
        </div>

        <p class="form-error" id="event-form-error" role="alert" hidden></p>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary" id="event-submit">
                <span class="btn-label"><?= $isEdit ? 'Save changes' : 'Create event' ?></span>
            </button>
            <a class="btn btn-ghost" href="<?= $isEdit ? '/events/' . (int) $event['id'] : '/dashboard' ?>">Cancel</a>
        </div>
    </form>

    <aside class="split-side" aria-label="Event notes">
        <?php if ($isEdit): ?>
            <section class="card card-tight">
                <p class="chip-label">Public RSVP link</p>
                <p class="hint">Already live. Guests can RSVP while you edit — nothing to re-send.</p>
                <input class="input mono" id="share-url" type="text" readonly value="<?= e($shareUrl) ?>" aria-label="Public RSVP link">
                <div class="button-row">
                    <button class="btn btn-secondary btn-sm" type="button" data-copy-target="share-url"><?= icon('copy') ?><span class="btn-label">Copy link</span></button>
                    <a class="btn btn-ghost btn-sm" href="<?= e(public_event_path((string) $event['slug'])) ?>" target="_blank" rel="noopener"><?= icon('link') ?> Open</a>
                </div>
            </section>
            <section class="card card-tight">
                <p class="chip-label">On the day</p>
                <p class="hint">The door list only shows confirmed yes guests, with one tap to check someone in.</p>
                <a class="btn btn-secondary btn-sm btn-block" href="/events/<?= (int) $event['id'] ?>/checkin"><?= icon('door') ?> Open door list</a>
            </section>
        <?php else: ?>
            <section class="card card-tight">
                <p class="chip-label">How it works</p>
                <ol class="steps">
                    <li><span class="step-num mono">01</span> Save the event — a public RSVP link is generated.</li>
                    <li><span class="step-num mono">02</span> Share the link; guests answer yes, no or maybe without an account.</li>
                    <li><span class="step-num mono">03</span> Yes responses fill capacity, then the waitlist queues the rest.</li>
                    <li><span class="step-num mono">04</span> On the day, work the door list and check guests in.</li>
                </ol>
            </section>
            <section class="card card-tight">
                <p class="chip-label">Capacity rules</p>
                <p class="hint">Maybe and no responses never consume a spot. Dropping a confirmed yes automatically promotes the earliest waitlisted guest.</p>
            </section>
        <?php endif; ?>
    </aside>
</div>
