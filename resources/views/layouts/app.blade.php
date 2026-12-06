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
    <body class="min-h-screen overflow-x-hidden bg-[var(--page-bg)] pb-24 font-sans text-[var(--page-text)] antialiased transition-colors md:pb-0">
        @if (! request()->is('supervisor*'))
            <div data-navbar-shell class="relative z-50">
            <header class="sticky top-0 z-50 hidden w-full border-b border-[var(--page-border)] bg-[var(--page-surface)] px-3 text-[var(--page-text)] shadow-md shadow-[var(--page-shadow)] sm:px-5 md:block">
                @auth
                    @php
                        $navUnreadCount = auth()->user()->unreadNotifications()->count();
                        $currentUser = auth()->user();
                    @endphp
                @endauth
                <div dir="ltr" class="mx-auto grid min-h-14 w-full max-w-[1600px] min-w-0 grid-cols-[1fr_auto_1fr] items-center gap-1 sm:min-h-16 sm:gap-2">
                    <div class="flex items-center justify-self-start gap-2">
                        <a href="{{ route('home') }}" class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-[var(--page-surface-soft)] text-[var(--page-text)] transition hover:bg-[var(--page-border)] sm:size-11" aria-label="Qaid Store">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[var(--page-accent)] text-xs font-black text-[var(--page-accent-contrast)]">
                                <x-brand-mark :image-url="$siteLogoUrl" />
                            </span>
                        </a>
                        @auth
                            <a href="{{ route('notifications.index') }}" class="relative inline-flex size-10 items-center justify-center rounded-full bg-[var(--page-surface-soft)] text-[var(--page-text-muted)] transition hover:bg-[var(--page-border)] sm:hidden" aria-label="{{ __('ui.notifications_title') }}{{ $navUnreadCount > 0 ? ' ('.$navUnreadCount.')' : '' }}">
                                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" /></svg>
                                @if ($navUnreadCount > 0)
                                    <span class="absolute -top-0.5 -end-0.5 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-[#e41e3f] px-1 text-[10px] font-black text-white">{{ $navUnreadCount }}</span>
                                @endif
                            </a>
                        @endauth
                        <details class="relative md:hidden">
                            <summary class="inline-flex size-10 cursor-pointer list-none items-center justify-center rounded-full bg-[var(--page-surface-soft)] text-[var(--page-text-muted)] transition hover:bg-[var(--page-border)] [&::-webkit-details-marker]:hidden" aria-label="{{ __('ui.mobile_menu') }}">
                                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="5" r="2" /><circle cx="12" cy="5" r="2" /><circle cx="19" cy="5" r="2" /><circle cx="5" cy="12" r="2" /><circle cx="12" cy="12" r="2" /><circle cx="19" cy="12" r="2" /><circle cx="5" cy="19" r="2" /><circle cx="12" cy="19" r="2" /><circle cx="19" cy="19" r="2" /></svg>
                            </summary>
                            <nav class="absolute start-0 top-full z-[70] mt-2 w-52 overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] p-1.5 text-sm text-[var(--page-text)] shadow-xl shadow-[var(--page-shadow)]" aria-label="{{ __('ui.mobile_menu') }}" dir="rtl">
                                <a href="{{ route('home') }}" class="block rounded-xl px-4 py-3 font-semibold hover:bg-[var(--page-surface-soft)]">{{ __('ui.feed_title') }}</a>
                                @auth
                                    <a href="{{ route('my-posts') }}" class="block rounded-xl px-4 py-3 font-semibold hover:bg-[var(--page-surface-soft)]">{{ __('ui.my_posts') }}</a>
                                    <a href="{{ route('profile') }}" class="block rounded-xl px-4 py-3 font-semibold hover:bg-[var(--page-surface-soft)]">{{ __('ui.my_profile') }}</a>
                                @else
                                    <a href="{{ route('login') }}" class="block rounded-xl px-4 py-3 font-semibold hover:bg-[var(--page-surface-soft)]">{{ __('ui.login') }}</a>
                                    <a href="{{ route('register') }}" class="block rounded-xl px-4 py-3 font-semibold hover:bg-[var(--page-surface-soft)]">{{ __('ui.create_account') }}</a>
                                @endauth
                            </nav>
                        </details>
                    </div>

                    <nav class="hidden items-center justify-center gap-3 md:flex" aria-label="التنقل الرئيسي">
                        <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif class="inline-flex size-11 items-center justify-center rounded-full text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface-soft)] aria-[current=page]:bg-[var(--page-accent)]/10 aria-[current=page]:text-[var(--page-accent-strong)]" aria-label="{{ __('ui.feed_title') }}" title="{{ __('ui.feed_title') }}">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V10Z" /></svg>
                        </a>
                        @auth
                            <a href="{{ route('my-posts') }}" @if (request()->routeIs('my-posts')) aria-current="page" @endif class="inline-flex size-11 items-center justify-center rounded-full text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface-soft)] aria-[current=page]:bg-[var(--page-accent)]/10 aria-[current=page]:text-[var(--page-accent-strong)]" aria-label="{{ __('ui.my_posts') }}" title="{{ __('ui.my_posts') }}">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="2" /><path stroke-linecap="round" d="M8 9h8M8 13h8M8 17h5" /></svg>
                            </a>
                        @endauth
                        @auth
                            <a href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.index')) aria-current="page" @endif class="relative inline-flex size-11 items-center justify-center rounded-full text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface-soft)] aria-[current=page]:bg-[var(--page-accent)]/10 aria-[current=page]:text-[var(--page-accent-strong)]" aria-label="{{ __('ui.notifications_title') }}{{ $navUnreadCount > 0 ? ' ('.$navUnreadCount.')' : '' }}" title="{{ __('ui.notifications_title') }}">
                                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4" /></svg>
                                @if ($navUnreadCount > 0)
                                    <span class="absolute -top-0.5 -end-0.5 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-[#e41e3f] px-1 text-[10px] font-black text-white">{{ $navUnreadCount }}</span>
                                @endif
                            </a>
                        @endauth
                    </nav>

                    <div class="flex shrink-0 items-center justify-self-end gap-2 sm:gap-2.5">
                        <button type="button" data-navbar-search-toggle aria-expanded="false" aria-controls="navbar-search-panel" class="inline-flex size-10 items-center justify-center rounded-full bg-[var(--page-surface-soft)] text-[var(--page-text-muted)] transition hover:bg-[var(--page-border)] hover:text-[var(--page-text)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)] sm:size-11" aria-label="{{ __('ui.home_search_label') }}" title="{{ __('ui.home_search_label') }}">
                            <svg class="size-5 sm:size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path stroke-linecap="round" d="m16 16 4 4" /></svg>
                        </button>
                        <button type="button" data-install-app hidden class="inline-flex size-10 items-center justify-center rounded-full bg-[var(--page-surface-soft)] text-[var(--page-text-muted)] transition hover:bg-[var(--page-border)] hover:text-[var(--page-text)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)] sm:size-11" aria-label="{{ __('ui.install_app') }}" title="{{ __('ui.install_app') }}">
                            <svg class="size-5 sm:size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0 4-4m-4 4-4-4M5 17v3h14v-3"/>
                            </svg>
                        </button>
                        @auth
                            <details data-account-menu="desktop" class="relative hidden md:block">
                                <summary class="inline-flex size-10 cursor-pointer list-none items-center justify-center rounded-full bg-[var(--page-surface-soft)] text-sm font-semibold text-[var(--page-text)] transition hover:bg-[var(--page-border)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)] [&::-webkit-details-marker]:hidden sm:size-11" aria-label="{{ __('ui.my_profile') }}">
                                @if ($currentUser->avatar_url)
                                    <img src="{{ $currentUser->avatar_url }}" alt="{{ $currentUser->name }}" class="size-8 rounded-full object-cover">
                                @else
                                    <span class="inline-flex size-8 items-center justify-center rounded-full bg-[var(--page-accent)] text-xs font-black text-[var(--page-accent-contrast)]">
                                        {{ mb_substr($currentUser->name, 0, 1) }}
                                    </span>
                                @endif
                                </summary>
                                <div class="absolute end-0 top-full z-50 mt-2 w-48 overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] p-1.5 text-sm text-[var(--page-text)] shadow-xl shadow-[var(--page-shadow)]">
                                    <a href="{{ route('profile') }}" class="block rounded-xl px-4 py-3 font-semibold text-[var(--page-text)] hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]">
                                        {{ __('ui.my_profile') }}
                                    </a>
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full rounded-xl px-4 py-3 text-start font-semibold text-[var(--page-danger)] hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-[var(--page-danger)]">
                                            {{ __('ui.logout') }}
                                        </button>
                                    </form>
                                </div>
                            </details>
                        @else
                            <a href="{{ route('login') }}" class="hidden md:inline-flex rounded-full bg-[var(--page-surface-soft)] px-3 py-2 text-sm font-semibold text-[var(--page-text)] hover:bg-[var(--page-border)]">
                                {{ __('ui.login') }}
                            </a>
                            <a href="{{ route('register') }}" class="hidden md:inline-flex rounded-full bg-[var(--page-accent)] px-3 py-2 text-sm font-bold text-[var(--page-accent-contrast)] hover:brightness-105">
                                {{ __('ui.create_account') }}
                            </a>
                        @endauth

                        <button type="button" data-theme-toggle class="inline-flex size-10 items-center justify-center rounded-full bg-[var(--page-surface-soft)] text-base text-[var(--page-text)] transition hover:bg-[var(--page-border)] sm:size-11 sm:text-lg" aria-label="تبديل إلى الوضع الداكن">
                            <span data-theme-icon aria-hidden="true">☀️</span>
                        </button>
                    </div>
                </div>
            </header>
            <section id="navbar-search-panel" data-navbar-search-panel data-popular-hashtags-url="{{ route('posts.hashtags.popular') }}" hidden class="fixed inset-x-2 bottom-[calc(env(safe-area-inset-bottom)+5rem)] z-[70] max-h-[calc(100dvh-6rem)] w-auto overflow-y-auto rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] text-[var(--page-text)] shadow-2xl shadow-[var(--page-shadow)] md:inset-x-auto md:left-auto md:right-[25vw] md:top-16 md:bottom-auto md:w-[min(24rem,calc(100vw-1.5rem))]" aria-label="{{ __('ui.home_search_label') }}">
                    <form method="GET" action="{{ route('home') }}" role="search" data-navbar-search-form class="border-b border-[var(--page-border)] p-3">
                        <label for="navbar-search-input" class="sr-only">{{ __('ui.home_search_label') }}</label>
                        <div class="flex items-center gap-2 rounded-2xl bg-[var(--page-surface-soft)] px-3">
                            <svg class="size-5 shrink-0 text-[var(--page-text-muted)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path stroke-linecap="round" d="m16 16 4 4" /></svg>
                            <input id="navbar-search-input" type="search" name="q" value="{{ request('q', '') }}" maxlength="100" placeholder="{{ __('ui.home_search_placeholder') }}" class="min-h-11 w-full border-0 bg-transparent text-sm text-[var(--page-text)] outline-none placeholder:text-[var(--page-text-muted)] focus:ring-0" data-navbar-search-input>
                            <select name="governorate" aria-label="{{ __('ui.filter_governorate') }}" class="min-h-10 max-w-28 border-0 bg-transparent text-xs text-[var(--page-text)] focus:ring-0 sm:max-w-36">
                                <option value="">{{ __('ui.all_governorates') }}</option>
                                @foreach (\App\Enums\EgyptGovernorate::cases() as $governorate)
                                    <option value="{{ $governorate->value }}" @selected(request('governorate') === $governorate->value)>{{ $governorate->label() }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="shrink-0 rounded-full bg-[var(--page-accent)] px-3 py-2 text-xs font-bold text-[var(--page-accent-contrast)]">{{ __('ui.home_search_submit') }}</button>
                        </div>
                    </form>
                    <div class="border-b border-[var(--page-border)] p-3">
                        <h2 class="mb-2 text-sm font-bold">{{ __('ui.navbar_search_popular_hashtags') }}</h2>
                        <p data-popular-hashtags-empty hidden class="py-3 text-center text-xs text-[var(--page-text-muted)]">{{ __('ui.navbar_search_popular_hashtags_empty') }}</p>
                        <div data-popular-hashtags data-count-label="{{ __('ui.hashtag_post_count', ['count' => ':count']) }}" data-error-label="{{ __('ui.navbar_search_popular_hashtags_error') }}" class="flex flex-wrap gap-2" aria-live="polite"></div>
                    </div>
                    <div class="p-3">
                        <div class="mb-2 flex items-center justify-between gap-3">
                            <h2 class="text-sm font-bold">{{ __('ui.navbar_search_recent') }}</h2>
                            <button type="button" data-navbar-search-clear hidden class="text-xs font-semibold text-[var(--page-accent-strong)] hover:underline">{{ __('ui.navbar_search_clear') }}</button>
                        </div>
                        <p data-navbar-search-empty class="py-4 text-center text-sm text-[var(--page-text-muted)]">{{ __('ui.navbar_search_empty') }}</p>
                        <ul data-navbar-search-history data-remove-label="{{ __('ui.navbar_search_remove') }}" class="max-h-72 space-y-1 overflow-y-auto"></ul>
                    </div>
                </section>
            </div>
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

            <nav class="fixed inset-x-0 bottom-0 z-50 border-t border-[var(--page-border)] bg-[var(--page-surface)]/95 px-2 pt-1.5 pb-[calc(env(safe-area-inset-bottom)+0.35rem)] shadow-[0_-8px_24px_var(--page-shadow)] backdrop-blur md:hidden" aria-label="التنقل الرئيسي">
                <div class="mx-auto flex min-h-12 w-full max-w-lg items-stretch justify-between gap-1">
                    <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif class="flex min-h-12 min-w-0 flex-1 items-center justify-center rounded-xl px-1 text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface-soft)] {{ request()->routeIs('home') ? 'text-[var(--page-accent-strong)]' : '' }}" aria-label="{{ __('ui.feed_title') }}" title="{{ __('ui.feed_title') }}">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V10Z"/>
                        </svg>
                    </a>
                    @auth
                        <a href="{{ route('my-posts') }}" @if (request()->routeIs('my-posts')) aria-current="page" @endif class="flex min-h-12 min-w-0 flex-1 items-center justify-center rounded-xl px-1 text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface-soft)] {{ request()->routeIs('my-posts') ? 'text-[var(--page-accent-strong)]' : '' }}" aria-label="{{ __('ui.my_posts') }}" title="{{ __('ui.my_posts') }}">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <rect x="4" y="4" width="16" height="16" rx="2"/>
                                <path stroke-linecap="round" d="M8 9h8M8 13h8M8 17h5"/>
                            </svg>
                        </a>
                        <a href="{{ route('notifications.index') }}" @if (request()->routeIs('notifications.index')) aria-current="page" @endif class="relative flex min-h-12 min-w-0 flex-1 items-center justify-center rounded-xl px-1 text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface-soft)] {{ request()->routeIs('notifications.index') ? 'text-[var(--page-accent-strong)]' : '' }}" aria-label="{{ __('ui.notifications_title') }}" title="{{ __('ui.notifications_title') }}">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>
                            </svg>
                            @if (($navUnreadCount ?? 0) > 0)
                                <span class="absolute top-0 right-1/2 translate-x-4 inline-flex min-h-4 min-w-4 items-center justify-center rounded-full bg-[var(--page-accent)] px-1 text-[9px] font-black text-[var(--page-accent-contrast)]">
                                    {{ $navUnreadCount }}
                                </span>
                            @endif
                        </a>
                        <details data-account-menu="mobile" class="static min-w-0 flex-1">
                            <summary @if (request()->routeIs('profile')) aria-current="page" @endif class="flex min-h-12 min-w-0 w-full cursor-pointer list-none flex-col items-center justify-center rounded-xl px-1 text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface-soft)] {{ request()->routeIs('profile') ? 'text-[var(--page-accent-strong)]' : '' }} focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)] [&::-webkit-details-marker]:hidden" aria-label="{{ __('ui.my_profile') }}" title="{{ __('ui.my_profile') }}">
                                @if ($currentUser->avatar_url)
                                    <img src="{{ $currentUser->avatar_url }}" alt="" class="size-6 rounded-full object-cover">
                                @else
                                    <span class="inline-flex size-6 items-center justify-center rounded-full bg-[var(--page-accent)] text-[10px] font-black text-[var(--page-accent-contrast)]">
                                        {{ mb_substr($currentUser->name, 0, 1) }}
                                    </span>
                                @endif
                            </summary>
                            <div class="absolute bottom-full right-3 z-[60] mb-3 w-[min(22rem,calc(100vw-1.5rem))] overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] text-sm text-[var(--page-text)] shadow-2xl shadow-[var(--page-shadow)]" dir="rtl">
                                <div class="flex items-center gap-3 border-b border-[var(--page-border)] bg-[var(--page-surface-soft)]/70 p-4">
                                    @if ($currentUser->avatar_url)
                                        <img src="{{ $currentUser->avatar_url }}" alt="" class="size-11 shrink-0 rounded-full border border-[var(--page-border)] object-cover">
                                    @else
                                        <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-[var(--page-accent)] text-base font-black text-[var(--page-accent-contrast)]" aria-hidden="true">{{ mb_substr($currentUser->name, 0, 1) }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate font-bold text-[var(--page-text)]">{{ $currentUser->name }}</p>
                                        <p class="mt-0.5 text-xs text-[var(--page-text-muted)]">{{ __('ui.my_profile') }}</p>
                                    </div>
                                </div>
                                <div class="space-y-1 p-2">
                                    <a href="{{ route('profile') }}" class="flex min-h-11 items-center gap-3 rounded-xl px-3 font-semibold text-[var(--page-text)] transition hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]">
                                        <span class="inline-flex size-8 items-center justify-center rounded-full bg-[var(--page-surface-soft)] text-[var(--page-accent-strong)]" aria-hidden="true">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4" /><path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0" /></svg>
                                        </span>
                                        {{ __('ui.edit_profile') }}
                                    </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 text-start font-semibold text-[var(--page-danger)] transition hover:bg-[var(--page-danger)]/10 focus-visible:outline-2 focus-visible:outline-[var(--page-danger)]">
                                        <span class="inline-flex size-8 items-center justify-center rounded-full bg-[var(--page-danger)]/10" aria-hidden="true">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5m5 5H3m9-9h6a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-6" /></svg>
                                        </span>
                                        {{ __('ui.logout') }}
                                    </button>
                                </form>
                                </div>
                            </div>
                        </details>
                    @else
                            <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif class="flex min-h-12 min-w-0 flex-1 items-center justify-center rounded-xl px-1 text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface-soft)] {{ request()->routeIs('login') ? 'text-[var(--page-accent-strong)]' : '' }}" aria-label="{{ __('ui.login') }}" title="{{ __('ui.login') }}">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/>
                            </svg>
                        </a>
                            <a href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif class="flex min-h-12 min-w-0 flex-1 items-center justify-center rounded-xl px-1 text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface-soft)] {{ request()->routeIs('register') ? 'text-[var(--page-accent-strong)]' : '' }}" aria-label="{{ __('ui.create_account') }}" title="{{ __('ui.create_account') }}">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <circle cx="9" cy="8" r="4"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 21a6 6 0 0 1 12 0M19 8v6m-3-3h6"/>
                            </svg>
                        </a>
                    @endauth
                    <button type="button" data-navbar-search-toggle aria-expanded="false" aria-controls="navbar-search-panel" class="flex min-h-12 min-w-0 flex-1 items-center justify-center rounded-xl px-1 text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface-soft)] hover:text-[var(--page-text)]" aria-label="{{ __('ui.home_search_label') }}" title="{{ __('ui.home_search_label') }}">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path stroke-linecap="round" d="m16 16 4 4" /></svg>
                    </button>
                    <button type="button" data-theme-toggle class="flex min-h-12 min-w-0 flex-1 items-center justify-center rounded-xl px-1 text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface-soft)] hover:text-[var(--page-text)]" aria-label="تبديل المظهر" title="تبديل المظهر">
                        <span data-theme-icon class="text-xl leading-6" aria-hidden="true">☀️</span>
                    </button>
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
