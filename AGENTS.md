# LAGDA — Agent Guide

## Stack
- Laravel 12 + Breeze (Blade + Tailwind v3 + Alpine.js v3 + Vite)
- MySQL for dev, SQLite for testing (via phpunit.xml)
- Database-driven sessions, cache, and queue

## Quick start
```
composer run setup
```
Runs: `composer install` → (keeps existing `.env` — warns if missing) → `migrate` → `storage:link` → `guest_slots` seed → `npm install` → `npm run build`.

> **IMPORTANT — do NOT regenerate the app key.** Existing QR codes (vehicle + guest) are encrypted with the current `APP_KEY`. Copying `.env.example` or running `php artisan key:generate` will make every stored QR code undecryptable. Always reuse the original `.env` file (shared with groupmates) so the `APP_KEY` stays the same.

## Dev server
```
composer run dev
```
Runs concurrently: `php artisan serve`, `queue:listen`, `pail`, `npm run dev` (Vite).

## Testing
```
composer run test
```
Runs `php artisan config:clear` then `php artisan test` (Pest). Feature tests use `RefreshDatabase` + SQLite in-memory automatically.

Single test: `php artisan test --filter "test name"`

## Commands
- `php artisan migrate` — run migrations
- `npm run build` — Vite production build
- `npm run dev` — Vite dev (already part of `composer run dev`)

## Git conventions
- **Always `git pull` before `git push`** — no exceptions, on every push.
- Standard flow: `git pull` → verify/build → `git commit` → `git push`.
- If the pull brings in new commits, re-verify your change is still intact before committing.
- Never force push, and never amend or rebase other people's commits (shared repo with groupmates).
- Only stage the files you actually changed — check `git status` before `git add`.

## Key routes (`routes/`)
- `web.php` — main routes (welcome, dashboard, profile, admin-login, setup)
- `auth.php` — Breeze auth routes (login, register, password reset, email verification, logout)
- `console.php` — Artisan commands

## Custom code
- `app/Http/Controllers/SetupController.php` — first-time setup flow (password, photo upload via `student_photos`, department)
- `database/migrations/2026_06_19_100250_add_setup_fields_to_users_table.php` — adds `department`, `photo`, `setup_completed` to `users`
- `resources/views/auth/admin_login.blade.php` — separate admin login view
- `resources/views/auth/first_time_setup.blade.php` — setup form (photo upload, department select: CICS/CABE/CEAS/CTHBM)
- `User` model has `$fillable`: name, email, password (department/photo/setup_completed are NOT fillable — set directly)

## Config conventions
- `.env` uses `DB_CONNECTION=mysql` with database `lagda_2026`
- `.env.example` defaults to `sqlite` — only copy when creating fresh project
- **Never** copy `.env.example` over an existing `.env` and **never** run `php artisan key:generate` — the `APP_KEY` must stay the same or all existing QR codes break
- Photo storage: `student_photos` on `public` disk

## Testing conventions
- Pest (`it()`, `test()` functions), not PHPUnit classes
- Feature tests use `RefreshDatabase` trait via `Pest.php`
- `tests/Feature/` for integration tests, `tests/Unit/` for unit tests
