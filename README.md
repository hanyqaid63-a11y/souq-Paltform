# Souq Platform

Souq Platform is an Arabic-first Laravel web application. Its current scope includes public registration and login, a published-post feed with comments and WhatsApp contact tracking, owner-only post submission and management, and a supervisor-only Filament panel for market account statistics, user account management, post and comment review, and contact leads.

The public site is Arabic and right-to-left (RTL). The supervisor panel is English and left-to-right (LTR). Public users and supervisors have separate tables, authentication guards, and session cookies: supervisors cannot sign in to the public site, and public users cannot sign in to the supervisor panel.

## Current features

### Public website and authentication

| URL | Method | Purpose |
| --- | --- | --- |
| `/` | GET | Paginated feed of published posts. Guests can browse; signed-in users also see profile, post, and logout links. |
| `/register` | GET, POST | Display and submit the Arabic account registration form. |
| `/login` | GET, POST | Display and submit the Arabic login form. |
| `/logout` | POST | End the signed-in session. Requires authentication. |
| `/posts/create` | GET | Display the Arabic post creation form. Requires an unblocked public account. |
| `/posts` | POST | Submit a caption and 1–8 images (default maximum) for supervisor review. Requires an unblocked public account. |
| `/posts/{post}` | GET | View a published post and its visible, paginated comments. |
| `/posts/{post}/comments` | GET | Return visible comment fragments; JSON requests include page and continuation metadata. |
| `/posts/{post}/comments` | POST | Add a plain-text comment to a published post. Requires an unblocked public account. |
| `/comments/{comment}` | DELETE | Hard-delete a comment as its author or the post owner. Requires authentication. |
| `/my-posts` | GET | List the signed-in user's posts and review reasons. |
| `/my-posts/{post}` | DELETE | Delete the signed-in user's post and its private image files. |
| `/post-images/{postImage}` | GET | Serve published images publicly, or non-published images to their owner only. |
| `/posts/{post}/contact` | POST | Record an authenticated click and redirect to the publisher's WhatsApp. Guests go to login and return to the feed. |
| `/supervisor/posts` | GET | View and review the supervisor queue. Requires the admin guard. |
| `/supervisor/comments` | GET | Search and moderate comments. Requires the admin guard. |
| `/supervisor/contact-leads` | GET | Read-only click records with clicker contact details. Requires the admin guard. |

Registration asks for:

- **Name**: required, up to 255 characters.
- **Email**: required, valid, and unique; used to sign in.
- **Phone**: required and unique; entered as an Egyptian mobile number.
- **WhatsApp number**: required unless the user selects the option to reuse their phone number. When selected, the server copies the normalized phone number into this field.
- **Address**: optional, up to 500 characters.
- **Password and confirmation**: required and validated with Laravel's configured password defaults.

Phone and WhatsApp values are normalized in `App\Support\EgyptianMobileNumber` before validation and storage. Normalization trims whitespace, removes spaces, dashes, and parentheses, converts Arabic-Indic and Persian numerals to Western digits, handles a leading `+20`, `0020`, or `20`, and accepts the number with or without its leading zero. The stored canonical format is 11 digits matching `01[0125]` followed by 8 digits, such as `01012345678`.

Registration signs in the new account. Login accepts email and password, supports **Remember me**, regenerates the session on success, and returns a generic error for invalid credentials. Login attempts are limited to five per minute for each email/IP combination; registration submissions are also throttled.

### Strikes, notifications, and strike limits

Supervisors can remove visible comments with a required reason and optionally issue an active strike to the commenter. Active strikes stay recorded until a supervisor revokes them, and the active count is shown in the supervisor user list and detail view. Public users receive in-app database notifications for removals and revocations, can open `/notifications` to read them in reverse chronological order, and see a banner when they are exactly at two active strikes. The limit itself is configured in `config/souq.php` under `moderation.strike_limit`; it is informational and does not auto-block accounts.

### Supervisor panel

The existing Filament panel is available at **`/supervisor`** (login page: **`/supervisor/login`**). It authenticates only records in the `admins` table using the `admin` guard and its `souq_admin_session` cookie. Public login uses the `users` table and the `web` guard.

Create a supervisor from the command line with Filament's command. Its configured panel guard/provider directs it to the `admins` table:

```bash
php artisan make:filament-user
```

To reset a supervisor password, use Tinker. The `Admin` password cast hashes the assigned plaintext password when saved:

```bash
php artisan tinker
```

```php
$admin = App\Models\Admin::where('email', 'admin@example.com')->firstOrFail();
$admin->password = 'replace-with-a-new-strong-password';
$admin->save();
```

The account-separation migration copies existing `users` rows with `is_admin = true` into `admins`, preserving their password hashes and account timestamps. It deliberately leaves those original `users` rows and the `users.is_admin` column untouched. After verifying supervisor logins and moderation history, remove the copied legacy rows and then remove `users.is_admin` in a separately planned cleanup; do not remove them before verification. The migration also changes `users.blocked_by` and `user_moderation_logs.admin_id` to reference `admins`, mapping existing supervisor references by email while preserving their history.

The dashboard's **Market activity** widget shows counts only:

1. Total accounts.
2. New accounts created today, starting at midnight in `Africa/Cairo`.
3. New accounts in the configured recent 7-day window.
4. New accounts in the configured recent 30-day window.
5. Accounts active within the configured recent 7-day window.
6. Accounts online within the configured recent 5-minute window.
7. Posts awaiting review.
8. Contact clicks recorded today in the configured timezone.
9. Distinct users who tried to contact a publisher during the configured recent period.

Until the manual legacy cleanup is completed, the widget excludes old user rows marked `is_admin = true` to preserve its previous counts. The time windows can be changed in `config/souq.php`. The widget refreshes every 30 seconds and calculates the figures with aggregate database queries; it does not display account names or contact details.

### User account management

The **Users** navigation item at `/supervisor/users` gives supervisors a paginated, searchable, and filterable list of public user accounts. Supervisors can view and edit a user's name, email, phone, WhatsApp number, address, and password.

The edit form includes optional **New password** and **Confirm new password** fields. Leave both blank to keep the current password; the stored hash is never shown or prefilled. A new password must meet Laravel's configured password defaults and match its confirmation.

Supervisors can delete a public user account after confirming the action. Related records follow the existing foreign-key deletion behavior.

Account creation through the supervisor panel is intentionally unavailable. Public registration remains the way to create accounts.

### Public feed and WhatsApp contact tracking

The home page shows only published posts, newest publication first, with ten posts per page. Captions are escaped and long captions can be expanded. Images are loaded lazily from the existing authorized post-image route and can be opened in the keyboard-accessible gallery.

Each published post has a **تواصل عبر واتساب** button for visitors other than its author. Clicking it submits a CSRF-protected POST request; the server rechecks that the post is still published and that the clicker is not the author, records the click, and redirects to `wa.me`. The publisher's WhatsApp number is not included in the feed HTML. A small notice under the button explains that clicks are recorded.

The `post_contact_clicks` table stores only the post, clicker, publisher, and click timestamp. It does not store IP addresses, user agents, or device details. Supervisors can review clicker identities in the read-only **Contact leads** panel. Authors see only total clicks and distinct interested-user counts for their own published posts; they never see who clicked.

Supervisor dashboard contact statistics use the configurable `souq.contact_tracking.today_timezone` (default `Africa/Cairo`) for today's click count and `souq.contact_tracking.unique_clickers_days` (default 7) for distinct clickers in the recent window.

### Public comments and supervisor moderation

Anyone can read comments on a published post. Signed-in, non-blocked public users can add a comment immediately; guests who submit are redirected to login and returned to that post. A post detail page shows only visible comments, newest first, 20 per page. Comments are plain text: the server trims the body and strips control characters, while the page HTML-escapes it and preserves line breaks. HTML, Markdown, and automatic links are not interpreted.

The home feed keeps comments collapsed inside each post card. Expanding a card fetches the newest five comments; **عرض المزيد** loads ten more at a time. The icon action bar has a WhatsApp contact action and a comments toggle; the remaining slot is intentionally unused. The WhatsApp click disclosure appears once above the feed. The feed and permalink share the comment row and form templates. With JavaScript, comment creation and deletion use same-origin JSON requests and server-rendered HTML fragments. Without JavaScript, the toggle opens the `/posts/{post}` permalink and normal comment forms redirect back to the matching feed-card anchor. Guest login links set that same feed return target.

`GET /posts/{post}/comments` returns an HTML fragment by default. Requests accepting JSON receive `html`, `page`, `has_more`, and `next_page`. JSON comment creation returns the escaped new-comment fragment and updated visible count; JSON deletion returns the updated count. Validation errors use Arabic messages, and rate-limit responses retain the Arabic message in JSON. The endpoint loads only the requested page and eager-loads each comment's display and policy data.

Comment length is configurable with `souq.comments.max_length` (default 500 characters). Creation is limited to five requests per user per minute, `souq.comments.per_day` (default 100) per Cairo calendar day, and the same user cannot repeat the same comment on the same post within ten minutes. These checks run server-side. Comments can only be created while their post is published; posts that are no longer published are not shown on the public detail route. Deleting a post cascades to its comments.

An author can hard-delete their own comment, and the post owner can hard-delete any comment on that post. Supervisors use the English, admin-guard-only Comments resource to review visible and removed comments, or the Comments section on a post's supervisor detail page. Removing a comment requires a reason and retains the row with its moderator and timestamp; supervisors can restore it. The dashboard shows **Comments today** using `souq.comments.today_timezone` (default `Africa/Cairo`) and **Comments, last N days** using `souq.comments.last_7_days` (default 7). Comment notifications, strikes, replies, reactions, and reporting are not part of this feature.

### Account data and activity tracking

The `users` table contains:

| Field | Purpose |
| --- | --- |
| `id` | Account identifier. |
| `name`, `email`, `password` | Core account and login data. Email is unique; passwords are stored hashed. |
| `phone` | Optional in the database for compatibility with pre-existing accounts; unique when present. New registrations require it. |
| `whatsapp_number` | Optional in the database for compatibility; new registrations require it unless it reuses the phone number. |
| `address` | Optional address, up to 500 characters. |
| `is_admin` | Legacy indexed boolean retained temporarily for dashboard-count compatibility and cleanup after supervisor migration verification. It no longer grants panel access. |
| `last_seen_at` | Nullable, indexed timestamp used by the activity dashboard. |
| `created_at`, `updated_at` | Laravel timestamps. |

Authenticated web requests update `last_seen_at` only when it is empty or older than 60 seconds. The update is performed through the query builder and does not alter `updated_at`. Successful login also records activity immediately. A user is shown as **Online** when `last_seen_at` is within `souq.stats.online_user_minutes` (5 minutes by default), and otherwise **Offline**; blocked accounts are always Offline. Logging out clears `last_seen_at` immediately without changing `updated_at`.

Authenticated public pages send a lightweight heartbeat every `souq.presence_heartbeat_seconds` (45 seconds by default) while the browser tab is visible. The heartbeat interval must remain shorter than the configured online window. Hidden tabs stop pinging and send one ping when shown again. A closed browser does not send a logout, so the account becomes Offline after the online window passes. **Offline does not necessarily mean the user logged out**; the tab may be hidden, the browser may be closed, or the session/network may have expired.

### User profile

Signed-in users can open `/profile` to view and edit their own name, email, Egyptian phone and WhatsApp numbers, address, and short bio; email changes require the current password. Password changes verify the current password, rotate the remember-me token, and keep the current session signed in. The profile page also supports owner-only WebP avatar and cover uploads and removal.

Only real WebP image content is accepted. By default, avatars are limited to 2 MB and at least 200 × 200 pixels; covers are limited to 4 MB and at least 800 pixels wide. Both dimensions are capped at 4000 pixels. Uploaded images are center-cropped and re-encoded to 400 × 400 (avatar) or 1600 × 600 (cover), stripping embedded metadata. These limits and output sizes are configurable under `profile_image` in `config/souq.php`.

Images are stored on the public disk at `storage/app/public/profiles/{user_id}/` and served through `/storage`. Create the public symlink with `php artisan storage:link` on a new installation. Replacing or removing an image deletes only that owner's previous image inside their own profile directory.

### Registration and login access logs

Successful registrations and logins create a `user_access_logs` record. It contains the event time, the request IP, the user-agent string and parsed browser/operating-system/device type, plus optional browser-provided screen size, timezone, language, CPU-core count, and device-memory estimate. The registration form displays a short Arabic notice explaining this security logging.

The application does **not** collect MAC addresses or hardware serial numbers. Its HMAC-SHA256 device hash combines the user agent and available client signals, never the IP address. It is only a soft matching signal: client values can be missing, changed, or spoofed, so it is not proof of a person's identity.

The parser is `matomo/device-detector` (currently 6.5.2). IP addresses are taken from Laravel's `$request->ip()`; if the application is behind a reverse proxy, configure Laravel's trusted proxies for the actual proxy setup rather than reading forwarding headers directly. The `user_access_logs` foreign key cascades when its user account is deleted. Retention is configured by `souq.access_log_retention_days` in `config/souq.php` (180 days by default); pruning is available but is not automatically scheduled or run.

### Account blocking

Supervisors can block and unblock public accounts from the Users table or a user's detail page. Blocking requires a reason, records the acting supervisor and event in moderation history, and rotates the user's remember-me token. Unblocking clears the active block fields and records an optional reason. Supervisor identities live only in `admins`; the server-side action rechecks that the actor is an authenticated supervisor.

A blocked account cannot sign in with valid credentials. If already signed in, it is signed out on its next web request and redirected to login with an Arabic suspension message. Incorrect credentials continue to receive the generic login error. IP/device access information is visible as evidence for supervisors only; it never triggers automatic account blocks, IP bans, or device bans.

### Posts and supervisor review

Signed-in, non-blocked public users can submit a caption and one or more images at `/posts/create`. Submissions start as **pending** and cannot be edited; their owner can delete them from `/my-posts` in any status. Supervisors review posts at `/supervisor/posts`, where they can approve pending posts, reject them with a reason, or remove published posts with a reason. Rejected and removed posts still count toward the daily user limit; deleted posts do not. The limit is calculated using midnight in `Africa/Cairo`.

The limits are configurable in `config/souq.php` under `posts`: `max_images` (8), `per_day` (10), `max_image_kb` (5120), `min_dimension_px` (300), `max_dimension_px` (6000), `max_pixels` (24000000), and `output_longest_side_px` (1600). Every upload is checked using both file-content MIME detection and image headers; only JPEG, PNG, and WebP inputs are accepted. Dimensions, pixel count, and size are checked before decode. GD re-encodes every accepted image as a fresh WebP, resizing it to at most 1600 pixels on its longest side and removing the original metadata. Client-side previews and checks are only a convenience; server validation is authoritative.

Processed images are stored privately at `storage/app/private/posts/{post_id}/` with generated `.webp` names and are never served directly from `/storage`. The application serves them through an authorization-checked route: published post images are public, while images from pending, rejected, or removed posts are available only to the author and supervisors. Deleting a post removes only its generated image files from its own post directory. PHP must have `fileinfo` and GD with WebP support enabled. All responses include `X-Content-Type-Options: nosniff`.

PHP must permit multiple uploads and enough request/memory size for the configured limits. With the defaults (8 images, 5 MB each), use at least:

```ini
upload_max_filesize = 5M
post_max_size = 45M
max_file_uploads = 8
memory_limit = 256M
```

If `max_images` or `max_image_kb` changes, increase `post_max_size` to exceed their combined maximum plus request overhead, and keep `max_file_uploads` at least `max_images`. Do not put these settings in the application environment file.

## Technology

- PHP 8.3 or newer.
- Laravel 13.
- Filament 5 for the supervisor panel.
- MySQL for the application database in the current project setup. PHPUnit tests use an in-memory SQLite database.
- Vite, Tailwind CSS 4, and locally bundled Cairo fonts for the public UI.

## Local development

Install PHP dependencies and JavaScript dependencies:

```bash
composer install
npm install
```

Configure the local application environment and database connection in your own `.env` file. Do not commit `.env` or share its secrets. Apply pending migrations to the configured database:

```bash
php artisan migrate
```

Build frontend assets for production:

```bash
npm run build
```

For local development, run the Laravel application and Vite in separate terminals:

```bash
php artisan serve
```

```bash
npm run dev
```

The Laravel server normally serves the public site at `http://127.0.0.1:8000`; the supervisor panel is at `http://127.0.0.1:8000/supervisor`.

## Tests and useful commands

Run the full test suite:

```bash
php artisan test
```

Build the frontend:

```bash
npm run build
```

Inspect registered routes, including the supervisor panel:

```bash
php artisan route:list
```

The feature tests cover public registration and authentication, access-log capture and privacy boundaries, manual account blocking and unblocking, Arabic/RTL and English/LTR localization, supervisor/public account and session isolation, dashboard statistics, last-seen throttling, user editing and deletion, supervisor creation through Filament's command, private post-image validation and serving, owner-only post management, daily post limits, supervisor review transitions, published-feed filtering and query bounds, WhatsApp contact authorization and tracking, contact-lead privacy, comment validation and escaping, comment ownership deletion, anti-spam limits, supervisor comment moderation, post deletion cascades, comment statistics, JSON comment fragments and mutations, and feed-card action behavior.

## Project structure

| Location | Contents |
| --- | --- |
| `app/Http/Controllers/Auth/` | Public registration, login, and logout actions. |
| `app/Http/Requests/Auth/` | Authentication and registration validation. |
| `app/Support/EgyptianMobileNumber.php` | Egyptian phone normalization and validation pattern. |
| `app/Support/AccessLogger.php` | Successful registration/login access capture and device-signal hashing. |
| `app/Support/AccessLogClientSignals.php` | Sanitization and validation for optional browser-provided signals. |
| `app/Http/Middleware/` | Last-seen tracking and panel-only locale handling. |
| `app/Models/User.php` | Public user model, password handling, profile fields, and protected attributes. |
| `app/Models/UserAccessLog.php` | Access-log model and configured retention query. |
| `app/Policies/UserPolicy.php` | Authorization for viewing, editing, and deleting accounts. |
| `app/Providers/Filament/SupervisorPanelProvider.php` | Existing supervisor panel configuration. |
| `app/Filament/Widgets/UserStatsOverview.php` | Aggregate market activity dashboard widget. |
| `app/Filament/Resources/Users/` | Supervisor account list, details, edit form, table, and actions. |
| `app/Filament/Resources/Posts/` | Supervisor-only post review queue and detail page. |
| `app/Filament/Resources/Comments/` | Supervisor-only comment list, detail, and moderation actions. |
| `app/Filament/Resources/Posts/RelationManagers/` | Comment review section on supervisor post details. |
| `app/Filament/Resources/PostContactClicks/` | Supervisor-only, read-only contact-leads table. |
| `app/Actions/ContactPost.php` | Locked eligibility checks, click recording, and safe WhatsApp URL construction. |
| `app/Actions/CreateComment.php` | Published-post checks, daily cap, duplicate check, and comment creation. |
| `app/Actions/ModerateComment.php` | Transactional supervisor comment removal and restoration. |
| `app/Models/PostContactClick.php` | Contact-click records and post, clicker, and publisher relationships. |
| `app/Support/SecureImageStore.php` | Header/content validation, GD WebP re-encoding, and private post-image storage. |
| `resources/views/` | Arabic/RTL public feed, post creation and own-posts pages, and layout. |
| `resources/css/`, `resources/js/` | Vite frontend entry points and styles. |
| `database/migrations/` | Core and additive database schema migrations. |
| `database/factories/` | Test and development user factory. |
| `tests/Feature/` | Authentication, supervisor, activity, and account-management feature tests. |

## Scope

The public feed and contact-click tracking are implemented. There is no marketplace listing/search system, in-app messaging, public user-profile browsing, additional roles or permissions, or social login.
