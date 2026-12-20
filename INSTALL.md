# Installing Rsvpkit

Rsvpkit is plain PHP with **zero package dependencies** — there is nothing to
download from a package registry, no lockfile, and no frontend build. Setup is a
schema migration plus the demo seed.

## Prerequisites

Install these on the machine once (they are system prerequisites, not project
dependencies):

- **PHP 8.0 or newer** (`php -v`)
- The **`pdo_sqlite`** PHP extension (`php -m | grep pdo_sqlite`)
- A writable `storage/` directory inside the project

That is all: no Composer, no Node, no database server. SQLite ships with PHP.

## 1. Install (checks, schema, seed)

```bash
sh install.sh
```

The script verifies the PHP version and `pdo_sqlite`, creates `storage/` if needed,
copies `.env.example` to `.env` when missing, applies `src/schema.sql` and seeds the
demo organizer plus eight events with 138 guests. It is safe to re-run — rows are
matched on their natural keys — and it **exits without starting the server**.

If you prefer to run the steps yourself:

```bash
mkdir -p storage
php src/seed.php        # creates the schema and seeds demo data
```

## 2. Seed demo data (also included in step 1)

```bash
php src/seed.php
```

Idempotent and non-interactive. On a fresh database it inserts:

- organizer `cenius@cenius.ai` (username `cenius`, password `cenius`, bcrypt-hashed)
- `Foundry Rooftop Launch Night` — today, 26 confirmed, 6 already checked in
- `Spring Portfolio Review` — in 6 days, exactly at capacity with 4 waitlisted
- `Saturday Ceramics Workshop` — in 13 days, mixed responses
- `Winter Wrap Party` — 21 days ago, 28 guests checked in
- `Members' Listening Session` — in 30 days, a quiet new event
- `Print Fair Zine Swap` — in 3 days, 14 confirmed
- `Neighbourhood Clean-up` — in 20 days, 7 confirmed
- `Studio Planning Day` — 7 days ago, 3 guests checked in

The same seed runs automatically on the first HTTP request if the database is empty,
so a bare server boot is never blank.

## 3. Run in development

```bash
php -S 0.0.0.0:8000 -t public
```

or, honouring `$PORT`:

```bash
PORT=8000 sh start.sh
```

Open <http://localhost:8000> → redirects to `/login`. Sign in with
`cenius@cenius.ai` / `cenius` (the login card shows the same credentials and has a
fill button).

## 4. Test

```bash
php tests/run.php
```

Uses an isolated temporary SQLite database, needs no network access, prints a
pass/fail summary and exits non-zero on failure.

## Troubleshooting

| Symptom | Fix |
| --- | --- |
| `error: the pdo_sqlite PHP extension is required` | Install the PHP SQLite extension for your PHP build (e.g. `php-sqlite3` / `php-pdo-sqlite` package on your distro). |
| `Database unavailable` page | Make sure `storage/` exists and is writable by the user running PHP. |
| Port already in use | Start on another port: `PORT=8080 sh start.sh`. |
| Blank page after login | Check the PHP error log; sessions need a writable system temp dir. |

## Deploying

Serve `public/` as the document root behind TLS (any PHP-capable web server works;
`public/index.php` is the only front controller). Delete the demo event data and
create your own organizer before exposing the app publicly.
