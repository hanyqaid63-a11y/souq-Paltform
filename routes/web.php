<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ContentReportController;
use App\Http\Controllers\HomeFeedController;
use App\Http\Controllers\LegalConsentController;
use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PlatformAdvertisementContactController;
use App\Http\Controllers\PostContactController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PostImageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PwaController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeFeedController::class)->name('home');
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/terms', [LegalPageController::class, 'show'])->defaults('slug', 'terms')->name('legal.terms');
Route::get('/privacy', [LegalPageController::class, 'show'])->defaults('slug', 'privacy')->name('legal.privacy');

Route::post('/platform-advertisements/{platformAdvertisement}/contact', [PlatformAdvertisementContactController::class, 'store'])
    ->middleware('throttle:post-contact')
    ->name('platform-advertisements.contact');

Route::post('/posts/{post}/contact', [PostContactController::class, 'store'])
    ->middleware('throttle:post-contact')
    ->name('posts.contact');

Route::get('/post-images/{postImage}', [PostImageController::class, 'show'])
    ->name('posts.images.show');

Route::get('/supervisor/post-images/{postImage}', [PostImageController::class, 'supervisor'])
    ->middleware('auth:admin')
    ->name('supervisor.posts.images.show');

Route::middleware('guest')->group(function (): void {
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::post('/presence/ping', fn () => response()->noContent())
    ->middleware(['auth', 'throttle:presence'])
    ->name('presence.ping');

Route::middleware('auth')->group(function (): void {
    Route::get('/legal/accept-updated', [LegalConsentController::class, 'show'])->name('legal.consent.show');
    Route::post('/legal/accept-updated', [LegalConsentController::class, 'store'])->name('legal.consent.store');

    Route::get('/posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('/posts', [PostController::class, 'store'])
        ->middleware('throttle:post-create')
        ->name('posts.store');
    Route::get('/my-posts', [PostController::class, 'index'])->name('my-posts');
    Route::delete('/my-posts/{post}', [PostController::class, 'destroy'])->name('my-posts.destroy');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('throttle:profile-password')
        ->name('profile.password.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])
        ->middleware('throttle:profile-image')
        ->name('profile.avatar.store');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.destroy');
    Route::post('/profile/cover', [ProfileController::class, 'updateCover'])
        ->middleware('throttle:profile-image')
        ->name('profile.cover.store');
    Route::delete('/profile/cover', [ProfileController::class, 'removeCover'])->name('profile.cover.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::delete('/notifications', [NotificationController::class, 'destroy'])->name('notifications.destroy');
});

Route::get('/posts/{post}', [PostController::class, 'show'])->name('posts.show');
Route::get('/posts/{post}/comments', [CommentController::class, 'index'])->name('posts.comments.index');
Route::post('/posts/{post}/comments', [CommentController::class, 'store'])
    ->middleware('throttle:comment-create')
    ->name('posts.comments.store');
Route::post('/comments/{comment}/replies', [CommentController::class, 'storeReply'])
    ->middleware('throttle:comment-create')
    ->name('comments.replies.store');
Route::put('/comments/{comment}', [CommentController::class, 'update'])
    ->middleware('auth')
    ->name('comments.update');

Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])
    ->middleware('auth')
    ->name('comments.destroy');

Route::post('/posts/{post}/reports', [ContentReportController::class, 'storePost'])
    ->middleware(['auth', 'throttle:5,1'])
    ->name('posts.reports.store');
Route::post('/comments/{comment}/reports', [ContentReportController::class, 'storeComment'])
    ->middleware(['auth', 'throttle:5,1'])
    ->name('comments.reports.store');
