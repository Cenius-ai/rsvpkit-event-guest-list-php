<?php
/** @var string $email */
/** @var string|null $error */
/** @var array<string,string> $fieldErrors */
$fieldErrors = $fieldErrors ?? [];
$error = $error ?? null;
$email = $email ?? '';
$next = isset($_GET['next']) && is_string($_GET['next']) ? $_GET['next'] : '';
$emailError = $fieldErrors['email'] ?? '';
$passwordError = $fieldErrors['password'] ?? '';
?>
<div class="auth-grid">
    <section class="auth-card" aria-labelledby="login-heading">
        <div class="auth-brand">
            <a class="brand" href="/">
                <span class="prompt" aria-hidden="true">&gt;</span>
                <span class="brand-name">rsvpkit</span>
            </a>
            <span class="chip-label">Organizer</span>
        </div>

        <h1 class="auth-title" id="login-heading">Sign in<span class="cursor" aria-hidden="true"></span></h1>
        <p class="lede">One desk for your guest list: RSVPs, the waitlist and the door.</p>

        <form id="login-form" class="form" method="post" action="/login" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div class="field<?= $emailError !== '' ? ' has-error' : '' ?>">
                <label class="label" for="email">Email or username</label>
                <input class="input" id="email" name="email" type="text" inputmode="email"
                       autocomplete="username" autocapitalize="none" spellcheck="false"
                       value="<?= e($email) ?>" required
                       aria-describedby="email-error"
                       <?= $emailError !== '' ? 'aria-invalid="true"' : '' ?>>
                <p class="field-error" id="email-error" role="alert"<?= $emailError === '' ? ' hidden' : '' ?>><?= e($emailError) ?></p>
            </div>

            <div class="field<?= $passwordError !== '' ? ' has-error' : '' ?>">
                <label class="label" for="password">Password</label>
                <div class="input-group">
                    <input class="input" id="password" name="password" type="password"
                           autocomplete="current-password" required
                           aria-describedby="password-error"
                           <?= $passwordError !== '' ? 'aria-invalid="true"' : '' ?>>
                    <button type="button" class="btn btn-secondary btn-toggle" data-toggle-password
                            aria-controls="password" aria-pressed="false">Show</button>
                </div>
                <p class="field-error" id="password-error" role="alert"<?= $passwordError === '' ? ' hidden' : '' ?>><?= e($passwordError) ?></p>
            </div>

            <p class="form-error" id="login-error" role="alert"<?= $error === null ? ' hidden' : '' ?>><?= e($error ?? '') ?></p>

            <button type="submit" class="btn btn-primary btn-block" id="login-submit">
                <span class="btn-label">Sign in</span>
            </button>
        </form>

        <div class="demo-card">
            <div class="demo-head">
                <span class="chip-label">Demo account</span>
                <button type="button" class="btn btn-secondary btn-sm" data-fill-demo>Fill demo credentials</button>
            </div>
            <p class="demo-hint">Demo: cenius@cenius.ai / cenius</p>
            <dl class="demo-kv">
                <div><dt>Email</dt><dd class="mono">cenius@cenius.ai</dd></div>
                <div><dt>Password</dt><dd class="mono">cenius</dd></div>
            </dl>
        </div>
    </section>

    <aside class="auth-side" aria-label="What Rsvpkit does">
        <pre class="terminal" aria-hidden="true">$ rsvpkit --help
┌ public rsvp ────────────────┐
│ yes / no / maybe, no login  │
│ overflow → waitlist queue   │
│ door list for the event day │
└─────────────────────────────┘
&gt; share      one link per event
&gt; waitlist   queue, auto-promoted</pre>
        <ul class="feature-list">
            <li><strong>One link per event.</strong> Guests RSVP without an account — no invitations to send.</li>
            <li><strong>Capacity is enforced.</strong> A yes at a full event joins an ordered waitlist.</li>
            <li><strong>Spots refill themselves.</strong> When a confirmed guest drops out, the queue moves up.</li>
        </ul>
        <p class="auth-note">Organizer pages need a session. Public RSVP links never do.</p>
    </aside>
</div>
