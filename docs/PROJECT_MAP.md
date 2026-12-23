# Project map

## Routes

All routes in `routes/web.php` use Laravel's `web` stack, including CSRF protection. Listed middleware adds to that stack.

| URL | Method | Controller/action | Middleware | Purpose |
|---|---|---|---|---|
| `/` | GET | `HomeFeedController::__invoke` | web | Published feed |
| `/manifest.webmanifest` | GET | `PwaController::manifest` | web | PWA manifest |
| `/register` | GET, POST | `RegisteredUserController::create/store` | guest; POST throttle 5/min | Public registration |
| `/login` | GET, POST | `AuthenticatedSessionController::create/store` | guest; POST `throttle:login` | Public login |
| `/logout` | POST | `AuthenticatedSessionController::destroy` | auth | End public session |
| `/presence/ping` | POST | inline no-content response | auth, `throttle:presence` | Presence heartbeat |
| `/posts/create` | GET | `PostController::create` | auth | Post form |
| `/posts` | POST | `PostController::store` | auth, `throttle:post-create` | Publish post immediately |
| `/my-posts` | GET | `PostController::index` | auth | Owner's posts |
| `/my-posts/{post}` | DELETE | `PostController::destroy` | auth | Owner deletes post |
| `/posts/{post}` | GET | `PostController::show` | web | Published post/comments |
| `/posts/{post}/comments` | GET, POST | `CommentController::index/store` | POST `throttle:comment-create` | Read/add comments |
| `/comments/{comment}` | PUT, DELETE | `CommentController::update/destroy` | auth | Edit/delete authorized comment |
| `/posts/{post}/contact` | POST | `PostContactController::store` | `throttle:post-contact` | Record eligible contact click, redirect to WhatsApp |
| `/post-images/{postImage}` | GET | `PostImageController::show` | web; policy checks private images | Serve published images or owner-authorized nonpublished images |
| `/supervisor/post-images/{postImage}` | GET | `PostImageController::supervisor` | `auth:admin` | Supervisor image access |
| `/profile` | GET, PUT | `ProfileController::show/update` | auth | View/update own profile |
| `/profile/password` | PUT | `ProfileController::updatePassword` | auth, `throttle:profile-password` | Change password |
| `/profile/avatar` | POST, DELETE | `ProfileController::updateAvatar/removeAvatar` | auth; POST `throttle:profile-image` | Manage avatar |
| `/profile/cover` | POST, DELETE | `ProfileController::updateCover/removeCover` | auth; POST `throttle:profile-image` | Manage cover |
| `/notifications` | GET, DELETE | `NotificationController::index/destroy` | auth | Read/clear notifications |
| `/posts/{post}/reports` | POST | `ContentReportController::storePost` | auth, `throttle:5,1` | Report post |
| `/comments/{comment}/reports` | POST | `ContentReportController::storeComment` | auth, `throttle:5,1` | Report comment |
| `/platform-advertisements/{platformAdvertisement}/contact` | POST | `PlatformAdvertisementContactController::store` | `throttle:post-contact` | Record ad contact and redirect |
| `/supervisor` | unverified | Filament Dashboard declared by panel provider | `admin` guard; panel middleware | README documents English LTR dashboard; no matching runtime route appeared in `route:list` |
| `/supervisor/login` | unverified | Filament login configured by panel provider | `admin` guard; supervisor cookie/locale; panel middleware | README documents login path; no matching runtime route appeared in `route:list` |
| `/supervisor/users`, `/supervisor/users/{record}`, `/supervisor/users/{record}/edit` | GET/HEAD | Filament Users resource | `admin` guard and panel middleware | List, view, edit public accounts |
| `/supervisor/posts`, `/supervisor/posts/{record}` | GET/HEAD | Filament Posts resource | `admin` guard and panel middleware | View and remove posts |
| `/supervisor/comments`, `/supervisor/comments/{record}` | GET/HEAD | Filament Comments resource | `admin` guard and panel middleware | Search, view, moderate comments |
| `/supervisor/contact-leads` | GET/HEAD | Filament PostContactClicks resource | `admin` guard and panel middleware | Read-only contact leads |
| `/supervisor/content-reports` | GET/HEAD | Filament ContentReports resource | `admin` guard and panel middleware | Review reports |
| `/supervisor/home-banners`, `/supervisor/home-banners/{record}/edit` | GET/HEAD | Filament HomeBanners resource | `admin` guard and panel middleware | Manage home banner |
| `/supervisor/platform-advertisements`, `/supervisor/platform-advertisements/{record}/edit` | GET/HEAD | Filament PlatformAdvertisements resource | `admin` guard and panel middleware | Manage ads |
| `/supervisor/site-brandings`, `/supervisor/site-brandings/{record}/edit` | GET/HEAD | Filament SiteBrandings resource | `admin` guard and panel middleware | Manage site logo |
| `/supervisor/platform-advertisement-performance` | GET/HEAD | Filament performance page | `admin` guard and panel middleware | Advertisement click statistics |
| `/supervisor/post-images/{postImage}` | GET/HEAD | `PostImageController::supervisor` | `auth:admin` | Supervisor image access |

Filament resource/action mutations use generated Livewire endpoints and are not listed here.

## Domain map

| Feature | Key paths |
|---|---|
| Auth | `app/Http/Controllers/Auth/AuthenticatedSessionController.php` · `app/Http/Controllers/Auth/RegisteredUserController.php` · `app/Http/Requests/Auth/LoginRequest.php` · `app/Http/Requests/Auth/RegisterRequest.php` · `app/Support/EgyptianMobileNumber.php` · `app/Models/User.php` · `tests/Feature/AuthenticationTest.php` |
| Posts and review | `app/Http/Controllers/PostController.php` · `app/Actions/CreatePost.php` · `app/Actions/ReviewPost.php` · `app/Actions/DeletePost.php` · `app/Support/SecureImageStore.php` · `app/Http/Requests/StorePostRequest.php` · `app/Policies/PostPolicy.php` · `app/Models/Post.php` · `app/Models/PostImage.php` · `resources/views/posts/create.blade.php` · `resources/views/posts/index.blade.php` · `resources/views/posts/show.blade.php` · `tests/Feature/PostsFeatureTest.php` · `tests/Feature/SupervisorPostReviewTest.php` |
| Feed | `app/Http/Controllers/HomeFeedController.php` · `app/Http/Controllers/PwaController.php` · `app/Models/HomeBanner.php` · `app/Models/SiteBranding.php` · `app/Models/PlatformAdvertisement.php` · `resources/views/home.blade.php` · `resources/views/posts/_post-actions.blade.php` · `tests/Feature/PublicFeedAndContactTest.php` · `tests/Feature/PwaControllerTest.php` |
| Comments and moderation | `app/Http/Controllers/CommentController.php` · `app/Actions/CreateComment.php` · `app/Actions/UpdateComment.php` · `app/Actions/DeleteComment.php` · `app/Actions/ModerateComment.php` · `app/Models/Comment.php` · `app/Policies/CommentPolicy.php` · `resources/views/posts/_comment-item.blade.php` · `resources/views/posts/_comment-form.blade.php` · `resources/views/posts/_comments-fragment.blade.php` · `tests/Feature/CommentsFeatureTest.php` · `tests/Feature/SupervisorCommentsTest.php` |
| Contact tracking | `app/Http/Controllers/PostContactController.php` · `app/Http/Controllers/PlatformAdvertisementContactController.php` · `app/Actions/ContactPost.php` · `app/Models/PostContactClick.php` · `app/Models/PlatformAdvertisementClick.php` · `app/Policies/PostContactClickPolicy.php` · `app/Filament/Resources/PostContactClicks/PostContactClickResource.php` · `tests/Feature/PublicFeedAndContactTest.php` · `tests/Feature/SupervisorContactLeadsTest.php` |
| Strikes and notifications | `app/Actions/ModerateComment.php` · `app/Actions/RevokeUserStrike.php` · `app/Models/UserStrike.php` · `app/Notifications/CommentModerationNotification.php` · `app/Notifications/NewCommentNotification.php` · `app/Http/Controllers/NotificationController.php` · `resources/views/notifications/index.blade.php` · `tests/Feature/StrikesAndNotificationsTest.php` · `tests/Feature/NotificationManagementTest.php` |
| Profile | `app/Http/Controllers/ProfileController.php` · `app/Actions/UpdateProfileImage.php` · `app/Http/Requests/UpdateProfileRequest.php` · `app/Http/Requests/UpdateProfilePasswordRequest.php` · `app/Http/Requests/UpdateProfileImageRequest.php` · `app/Models/User.php` · `resources/views/profile/show.blade.php` · `tests/Feature/ProfileTest.php` |
| Access logs | `app/Support/AccessLogger.php` · `app/Support/AccessLogClientSignals.php` · `app/Models/UserAccessLog.php` · `app/Http/Controllers/Auth/AuthenticatedSessionController.php` · `app/Http/Controllers/Auth/RegisteredUserController.php` · `tests/Feature/AccessLoggingTest.php` |
| Supervisor panel | `app/Providers/Filament/SupervisorPanelProvider.php` · `app/Models/Admin.php` · `app/Http/Middleware/SetSupervisorSessionCookie.php` · `app/Http/Middleware/SetSupervisorLocale.php` · `app/Filament/Widgets/UserStatsOverview.php` · `app/Filament/Resources/Users/UserResource.php` · `app/Filament/Resources/Posts/PostResource.php` · `app/Filament/Resources/Comments/CommentResource.php` · `app/Filament/Resources/ContentReports/ContentReportResource.php` · `app/Filament/Resources/HomeBanners/HomeBannerResource.php` · `app/Filament/Resources/PlatformAdvertisements/PlatformAdvertisementResource.php` · `app/Filament/Resources/SiteBrandings/SiteBrandingResource.php` · `tests/Feature/SupervisorDashboardTest.php` · `tests/Feature/SupervisorUserManagementTest.php` |
| Reporting | `app/Http/Controllers/ContentReportController.php` · `app/Actions/CreateContentReport.php` · `app/Actions/ReviewContentReport.php` · `app/Models/ContentReport.php` · `app/Notifications/ContentReportNotification.php` · `tests/Feature/ContentReportsTest.php` |

## Database

Current application DB is MySQL; tests use in-memory SQLite. Table map lists application tables (Laravel infrastructure tables omitted).

| Table | Key columns and relationships |
|---|---|
| `admins` | `id`, `name`, unique `email`, `password`; separate supervisor identity table |
| `users` | `id`, `name`, unique `email`, optional unique `phone`, `whatsapp_number`, `address`, `bio`, `avatar_path`, `cover_path`, `is_admin` legacy flag, `last_seen_at`, block fields; `blocked_by` references `admins` with SET NULL |
| `posts` | `id`, `user_id`, `caption`, `status`, reviewer/timestamps, rejection reason; user deletion cascades, reviewer deletion SET NULL |
| `post_images` | `id`, `post_id`, private `path`, dimensions, size, sort order; post deletion cascades |
| `comments` | `id`, `post_id`, `user_id`, `body`, `status`, removal fields; post/user deletion cascades, moderator deletion SET NULL |
| `post_contact_clicks` | `post_id`, `clicker_id`, `publisher_id`, timestamp; all three parent deletions cascade |
| `user_access_logs` | `user_id`, event/IP, client/browser/device signals, timestamp; user deletion cascades |
| `user_moderation_logs` | `user_id`, `admin_id`, action, reason, timestamp; user deletion cascades, admin deletion SET NULL |
| `user_strikes` | `user_id`, optional `comment_id`, issuing/revoking admins, reason/snapshot/revocation fields; user deletion cascades, comment/admin deletion SET NULL |
| `content_reports` | reporter, polymorphic `reportable_type/id`, content/reason/status, review fields, optional reported user; reporter deletion cascades, reviewer/reported user deletion SET NULL |
| `notifications` | UUID `id`, polymorphic `notifiable_type/id`, type/data/read timestamp; no relational FK |
| `platform_advertisements` | side/order, image/alt text, WhatsApp number, active flag; unique side/order |
| `platform_advertisement_clicks` | `platform_advertisement_id`, timestamps; advertisement deletion cascades |
| `home_banners` | image path, alt text, active flag |
| `site_brandings` | logo path |

## `config/souq.php` defaults

`access_log_retention_days=180`; `stats.new_accounts_7_days=7`, `new_accounts_30_days=30`, `active_user_days=7`, `online_user_minutes=5`; `presence_heartbeat_seconds=45`; `profile_image.avatar_max_kb=2048`, `cover_max_kb=4096`, `avatar_min_px=200`, `cover_min_width_px=800`, `max_dimension_px=4000`, `avatar_output_px=400`, `cover_output_width_px=1600`, `cover_output_height_px=600`; `posts.max_images=8`, `per_day=10`, `max_image_kb=5120`, `min_dimension_px=300`, `max_dimension_px=6000`, `max_pixels=24000000`, `output_longest_side_px=1600`; `contact_tracking.today_timezone=Africa/Cairo`, `unique_clickers_days=7`; `comments.max_length=500`, `per_day=100`, `today_timezone=Africa/Cairo`, `last_7_days=7`; `moderation.strike_limit=3`.

## Frontend and known gaps

- Layout: `resources/views/layouts/app.blade.php` (Arabic RTL, shared Vite entries); main views: `resources/views/home.blade.php`, `resources/views/posts/`, `resources/views/auth/`, `resources/views/profile/show.blade.php`, `resources/views/notifications/index.blade.php`.
- Entry points: `resources/js/app.js`, `resources/css/app.css`; bundler config: `vite.config.js`; Cairo font comes from `@fontsource/cairo`.
- `users.is_admin` remains for legacy dashboard counts and is not an authorization mechanism; remove copied legacy rows/column only after supervisor migration verification.
- Access logs support Laravel pruning and have 180-day retention, but no pruning schedule is configured. Profile images use the public disk; post images are the private-storage exception and must use authorized routes.
- No marketplace listing/search, in-app messaging, public user-profile browsing, social login, or additional roles are in scope.

## Where to look

| Task | Files |
|---|---|
| Change post limits/image constraints | `config/souq.php` · `app/Http/Requests/StorePostRequest.php` · `app/Actions/CreatePost.php` · `app/Support/SecureImageStore.php` |
| Change comment limits/moderation | `config/souq.php` · `app/Actions/CreateComment.php` · `app/Actions/ModerateComment.php` · `app/Http/Controllers/CommentController.php` |
| Change public routes | `routes/web.php` · relevant controller and Form Request |
| Change contact privacy/redirect | `app/Actions/ContactPost.php` · `app/Http/Controllers/PostContactController.php` · `app/Policies/PostContactClickPolicy.php` |
| Change profile image limits | `config/souq.php` · `app/Http/Requests/UpdateProfileImageRequest.php` · `app/Actions/UpdateProfileImage.php` |
| Change supervisor behavior | `app/Providers/Filament/SupervisorPanelProvider.php` · relevant `app/Filament/Resources/` or `app/Filament/Widgets/` path |
