# Using Rsvpkit

A walkthrough of every flow in the app, written against the seeded demo data.

## 1. Sign in

Open <http://localhost:8000>. `/` redirects to `/login`.

- The card shows **Demo: cenius@cenius.ai / cenius** and a **Fill demo credentials**
  button; the password has a show/hide toggle.
- Submitting with empty fields shows inline messages and sends no request.
- While the request is in flight the button is disabled and reads "Signing in…".
- A wrong password produces one generic message ("That email or password doesn't
  match an organizer account.") — it never says which field was wrong.
- On success you land on `/dashboard` with the organizer's events.

## 2. The dashboard

- Five KPI cells: events, confirmed, waitlist, checked in, maybe.
- **Upcoming** events are listed soonest-first, **Past** events most-recent-first.
- Every row shows the venue, date, a capacity meter with `confirmed/capacity`, chips
  for going / waitlist / checked-in, and its actions: **Manage**, **Door**, **Public**.
- With zero events the screen shows "Create your first event" with a CTA.
- If the event query fails, an error banner with a **Retry** link replaces the list.

## 3. Create an event

1. **New event** in the rail (or the dashboard CTA) → `/events/new`.
2. Fill title, venue, date/time and capacity; the description is optional.
3. Submit. Invalid values show inline errors at the field and keep everything you
   typed. A double submit is guarded — exactly one event is created.
4. On success you land on the event page, where the generated public RSVP link is
   shown with a Copy button. The event also appears on the dashboard.
5. **Edit** reopens the same form prefilled; changes are reflected on refresh.
6. **Delete** asks for confirmation in a dialog, then removes the event and all of
   its guest rows; the public link starts returning the friendly not-found page.

## 4. Share the public link and RSVP

Open the event's **Public** link (for the seeded demo:
`/e/spring-portfolio-review`, `/e/foundry-rooftop-launch-night`, …) in a private
window — no login is needed and no organizer controls are visible.

1. Enter a name and email, choose **Yes / Maybe / Can't make it**, submit.
2. The page reloads to a confirmation state showing your response, the confirmed
   count and — if the event is full — your waitlist position.
3. Submit again with the same email and a different answer: the earlier response is
   updated, no duplicate guest is created.
4. `Spring Portfolio Review` is seeded at capacity (12/12). A new **yes** there is
   accepted as a waitlist entry at position 5.

## 5. Manage guests

Open an event → **Manage** (`/events/{id}`).

- The stat strip shows confirmed/capacity, maybe, no, waitlist and checked-in.
- Filter tabs (All / Yes / Maybe / No / Waitlist) are real URLs
  (`?status=waitlist`) with live counts, and each tab has its own empty state.
- Each guest row has four response buttons. Changing a confirmed **yes** to **no**
  immediately promotes the earliest waitlisted guest; a banner and a live-region
  announcement name the promoted guest, and the counts update in place.
- Trying to set a waitlisted guest to **yes** while the event is full is refused
  inline: "The event is full — there is no confirmed spot left…" and the guest stays
  queued.
- Demoting a confirmed guest clears their door check-in.

## 6. Work the door

**Door** (`/events/{id}/checkin`) shows only confirmed **yes** guests.

- `Checked in X / Confirmed Y` counts sit above the list.
- Search filters by name or email as you type; press `/` from anywhere to jump to
  the search box. A no-match state offers **Clear search**.
- Tap **Check in** on a guest: the row turns green, the button becomes
  "Checked in", the timestamp appears, and the counters update. Reload the page —
  the state is still there. Tapping again undoes it.
- The seeded launch-night event has six guests already checked in, and the past
  winter party has 28, so the counts are meaningful immediately.

## 7. Log out

**Log out** in the rail destroys the server-side session and returns to `/login`.
Protected pages then redirect to `/login` and come back to the page you asked for
after signing in.

## Keyboard and accessibility notes

- All controls are real buttons, links and labelled inputs; focus is always visible.
- `/` focuses the door search; the delete dialog is a native `<dialog>` (Escape or
  **Keep it** cancels).
- Destructive actions require confirmation; error messages are announced with
  `role="alert"` and status changes use an `aria-live` region.
- Layout reflows to a single column on phones, with 44px tap targets and no
  horizontal page scrolling.

## Without JavaScript

Every form still works: login, event create/edit/delete, guest response changes,
door check-in and public RSVP all post to PHP routes and redirect. JavaScript only
adds inline validation, busy states, the confirm dialog and in-place updates.
