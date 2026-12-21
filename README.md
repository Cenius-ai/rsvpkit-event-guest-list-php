# Rsvpkit Event Guest List — PHP CRM system reference implementation

**Rsvpkit Event Guest List** gives you two paths: self-host the Apache-2.0-licensed PHP source as your own CRM system, or [open it on cenius.ai](https://cenius.ai/marketplace/p/rsvpkit-event-guest-list?ref=gh&utm_campaign=rsvpkit-event-guest-list-php), describe the changes you want, and receive a new Rsvpkit Event Guest List build with full rebrand rights. Rsvpkit Event Guest List is a plain PHP 8 + SQLite full-stack web app for organizers to create events, share public RSVP links, manage yes/no/maybe responses, waitlist guests at capacity, and check guests in at the door. Everything ships in this repo — no paywall, no hidden features, no separate Rsvpkit Event Guest List download.


[![License: Apache 2.0](https://img.shields.io/badge/License-Apache%202.0-blue.svg)](LICENSE) ![Stack](https://img.shields.io/badge/Stack-PHP-3b82f6) [![Built with cenius.ai](https://img.shields.io/badge/Built%20with-cenius.ai-8b5cf6)](https://cenius.ai)

[![Open in cenius.ai](https://img.shields.io/badge/▶%20Open%20%26%20edit%20in-cenius.ai-8b5cf6?style=for-the-badge)](https://cenius.ai/marketplace/p/rsvpkit-event-guest-list?ref=gh&utm_campaign=rsvpkit-event-guest-list-php)

> **▶ [Open & edit in cenius.ai](https://cenius.ai/marketplace/p/rsvpkit-event-guest-list?ref=gh&utm_campaign=rsvpkit-event-guest-list-php)** — one click to an editable workspace: describe changes in plain English, get an instant preview, one-click deploy and host. Modifications made on the platform come with full rebrand & relicense rights.

_Local clone? See [Quick start](#quick-start) below. cenius.ai is the zero-setup path._

## Demo

![Rsvpkit Event Guest List — CRM system](.github/media/poster.png)

![Rsvpkit Event Guest List demo — CRM system built with PHP](.github/media/hero_flagship.gif)

📽 **[Watch the walkthrough](https://cenius.ai/marketplace/p/rsvpkit-event-guest-list?ref=gh&utm_campaign=rsvpkit-event-guest-list-php)** — plays on cenius.ai · [MP4 file](.github/media/demo.mp4)

## Screenshots

<img src=".github/media/shot-1.png" width="32%" alt="Rsvpkit Event Guest List CRM system screenshot 1"/> <img src=".github/media/shot-2.png" width="32%" alt="Rsvpkit Event Guest List CRM system screenshot 2"/> <img src=".github/media/shot-3.png" width="32%" alt="Rsvpkit Event Guest List CRM system screenshot 3"/>

## Features

- Organizer authentication with demo account
- Event CRUD with venue, date and capacity
- Public shareable RSVP page
- Capacity enforcement and waitlist auto-promotion
- Organizer guest list and response management
- Door check-in list
- Organizer dashboard

## Quick start

```bash
./install.sh   # installs dependencies + seeds demo data
```

See [`INSTALL.md`](INSTALL.md) for full setup and usage instructions.

## Architecture

Folder layout: `public/`, `src/`, `storage/`, `tests/`. `./install.sh` gets you from a fresh clone to a running instance with sample data in a single step. Built in PHP (54 files). Full setup details: [`INSTALL.md`](INSTALL.md).

## Usage guide

A walkthrough of every flow in the app, written against the seeded demo data.

### 1. Sign in

Open <http://localhost:8000>. `/` redirects to `/login`.

- The card shows **Demo: cenius@cenius.ai / cenius** and a **Fill demo credentials**
  button; the password has a show/hide toggle.
- Submitting with empty fields shows inline messages and sends no request.
- While the request is in flight the button is disabled and reads "Signing in…".
- A wrong password produces one generic message ("That email or password doesn't
  match an organizer account.") — it never says which field was wrong.
- On success you land on `/dashboard` with the organizer's events.

### 2. The dashboard

- Five KPI cells: events, confirmed, waitlist, checked in, maybe.
- **Upcoming** events are listed soonest-first, **Past** events most-recent-first.
- Every row shows the venue, date, a capacity meter with `confirmed/capacity`, chips
  for going / waitlist / checked-in, and its actions: **Manage**, **Door**, **Public**.
- With zero events the screen shows "Create your first event" with a CTA.
- If the event query fails, an error banner with a **Retry** link replaces the list.

### 3. Create an event

_Full guide: [`USAGE.md`](USAGE.md)_

## FAQ

### How do I get Rsvpkit Event Guest List running locally?

Pull the repo, run `./install.sh`, and you are up — the script installs packages and pre-seeds the database. [`INSTALL.md`](INSTALL.md) covers any platform-specific tweaks.

### Which framework or language does Rsvpkit Event Guest List use?

Rsvpkit Event Guest List runs on PHP. This repo holds the full production source: you can inspect every part of it before deploying. Highlights include public shareable RSVP page.

### Is it possible to white-label Rsvpkit Event Guest List for a client?

Yes. You can edit the source directly under the MIT license, or [remix it on cenius.ai](https://cenius.ai/marketplace/p/rsvpkit-event-guest-list?ref=gh&utm_campaign=rsvpkit-event-guest-list-php) — the platform route grants full rebrand and relicense rights over your derivative.

### Is it OK to ship Rsvpkit Event Guest List as part of a product?

Yes — it ships under the Apache-2.0 license, which permits commercial use, modification and redistribution. The full text is in [LICENSE](LICENSE).

### What if I want to add features to Rsvpkit Event Guest List without coding?

The easiest route: [visit the project on cenius.ai](https://cenius.ai/marketplace/p/rsvpkit-event-guest-list?ref=gh&utm_campaign=rsvpkit-event-guest-list-php), tell the platform what to change, and collect the updated build. No source-editing needed.

## License & rebranding

Released under the [Apache License 2.0](LICENSE) (© 2026 Cenius AI) — free for personal and commercial use. The Cenius name/logo are trademarks (see NOTICE).

**Need a customized version?** [Remix this app on cenius.ai](https://cenius.ai/marketplace/p/rsvpkit-event-guest-list?ref=gh&utm_campaign=rsvpkit-event-guest-list-php) — modifications made on the platform come with **full rebrand & relicense rights** over your derivative.

## Built with cenius.ai

This entire application — code, design, seeded demo data — was generated on **[cenius.ai](https://cenius.ai)** from a plain-English description.

- 🚀 [Build your own app on cenius.ai](https://cenius.ai)
- 🎛️ [Remix Rsvpkit Event Guest List on the marketplace](https://cenius.ai/marketplace/p/rsvpkit-event-guest-list?ref=gh&utm_campaign=rsvpkit-event-guest-list-php) — open it in a workspace, prompt for changes, and ship your own version.

More open-source apps: [the Cenius-ai catalog](https://github.com/Cenius-ai) · [showcase index](https://github.com/Cenius-ai/showcase)
