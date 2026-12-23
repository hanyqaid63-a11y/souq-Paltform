---
name: souq-platform-project
description: "Use when working in the Souq Platform repository and you need its architecture, directory map, authentication boundaries, privacy constraints, or current HTTP routes. Covers the Laravel application structure and the public, authenticated, and supervisor route map."
---

# Souq Platform Project Map

Use this skill to orient work in this repository. Treat source files and runtime route output as authoritative; this document is a maintained map, not a substitute for checking the implementation.

## Project profile

- Arabic-first marketplace community built with Laravel 13 (`laravel/framework` `^13.17`) and PHP `^8.4`.
- MySQL is the intended production database. PHPUnit 12 is used for tests.
- Public pages are Arabic and RTL. The supervisor panel is English and LTR.
- Frontend assets use Vite 8, Tailwind CSS 4, vanilla JavaScript, and locally bundled Cairo fonts.
- The supervisor UI uses Filament 5.

## Repository layout

### Application code

- `app/Actions/`: transactional and domain operations called by HTTP or supervisor code.
- `app/Enums/`: domain status, action, and governorate enums.
- `app/Filament/`: supervisor panel pages, resources, resource pages, schemas, tables, actions, and widgets. Do not modify Filament unless the user explicitly asks.
- `app/Http/Controllers/`: public HTTP controllers, including `Auth/`.
- `app/Http/Middleware/`: request protections and context, including blocked-user, legal-consent, last-seen, and supervisor locale/session middleware.
- `app/Http/Requests/`: request validation.
- `app/Models/`: Eloquent models for public users, posts, comments, moderation, legal content, advertisements, and separate admins.
- `app/Notifications/`: user-facing moderation, report, and comment notifications.
- `app/Policies/`: authorization policies.
- `app/Providers/`: application service provider and Filament supervisor panel provider.
- `app/Support/`: reusable privacy, logging, image-storage, legal-content, and normalization helpers.

### Other important paths

- `routes/web.php`: public and authenticated web routes; `routes/console.php`: console routes and schedules.
- `bootstrap/`: Laravel application and middleware bootstrap.
- `config/`: application and package configuration. Souq tunables belong in `config/souq.php`, not `.env`.
- `database/migrations/`, `database/factories/`, `database/seeders/`: schema, test factories, and seed data.
- `resources/views/`: Blade pages and components; `resources/css/app.css` and `resources/js/app.js`: Vite entry points.
- `public/`: public web assets, including PWA-related files. Never expose private post uploads here.
- `storage/`: Laravel runtime data and uploads. Post images belong on the private `posts_private` disk; other public media uses configured public storage.
- `lang/`: translations and localization resources.
- `docs/legal/`: default Arabic legal-page documents.
- `tests/Feature/` and `tests/Unit/`: PHPUnit feature and unit tests.
- `vendor/` and `node_modules/`: installed Composer and JavaScript dependencies, not application source.
- `.agents/skills/`: repository-specific agent skills.
- `.claude/`, `.codex/`, `.github/`: tool and repository configuration.

## Architecture and implementation boundaries

- Keep controllers thin. Put multi-step or transactional domain work in `app/Actions/`; put shared helpers in `app/Support/`.
- Validate through Form Requests in `app/Http/Requests/`. Keep authorization in policies or explicit gates and recheck mutable eligibility inside actions where needed.
- Public-user authentication and supervisor authentication are separate. Public accounts use the user guard/table; supervisor accounts use the `admin` guard and `admins` table. The supervisor session cookie is `souq_admin_session`. Never use one guard or identity for the other.
- Keep public UI Arabic/RTL and supervisor UI English/LTR. Preserve deliberate LTR field exceptions and use CSS logical properties for direction-aware styling.
- Keep CSRF enabled for contact and all other POST actions.
- Post images are stored privately on `posts_private` and served through the authorization-checked `/post-images/{postImage}` route. Only images for published posts are public. Do not expose these files through `/storage`.
- Contact actions record the click server-side and redirect. Never render a WhatsApp phone number into HTML. Authors may see aggregate click counts, never clicker identities.
- Do not put PII in application or debug logs. Restricted access-log records are an intentional exception; do not broaden their collection or visibility.
- Use `Africa/Cairo` for calendar-day limits and “today” metrics.
- Do not edit `.env`, add dependencies, or change schema without explicit approval. Do not run migrations casually.

## HTTP route map

This map reflects the current registered app routes. `GET|HEAD` means Laravel serves both GET and HEAD. For the live truth, run:

```sh
php artisan route:list
```

The supervisor panel has Filament-generated routes in addition to the routes explicitly declared in `routes/web.php`.

### Public and guest routes

| Method | URI | Name / purpose |
| --- | --- | --- |
| GET\|HEAD | `/` | `home` |
| GET\|HEAD | `/manifest.webmanifest` | `pwa.manifest` |
| GET\|HEAD | `/terms` | `legal.terms` |
| GET\|HEAD | `/privacy` | `legal.privacy` |
| GET\|HEAD | `/posts/{post}` | `posts.show` |
| GET\|HEAD | `/posts/popular-hashtags` | `posts.hashtags.popular` |
| GET\|HEAD | `/post-images/{postImage}` | `posts.images.show`; authorization checked |
| POST | `/posts/{post}/contact` | `posts.contact`; throttled, CSRF protected |
| POST | `/platform-advertisements/{platformAdvertisement}/contact` | `platform-advertisements.contact`; throttled, CSRF protected |
| GET\|HEAD | `/register` | `register`; guest only |
| POST | `/register` | registration; guest only, throttled |
| GET\|HEAD | `/login` | `login`; guest only |
| POST | `/login` | login submission; guest only, throttled |
| POST | `/logout` | `logout`; authenticated public user |

### Authenticated public-user routes

| Method | URI | Name / purpose |
| --- | --- | --- |
| POST | `/presence/ping` | `presence.ping`; authenticated and throttled |
| GET\|HEAD | `/legal/accept-updated` | `legal.consent.show` |
| POST | `/legal/accept-updated` | `legal.consent.store` |
| GET\|HEAD | `/posts/create` | `posts.create` |
| POST | `/posts` | `posts.store`; throttled |
| GET\|HEAD | `/posts/hashtag-suggestions` | `posts.hashtags.suggestions`; throttled |
| GET\|HEAD | `/posts/{post}/reports/create` | `posts.reports.create` |
| POST | `/posts/{post}/reports` | `posts.reports.store`; authenticated and throttled |
| GET\|HEAD | `/my-posts` | `my-posts` |
| DELETE | `/my-posts/{post}` | `my-posts.destroy` |
| GET\|HEAD | `/profile` | `profile` |
| PUT | `/profile` | `profile.update` |
| PUT | `/profile/password` | `profile.password.update`; throttled |
| POST | `/profile/avatar` | `profile.avatar.store`; throttled |
| DELETE | `/profile/avatar` | `profile.avatar.destroy` |
| POST | `/profile/cover` | `profile.cover.store`; throttled |
| DELETE | `/profile/cover` | `profile.cover.destroy` |
| GET\|HEAD | `/notifications` | `notifications.index` |
| DELETE | `/notifications` | `notifications.destroy` |

### Supervisor routes

The panel is English/LTR and uses the distinct admin guard/session. Filament supplies the login/logout and resource routes; their definitions are in `app/Filament/` and `app/Providers/Filament/SupervisorPanelProvider.php`.

| Method | URI | Route name |
| --- | --- | --- |
| GET\|HEAD | `/supervisor` | `filament.supervisor.pages.dashboard` |
| GET\|HEAD | `/supervisor/login` | `filament.supervisor.auth.login` |
| POST | `/supervisor/logout` | `filament.supervisor.auth.logout` |
| GET\|HEAD | `/supervisor/comments` | `filament.supervisor.resources.comments.index` |
| GET\|HEAD | `/supervisor/comments/{record}` | `filament.supervisor.resources.comments.view` |
| GET\|HEAD | `/supervisor/contact-leads` | `filament.supervisor.resources.contact-leads.index` |
| GET\|HEAD | `/supervisor/content-reports` | `filament.supervisor.resources.content-reports.index` |
| GET\|HEAD | `/supervisor/home-banners` | `filament.supervisor.resources.home-banners.index` |
| GET\|HEAD | `/supervisor/home-banners/create` | `filament.supervisor.resources.home-banners.create` |
| GET\|HEAD | `/supervisor/home-banners/{record}/edit` | `filament.supervisor.resources.home-banners.edit` |
| GET\|HEAD | `/supervisor/legal-pages` | `filament.supervisor.resources.legal-pages.index` |
| GET\|HEAD | `/supervisor/legal-pages/{record}/edit` | `filament.supervisor.resources.legal-pages.edit` |
| GET\|HEAD | `/supervisor/platform-advertisement-performance` | `filament.supervisor.pages.platform-advertisement-performance` |
| GET\|HEAD | `/supervisor/platform-advertisements` | `filament.supervisor.resources.platform-advertisements.index` |
| GET\|HEAD | `/supervisor/platform-advertisements/{record}/edit` | `filament.supervisor.resources.platform-advertisements.edit` |
| GET\|HEAD | `/supervisor/post-images/{postImage}` | `supervisor.posts.images.show`; admin authenticated |
| GET\|HEAD | `/supervisor/posts` | `filament.supervisor.resources.posts.index` |
| GET\|HEAD | `/supervisor/posts/{record}` | `filament.supervisor.resources.posts.view` |
| GET\|HEAD | `/supervisor/site-brandings` | `filament.supervisor.resources.site-brandings.index` |
| GET\|HEAD | `/supervisor/site-brandings/{record}/edit` | `filament.supervisor.resources.site-brandings.edit` |
| GET\|HEAD | `/supervisor/users` | `filament.supervisor.resources.users.index` |
| GET\|HEAD | `/supervisor/users/{record}` | `filament.supervisor.resources.users.view` |
| GET\|HEAD | `/supervisor/users/{record}/edit` | `filament.supervisor.resources.users.edit` |

## Verification conventions

- PHP changes: run the most targeted PHPUnit test first, then `vendor/bin/pint --dirty --format agent`.
- Project-level checks after code changes: `php artisan test` and `npm run build`.
- Frontend changes: keep the Cairo font and existing Vite entry points. Use the existing vanilla JavaScript and Blade patterns.
- Before changing a route, inspect `routes/web.php`, the associated controller/Form Request/action/policy, and related feature tests. For supervisor routes, inspect the matching Filament resource/page and its tests; do not change Filament unless explicitly requested.
