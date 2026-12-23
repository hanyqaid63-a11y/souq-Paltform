<?php

namespace App\Providers;

use App\Models\Comment;
use App\Models\LegalPage;
use App\Models\Post;
use App\Models\PostContactClick;
use App\Models\SiteBranding;
use App\Models\User;
use App\Policies\CommentPolicy;
use App\Policies\LegalPagePolicy;
use App\Policies\PostContactClickPolicy;
use App\Policies\PostPolicy;
use App\Policies\UserPolicy;
use App\Support\PublicUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Auth::provider('souq_users', function (Application $app, array $config): PublicUserProvider {
            return new PublicUserProvider($app->make(Hasher::class), $config['model']);
        });

        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Post::class, PostPolicy::class);
        Gate::policy(PostContactClick::class, PostContactClickPolicy::class);
        Gate::policy(Comment::class, CommentPolicy::class);
        Gate::policy(LegalPage::class, LegalPagePolicy::class);

        View::composer(['layouts.app', 'auth.login', 'auth.register'], function (ViewContract $view): void {
            if (array_key_exists('siteLogoUrl', $view->getData())) {
                return;
            }

            $logoPath = SiteBranding::query()->whereKey(1)->value('logo_path');

            $view->with('siteLogoUrl', filled($logoPath)
                ? Storage::disk('public')->url($logoPath)
                : null);
        });

        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $email = is_string($email)
                ? Str::transliterate(Str::lower(preg_replace('/\p{C}+/u', '', $email) ?? ''))
                : '';

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(30)->by('login-ip|'.$request->ip()),
            ];
        });

        RateLimiter::for('presence', fn (Request $request): Limit => Limit::perMinute(4)
            ->by('presence|'.$request->user()?->getAuthIdentifier()));

        RateLimiter::for('profile-image', fn (Request $request): Limit => Limit::perMinute(10)
            ->by('profile-image|'.$request->user()?->getAuthIdentifier()));

        RateLimiter::for('profile-password', fn (Request $request): Limit => Limit::perMinute(5)
            ->by('profile-password|'.$request->user()?->getAuthIdentifier()));

        RateLimiter::for('profile-update', fn (Request $request): Limit => $request->filled('email_current_password')
            ? Limit::perMinute(5)->by('profile-update|'.$request->user()?->getAuthIdentifier())
            : Limit::none());

        RateLimiter::for('post-create', fn (Request $request): Limit => Limit::perMinute(5)
            ->by('post-create|'.$request->user()?->getAuthIdentifier()));

        RateLimiter::for('post-contact', fn (Request $request): Limit => Limit::perMinute(20)
            ->by('post-contact|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('comment-create', function (Request $request): Limit {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();
            $post = $request->route('post');
            $postId = $post instanceof Post
                ? $post->getKey()
                : (is_numeric($post) ? (int) $post : null);
            $fallbackUrl = $postId !== null
                ? route('home').'#post-'.$postId.'-comments'
                : url()->previous();

            return Limit::perMinute(5)
                ->by('comment-create|'.$key)
                ->response(fn (Request $request, array $headers) => $request->expectsJson()
                    ? response()->json([
                        'message' => __('ui.comment_rate_limited'),
                        'errors' => ['body' => [__('ui.comment_rate_limited')]],
                    ], 429, $headers)
                    : redirect($fallbackUrl)
                        ->withErrors(['body' => __('ui.comment_rate_limited')])
                        ->withInput());
        });
    }
}
