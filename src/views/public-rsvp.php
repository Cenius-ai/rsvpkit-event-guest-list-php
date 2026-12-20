<?php
/** @var array<string,mixed> $event */
/** @var array<string,string> $values */
/** @var array<string,string> $errors */
/** @var array<string,mixed>|null $confirmation */
$slug = (string) $event['slug'];
$counts = $event['counts'];
$cap = capacity_state(array_merge($event, ['counts' => $counts]));
$errorFor = static fn (string $field): string => $errors[$field] ?? '';
$selected = $values['response'] ?? 'yes';
$choices = [
    'yes'   => ['title' => 'Yes, count me in', 'note' => 'Holds a confirmed spot'],
    'maybe' => ['title' => 'Maybe', 'note' => 'No spot held'],
    'no'    => ['title' => "Can't make it", 'note' => 'Frees a spot for the waitlist'],
];
?>
<article class="rsvp-card" aria-labelledby="rsvp-title">
    <header class="rsvp-head">
        <p class="chip-label">You're invited</p>
        <h1 class="rsvp-title" id="rsvp-title"><?= e($event['title']) ?></h1>
        <p class="rsvp-meta">
            <?= icon('calendar') ?>
            <span><?= e(format_event_date((string) $event['event_date'])) ?></span>
            <span class="meta-dot" aria-hidden="true">·</span>
            <?= icon('users') ?>
            <span><?= e($event['venue']) ?></span>
        </p>
        <?php if (!empty($event['description'])): ?>
            <p class="rsvp-desc"><?= e($event['description']) ?></p>
        <?php endif; ?>
    </header>

    <section class="rsvp-cap" aria-label="Capacity">
        <div class="rsvp-cap-row">
            <span class="mono"><?= (int) $counts['yes'] ?> / <?= (int) $event['capacity'] ?> confirmed</span>
            <span class="muted"><?= $cap['is_full'] ? 'At capacity — new yes responses join the waitlist' : $cap['remaining'] . ' spot' . ($cap['remaining'] === 1 ? '' : 's') . ' left' ?></span>
        </div>
        <progress class="meter meter-lg" max="<?= (int) $event['capacity'] ?>" value="<?= (int) $counts['yes'] ?>"><?= (int) $counts['yes'] ?> of <?= (int) $event['capacity'] ?> confirmed</progress>
        <p class="rsvp-counts">
            <span>Maybe <span class="mono"><?= (int) $counts['maybe'] ?></span></span>
            <span>Waitlist <span class="mono"><?= (int) $counts['waitlist'] ?></span></span>
            <span>Declined <span class="mono"><?= (int) $counts['no'] ?></span></span>
        </p>
    </section>

    <?php if ($confirmation !== null): ?>
        <?php
        $attendee = $confirmation['attendee'];
        $copy = $confirmation['copy'];
        $confirmedCounts = $confirmation['counts'];
        ?>
        <section class="confirmation confirmation-<?= e($copy['tone']) ?>" aria-live="polite">
            <span class="confirmation-mark" aria-hidden="true"><?= icon('check') ?></span>
            <h2 class="confirm-title"><?= e($copy['heading']) ?></h2>
            <p class="confirm-body"><?= e($copy['message']) ?></p>
            <dl class="confirm-kv">
                <div><dt>Name</dt><dd><?= e($attendee['name']) ?></dd></div>
                <div><dt>Email</dt><dd class="mono"><?= e($attendee['email']) ?></dd></div>
                <div><dt>Response</dt><dd><span class="chip <?= e(status_class((string) $attendee['status'])) ?>"><?= e(status_label((string) $attendee['status'])) ?></span></dd></div>
                <?php if ($attendee['waitlist_position'] !== null): ?>
                    <div><dt>Waitlist position</dt><dd class="mono">#<?= (int) $attendee['waitlist_position'] ?></dd></div>
                <?php endif; ?>
                <div><dt>Confirmed</dt><dd class="mono"><?= (int) $confirmedCounts['yes'] ?> / <?= (int) $event['capacity'] ?></dd></div>
            </dl>
            <div class="confirm-actions">
                <a class="btn btn-secondary" href="<?= e(public_event_path($slug)) ?>">Change my response</a>
            </div>
        </section>
    <?php else: ?>
        <form id="rsvp-form" class="form" method="post" action="<?= e(public_event_path($slug)) ?>"
              data-rsvp-form data-slug="<?= e($slug) ?>" novalidate>
            <?= csrf_field() ?>

            <div class="field<?= $errorFor('name') !== '' ? ' has-error' : '' ?>">
                <label class="label" for="name">Your name</label>
                <input class="input" id="name" name="name" type="text" maxlength="120" required
                       autocomplete="name" value="<?= e($values['name']) ?>"
                       aria-describedby="name-error"<?= $errorFor('name') !== '' ? ' aria-invalid="true"' : '' ?>>
                <p class="field-error" id="name-error" role="alert"<?= $errorFor('name') === '' ? ' hidden' : '' ?>><?= e($errorFor('name')) ?></p>
            </div>

            <div class="field<?= $errorFor('email') !== '' ? ' has-error' : '' ?>">
                <label class="label" for="email">Email</label>
                <input class="input" id="email" name="email" type="email" maxlength="254" required
                       inputmode="email" autocapitalize="none" spellcheck="false"
                       autocomplete="email" value="<?= e($values['email']) ?>"
                       aria-describedby="email-hint email-error"<?= $errorFor('email') !== '' ? ' aria-invalid="true"' : '' ?>>
                <p class="hint" id="email-hint">Used only to match your response if you update it.</p>
                <p class="field-error" id="email-error" role="alert"<?= $errorFor('email') === '' ? ' hidden' : '' ?>><?= e($errorFor('email')) ?></p>
            </div>

            <fieldset class="field choice-field">
                <legend class="label">Will you be there?</legend>
                <div class="choice-list">
                    <?php foreach ($choices as $value => $choice): ?>
                        <label class="choice">
                            <input type="radio" name="response" value="<?= e($value) ?>"
                                   <?= $selected === $value ? 'checked' : '' ?>>
                            <span class="choice-body">
                                <span class="choice-title"><?= e($choice['title']) ?></span>
                                <span class="choice-note"><?= e($choice['note']) ?></span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="field-error" id="response-error" role="alert"<?= $errorFor('response') === '' ? ' hidden' : '' ?>><?= e($errorFor('response')) ?></p>
            </fieldset>

            <p class="form-error" id="rsvp-error" role="alert" hidden></p>

            <button type="submit" class="btn btn-primary btn-block" id="rsvp-submit">
                <span class="btn-label">Send RSVP</span>
            </button>
            <p class="hint">Same email? Submitting again updates your earlier response instead of adding a second guest.</p>
        </form>
    <?php endif; ?>
</article>
