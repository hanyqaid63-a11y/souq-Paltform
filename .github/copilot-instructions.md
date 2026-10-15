# Project instructions

Souq Platform is an Arabic-first marketplace community built with PHP 8.3+, Laravel 13.17, MySQL, and PHPUnit 12; the supervisor UI uses Filament 5. The frontend uses Vite 8, Tailwind CSS 4, vanilla JavaScript, and locally bundled Cairo fonts. Public pages are Arabic RTL. The `/supervisor` panel is English LTR and uses a separate `admins` table, `admin` guard, and `souq_admin_session` cookie; never mix supervisor and public-user authentication. Never touch Filament unless explicitly asked.

## Hard rules
- Keep public UI Arabic/RTL and supervisor UI English/LTR.
- Post images must remain private (`posts_private`) and be served through the authorization-checked `/post-images/{postImage}` route; only published images are public. Do not expose private files through `/storage`.
- Keep CSRF protection on contact and other POST actions. Never render a WhatsApp number into HTML; contact flows record the click server-side and redirect. Authors may see aggregate click counts only, never clicker identities.
- Do not put PII in application/debug logs. Access-log records are the intentional, restricted exception; do not expand their data collection or visibility.
- Do not edit `.env`, commit secrets, or add dependencies without asking.

## Conventions
- Keep controllers thin. Put transactional/domain operations in `app/Actions/`; reusable validation, normalization, storage, and privacy helpers belong in `app/Support/`.
- Put request validation in `app/Http/Requests/` Form Requests and authorization in `app/Policies/` or explicit `Gate` checks. Recheck authorization and mutable eligibility inside Actions when needed; use transactions/locks for race-sensitive writes.
- Follow existing Laravel naming: singular model names, descriptive action class names and `handle()` methods, controller resource methods, explicit types, and localized UI messages.
- Read tunables with `config('souq.<group>.<key>')`; define defaults in `config/souq.php`, not `.env`. Use `Africa/Cairo` for calendar-day limits and “today” metrics.

## Frontend and workflow
- Keep the Cairo font and Vite entry points (`resources/css/app.css`, `resources/js/app.js`). Use CSS logical properties for direction-aware spacing/alignment; avoid physical left/right assumptions. Use vanilla JS and existing patterns.
- Make minimal, scoped changes and preserve Arabic/LTR field exceptions as needed. Ask before expanding scope or touching unrelated areas.
- Run `php artisan test` and `npm run build` after code changes; keep tests green. Do not run migrations casually or change schema without scoped tests.
