<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', config('app.name', 'سوق'))</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[var(--page-bg)] font-sans text-[var(--page-text)] antialiased transition-colors">
        @if (! request()->is('supervisor*'))
            <header class="sticky top-4 z-40 mx-auto w-full max-w-6xl px-4 pt-4 sm:px-6">
                <div class="nav-pill flex items-center gap-3 rounded-full px-3 py-3 sm:px-4">
                    <a href="{{ route('home') }}" class="inline-flex size-11 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[var(--page-accent)] text-lg font-black text-[var(--page-accent-contrast)] shadow-sm shadow-[var(--page-shadow)]" aria-label="{{ __('ui.brand') }}">
                        <x-brand-mark :image-url="$siteLogoUrl" />
                    </a>

                    @if (! request()->routeIs('login', 'register'))
                        <nav class="hidden flex-1 items-center justify-center gap-1 md:flex" aria-label="الرئيسية">
                            <a href="{{ route('home') }}" class="rounded-full px-4 py-2 text-sm font-semibold text-[var(--page-text)]/80 hover:bg-[var(--page-surface-soft)] hover:text-[var(--page-text)]">
                                {{ __('ui.feed_title') }}
                            </a>
                            @auth
                                <a href="{{ route('my-posts') }}" class="rounded-full px-4 py-2 text-sm font-semibold text-[var(--page-text)]/80 hover:bg-[var(--page-surface-soft)] hover:text-[var(--page-text)]">
                                    {{ __('ui.my_posts') }}
                                </a>
                                <a href="{{ route('posts.create') }}" class="rounded-full px-4 py-2 text-sm font-semibold text-[var(--page-text)]/80 hover:bg-[var(--page-surface-soft)] hover:text-[var(--page-text)]">
                                    {{ __('ui.create_post') }}
                                </a>
                            @endauth
                        </nav>
                    @endif

                    <div class="ms-auto flex items-center gap-2">
                        @auth
                            @php
                                $navUnreadCount = auth()->user()->unreadNotifications()->count();
                                $currentUser = auth()->user();
                            @endphp
                            <a href="{{ route('notifications.index') }}" class="relative inline-flex items-center justify-center rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] p-2.5 text-sm font-semibold text-[var(--page-accent)] shadow-sm hover:bg-[var(--page-surface-soft)]" aria-label="{{ __('ui.notifications_title') }}">
                                <span aria-hidden="true">🔔</span>
                                @if ($navUnreadCount > 0)
                                    <span class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-[var(--page-accent)] px-1 text-[10px] font-black text-[var(--page-accent-contrast)]">
                                        {{ $navUnreadCount }}
                                    </span>
                                @endif
                            </a>

                            <a href="{{ route('profile') }}" class="inline-flex items-center gap-2 rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] px-2 py-1.5 text-sm font-semibold text-[var(--page-text)] shadow-sm hover:bg-[var(--page-surface-soft)]" aria-label="{{ __('ui.my_profile') }}">
                                @if ($currentUser->avatar_url)
                                    <img src="{{ $currentUser->avatar_url }}" alt="{{ $currentUser->name }}" class="size-8 rounded-full object-cover">
                                @else
                                    <span class="inline-flex size-8 items-center justify-center rounded-full bg-[var(--page-accent)] text-xs font-black text-[var(--page-accent-contrast)]">
                                        {{ mb_substr($currentUser->name, 0, 1) }}
                                    </span>
                                @endif
                                <span class="hidden sm:inline">{{ $currentUser->name }}</span>
                            </a>

                            <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                                @csrf
                                <button type="submit" class="rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] px-3 py-2 text-sm font-semibold text-[var(--page-text)] hover:bg-[var(--page-surface-soft)]">
                                    {{ __('ui.logout') }}
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] px-3 py-2 text-sm font-semibold text-[var(--page-text)] hover:bg-[var(--page-surface-soft)]">
                                {{ __('ui.login') }}
                            </a>
                            <a href="{{ route('register') }}" class="rounded-full bg-[var(--page-accent)] px-3 py-2 text-sm font-bold text-[var(--page-accent-contrast)] shadow-sm shadow-[var(--page-shadow)] hover:brightness-105">
                                {{ __('ui.create_account') }}
                            </a>
                        @endauth

                        <button type="button" data-theme-toggle class="inline-flex size-10 items-center justify-center rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] text-base shadow-sm hover:bg-[var(--page-surface-soft)]" aria-label="تبديل إلى الوضع الداكن">
                            <span data-theme-icon aria-hidden="true">☀️</span>
                        </button>
                    </div>
                </div>
            </header>
        @endif

        <main class="@yield('main_class', 'mx-auto flex min-h-screen w-full max-w-6xl items-center justify-center px-4 py-10 sm:px-6')">
            @yield('content')
        </main>

        @if (auth()->check() && ! request()->routeIs('login', 'register') && ! request()->is('supervisor*'))
            <script>
                (() => {
                    const endpoint = @json(route('presence.ping'));
                    const heartbeatSeconds = {{ (int) config('souq.presence_heartbeat_seconds') }};
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                    let timer = null;
                    let stopped = false;
                    let pending = false;

                    const ping = async () => {
                        if (stopped || pending || !csrfToken) return;
                        pending = true;

                        try {
                            const response = await fetch(endpoint, {
                                method: 'POST',
                                headers: {
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken,
                                },
                                credentials: 'same-origin',
                                keepalive: true,
                            });

                            if ([401, 419].includes(response.status) || response.redirected) {
                                stopped = true;
                                clearInterval(timer);
                            }
                        } catch {
                            // Presence is best-effort and should not affect page use.
                        } finally {
                            pending = false;
                        }
                    };

                    const setVisibility = () => {
                        clearInterval(timer);

                        if (stopped || document.visibilityState !== 'visible') return;

                        ping();
                        timer = setInterval(ping, heartbeatSeconds * 1000);
                    };

                    document.addEventListener('visibilitychange', setVisibility);
                    setVisibility();
                })();
            </script>
        @endif
    </body>
</html>
