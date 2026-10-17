<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#c28a2c">
        <meta name="robots" content="@yield('robots', 'index, follow')">
        @hasSection('description')
            <meta name="description" content="@yield('description')">
        @endif
        <link rel="manifest" href="{{ route('pwa.manifest') }}">
        <title>@yield('title', config('app.name', 'سوق'))</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-[var(--page-bg)] pb-24 font-sans text-[var(--page-text)] antialiased transition-colors md:pb-0">
        @if (! request()->is('supervisor*'))
            <header class="sticky top-4 z-40 mx-auto w-full max-w-6xl px-4 pt-4 sm:px-6">
                <div class="nav-pill flex items-center gap-1 rounded-full px-3 py-3 sm:gap-3 sm:px-4">
                    <a href="https://qaideg.com" target="_blank" rel="noopener noreferrer" class="inline-flex shrink-0 items-center gap-1 rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] px-1.5 py-1.5 text-xs font-semibold text-[var(--page-text)] shadow-sm hover:bg-[var(--page-surface-soft)] sm:gap-2 sm:px-2 sm:text-sm" aria-label="Qaid Store">
                        <span class="inline-flex size-7 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[var(--page-accent)] text-xs font-black text-[var(--page-accent-contrast)] sm:size-8">
                            <x-brand-mark :image-url="$siteLogoUrl" />
                        </span>
                        <span>Qaid Store</span>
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

                    <div class="ms-auto flex items-center gap-1 sm:gap-2">
                        <button type="button" data-install-app hidden class="inline-flex items-center gap-1.5 rounded-full border border-[#b8862d]/35 bg-[#fffdf9] px-2 py-2 text-xs font-bold text-[#76520f] shadow-sm shadow-[#76520f]/10 transition hover:-translate-y-0.5 hover:border-[#b8862d]/60 hover:bg-[#f7efe0] hover:shadow-md dark:border-[var(--page-accent)]/40 dark:bg-[var(--page-accent)] dark:text-[var(--page-accent-contrast)] dark:shadow-md dark:shadow-[var(--page-shadow)] dark:hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)] sm:gap-2 sm:px-4 sm:text-sm" aria-label="{{ __('ui.install_app') }}">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/>
                            </svg>
                            <span>{{ __('ui.install_app') }}</span>
                        </button>
                        @auth
                            @php
                                $navUnreadCount = auth()->user()->unreadNotifications()->count();
                                $currentUser = auth()->user();
                            @endphp
                            <a href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.index')) aria-current="page" @endif
                                class="relative hidden size-10 shrink-0 items-center justify-center rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] text-[var(--page-accent)] shadow-sm hover:bg-[var(--page-surface-soft)] md:inline-flex"
                                aria-label="{{ __('ui.notifications_title') }}{{ $navUnreadCount > 0 ? ' ('.$navUnreadCount.')' : '' }}">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>
                                </svg>
                                @if ($navUnreadCount > 0)
                                    <span class="absolute -top-1 -end-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-[var(--page-accent)] px-1 text-[10px] font-black text-[var(--page-accent-contrast)]" aria-hidden="true">
                                        {{ $navUnreadCount }}
                                    </span>
                                @endif
                            </a>
                            <details data-account-menu="desktop" class="relative hidden sm:block">
                                <summary class="inline-flex cursor-pointer list-none items-center gap-2 rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] px-2 py-1.5 text-sm font-semibold text-[var(--page-text)] shadow-sm hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)] [&::-webkit-details-marker]:hidden" aria-label="{{ __('ui.my_profile') }}">
                                @if ($currentUser->avatar_url)
                                    <img src="{{ $currentUser->avatar_url }}" alt="{{ $currentUser->name }}" class="size-8 rounded-full object-cover">
                                @else
                                    <span class="inline-flex size-8 items-center justify-center rounded-full bg-[var(--page-accent)] text-xs font-black text-[var(--page-accent-contrast)]">
                                        {{ mb_substr($currentUser->name, 0, 1) }}
                                    </span>
                                @endif
                                <span class="hidden sm:inline">{{ $currentUser->name }}</span>
                                </summary>
                                <div class="absolute end-0 top-full z-50 mt-2 w-48 overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] p-1.5 text-sm shadow-xl shadow-[var(--page-shadow)]">
                                    <a href="{{ route('profile') }}" class="block rounded-xl px-4 py-3 font-semibold text-[var(--page-text)] hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]">
                                        {{ __('ui.my_profile') }}
                                    </a>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full rounded-xl px-4 py-3 text-start font-semibold text-[var(--page-danger)] hover:bg-[var(--page-danger)]/10 focus-visible:outline-2 focus-visible:outline-[var(--page-danger)]">
                                            {{ __('ui.logout') }}
                                        </button>
                                    </form>
                                </div>
                            </details>
                        @else
                            <a href="{{ route('login') }}" class="hidden md:inline-flex rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] px-2 py-2 text-sm font-semibold text-[var(--page-text)] hover:bg-[var(--page-surface-soft)] sm:px-3">
                                {{ __('ui.login') }}
                            </a>
                            <a href="{{ route('register') }}" class="hidden md:inline-flex rounded-full bg-[var(--page-accent)] px-2 py-2 text-sm font-bold text-[var(--page-accent-contrast)] shadow-sm shadow-[var(--page-shadow)] hover:brightness-105 sm:px-3">
                                {{ __('ui.create_account') }}
                            </a>
                        @endauth

                        <button type="button" data-theme-toggle class="inline-flex size-8 items-center justify-center rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] text-base shadow-sm hover:bg-[var(--page-surface-soft)] sm:size-10" aria-label="تبديل إلى الوضع الداكن">
                            <span data-theme-icon aria-hidden="true">☀️</span>
                        </button>
                    </div>
                </div>
            </header>
        @endif

        <dialog data-install-dialog class="m-auto max-w-md overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] p-0 text-[var(--page-text)] shadow-2xl backdrop:bg-black/50">
            <section class="space-y-4 p-6" aria-labelledby="install-dialog-title">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="install-dialog-title" class="text-xl font-bold">{{ __('ui.install_app') }}</h2>
                        <p class="mt-2 text-sm leading-6 text-[var(--page-text-muted)]">{{ __('ui.install_app_instructions') }}</p>
                    </div>
                    <button type="button" data-install-dialog-close class="rounded-lg px-3 py-1 text-lg hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]" aria-label="{{ __('ui.close_gallery') }}">×</button>
                </div>
                <ul class="list-inside list-disc space-y-2 text-sm leading-6 text-[var(--page-text)]">
                    <li>{{ __('ui.install_app_android') }}</li>
                    <li>{{ __('ui.install_app_iphone') }}</li>
                    <li>{{ __('ui.install_app_desktop') }}</li>
                </ul>
            </section>
        </dialog>

        <main class="@yield('main_class', 'mx-auto flex min-h-screen w-full max-w-6xl items-center justify-center px-4 py-10 sm:px-6')">
            @yield('content')
        </main>

        @if (! request()->is('supervisor*'))
            <footer class="mx-auto w-full max-w-6xl px-4 pb-8 sm:px-6">
                <nav class="flex flex-wrap justify-center gap-x-6 gap-y-2 border-t border-[var(--page-border)] pt-5 text-sm text-[var(--page-text-muted)]" aria-label="معلومات قانونية">
                    <a href="{{ route('legal.terms') }}" class="hover:text-[var(--page-accent)]">الشروط والأحكام</a>
                    <a href="{{ route('legal.privacy') }}" class="hover:text-[var(--page-accent)]">سياسة الخصوصية</a>
                </nav>
            </footer>

            <nav class="fixed inset-x-0 bottom-0 z-50 border-t border-[var(--page-border)] bg-[var(--page-surface)]/95 px-2 pt-2 pb-[calc(env(safe-area-inset-bottom)+0.5rem)] shadow-[0_-8px_24px_var(--page-shadow)] backdrop-blur md:hidden" aria-label="التنقل الرئيسي">
                <div class="mx-auto flex max-w-lg items-end justify-around gap-1">
                    <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-1 py-1.5 text-[10px] font-semibold {{ request()->routeIs('home') ? 'text-[var(--page-accent)]' : 'text-[var(--page-text-muted)]' }}">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V10Z"/>
                        </svg>
                        <span class="truncate">{{ __('ui.feed_title') }}</span>
                    </a>
                    @auth
                        <a href="{{ route('my-posts') }}" @if (request()->routeIs('my-posts')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-1 py-1.5 text-[10px] font-semibold {{ request()->routeIs('my-posts') ? 'text-[var(--page-accent)]' : 'text-[var(--page-text-muted)]' }}">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="4" y="4" width="16" height="16" rx="2"/>
                                <path stroke-linecap="round" d="M8 9h8M8 13h8M8 17h5"/>
                            </svg>
                            <span class="truncate">{{ __('ui.my_posts') }}</span>
                        </a>
                        <a href="{{ route('posts.create') }}" @if (request()->routeIs('posts.create')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-1 py-1.5 text-[10px] font-semibold {{ request()->routeIs('posts.create') ? 'text-[var(--page-accent)]' : 'text-[var(--page-text-muted)]' }}">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14"/>
                            </svg>
                            <span class="truncate">{{ __('ui.create_post') }}</span>
                        </a>
                        <a href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.index')) aria-current="page" @endif class="relative flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-1 py-1.5 text-[10px] font-semibold {{ request()->routeIs('notifications.index') ? 'text-[var(--page-accent)]' : 'text-[var(--page-text-muted)]' }}">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>
                            </svg>
                            <span class="truncate">{{ __('ui.notifications_title') }}</span>
                            @if (($navUnreadCount ?? 0) > 0)
                                <span class="absolute top-0 right-1/2 translate-x-4 inline-flex min-h-4 min-w-4 items-center justify-center rounded-full bg-[var(--page-accent)] px-1 text-[9px] font-black text-[var(--page-accent-contrast)]">
                                    {{ $navUnreadCount }}
                                </span>
                            @endif
                        </a>
                        <details data-account-menu="mobile" class="static min-w-0 flex-1">
                            <summary @if (request()->routeIs('profile')) aria-current="page" @endif class="flex min-w-0 w-full cursor-pointer list-none flex-col items-center gap-1 rounded-xl px-1 py-1.5 text-[10px] font-semibold {{ request()->routeIs('profile') ? 'text-[var(--page-accent)]' : 'text-[var(--page-text-muted)]' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)] [&::-webkit-details-marker]:hidden">
                                @if ($currentUser->avatar_url)
                                    <img src="{{ $currentUser->avatar_url }}" alt="" class="size-6 rounded-full object-cover">
                                @else
                                    <span class="inline-flex size-6 items-center justify-center rounded-full bg-[var(--page-accent)] text-[10px] font-black text-[var(--page-accent-contrast)]">
                                        {{ mb_substr($currentUser->name, 0, 1) }}
                                    </span>
                                @endif
                                <span class="truncate">{{ __('ui.my_profile') }}</span>
                            </summary>
                            <div class="absolute bottom-full end-2 z-[60] mb-2 w-48 overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] p-1.5 text-sm shadow-xl shadow-[var(--page-shadow)]">
                                <a href="{{ route('profile') }}" class="block rounded-xl px-4 py-3 font-semibold text-[var(--page-text)] hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]">
                                    {{ __('ui.my_profile') }}
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full rounded-xl px-4 py-3 text-start font-semibold text-[var(--page-danger)] hover:bg-[var(--page-danger)]/10 focus-visible:outline-2 focus-visible:outline-[var(--page-danger)]">
                                        {{ __('ui.logout') }}
                                    </button>
                                </form>
                            </div>
                        </details>
                    @else
                        <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-1 py-1.5 text-[10px] font-semibold {{ request()->routeIs('login') ? 'text-[var(--page-accent)]' : 'text-[var(--page-text-muted)]' }}">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>
                            </svg>
                            <span class="truncate">{{ __('ui.login') }}</span>
                        </a>
                        <a href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif class="flex min-w-0 flex-1 flex-col items-center gap-1 rounded-xl px-1 py-1.5 text-[10px] font-semibold {{ request()->routeIs('register') ? 'text-[var(--page-accent)]' : 'text-[var(--page-text-muted)]' }}">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <circle cx="9" cy="8" r="4"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21a6 6 0 0 1 12 0M19 8v6m-3-3h6"/>
                            </svg>
                            <span class="truncate">{{ __('ui.create_account') }}</span>
                        </a>
                    @endauth
                </div>
            </nav>
        @endif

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
