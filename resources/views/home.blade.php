@extends('layouts.app')

@section('title', __('ui.feed_title'))
@section('main_class', 'w-full max-w-none px-1 pb-12 pt-4 sm:px-2 sm:pt-5')

@section('content')
    <div class="w-full max-w-none space-y-5 sm:space-y-7">
        <section class="overflow-hidden rounded-[2rem] border border-[var(--page-border)] bg-[var(--page-surface)] shadow-xl shadow-[var(--page-shadow)]" aria-labelledby="market-heading">
            <div class="flex flex-col gap-5 bg-gradient-to-bl from-[var(--page-accent)]/15 via-[var(--page-surface)] to-[var(--page-surface-soft)] p-5 sm:p-7 lg:p-8">
                <header class="space-y-4">
                    <span class="inline-flex items-center gap-2 rounded-full border border-[var(--page-accent)]/30 bg-[var(--page-surface)]/80 px-3 py-1.5 text-xs font-bold tracking-wide text-[var(--page-accent-strong)]">
                        <span class="size-2 rounded-full bg-[var(--page-accent)]" aria-hidden="true"></span>
                        {{ __('ui.home_market_eyebrow') }}
                    </span>
                    <div class="space-y-2">
                        <h1 id="market-heading" class="text-3xl font-black leading-tight text-[var(--page-text)] sm:text-4xl lg:text-[2.7rem]">
                            {{ __('ui.home_market_title') }}
                        </h1>
                        <p class="max-w-2xl text-sm leading-7 text-[var(--page-text-muted)] sm:text-base sm:leading-8">
                            {{ __('ui.home_market_description') }}
                        </p>
                    </div>
                </header>

                <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-2 text-xs font-semibold text-[var(--page-text-muted)]">
                            <svg class="size-4 text-[var(--page-accent)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z" />
                                <circle cx="12" cy="10" r="2" />
                            </svg>
                            {{ __('ui.home_market_location') }}
                        </span>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($searchTerm !== '')
                                <a href="{{ route('home') }}" class="rounded-lg px-3 py-2 text-xs font-bold text-[var(--page-text-muted)] underline decoration-[var(--page-accent)] underline-offset-4 hover:text-[var(--page-text)]">
                                    {{ __('ui.home_search_clear') }}
                                </a>
                            @endif
                            <a href="{{ route('home') }}#latest-posts" class="rounded-lg px-3 py-2 text-xs font-bold text-[var(--page-text-muted)] hover:bg-[var(--page-surface-soft)] hover:text-[var(--page-text)]">
                                {{ __('ui.home_browse_all') }}
                            </a>
                            <a href="{{ route('posts.create') }}" class="rounded-lg bg-[var(--page-text)] px-4 py-2.5 text-xs font-bold text-[var(--page-surface)] transition hover:brightness-125 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                                {{ __('ui.home_publish_cta') }}
                            </a>
                        </div>
                </div>
            </div>
            </section>

        @guest
        @if ($homeBanners->isNotEmpty())
            @php
                $bannerCount = $homeBanners->count();
            @endphp
            <section
                data-home-banner-slider
                class="relative overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] shadow-xl shadow-[var(--page-shadow)]"
                aria-label="{{ __('ui.home_slider_label') }}"
                aria-roledescription="carousel"
            >
                <div class="relative aspect-[4/1] min-h-32 bg-[var(--page-surface-soft)] sm:min-h-48">
                    @foreach ($homeBanners as $banner)
                        <div
                            data-home-banner-slide
                            class="absolute inset-0"
                            role="group"
                            aria-roledescription="slide"
                            aria-label="{{ __('ui.home_slider_slide', ['number' => $loop->iteration, 'total' => $bannerCount]) }}"
                            @if (! $loop->first) hidden @endif
                        >
                            <img
                                src="{{ $banner->image_url }}"
                                alt="{{ $banner->alt_text }}"
                                width="1600"
                                height="400"
                                class="size-full object-cover"
                                @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                            >
                        </div>
                    @endforeach

                </div>
            </section>
        @endif
        @else
            <section class="overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] shadow-lg shadow-[var(--page-shadow)]" aria-label="{{ __('ui.home_composer_create') }}">
                <button type="button" data-home-composer-open class="flex min-h-16 w-full items-center gap-3 px-4 py-3 text-start transition hover:bg-[var(--page-surface-soft)] sm:px-5">
                    @if (auth()->user()->avatar_url)
                        <img src="{{ auth()->user()->avatar_url }}" alt="" width="42" height="42" class="size-10 shrink-0 rounded-full border border-[var(--page-border)] object-cover">
                    @else
                        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-[var(--page-accent)] text-sm font-black text-[var(--page-accent-contrast)]" aria-hidden="true">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
                    @endif
                    <span class="min-h-11 flex-1 rounded-full bg-[var(--page-surface-soft)] px-4 py-3 text-sm text-[var(--page-text-muted)]">{{ __('ui.home_composer_prompt') }}</span>
                    <svg class="size-6 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3" /><circle cx="8.5" cy="8.5" r="1.5" /><path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21" /></svg>
                </button>

                <dialog data-home-composer-dialog class="m-auto max-h-[min(92dvh,48rem)] w-[min(100%-1rem,34rem)] overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] p-0 text-[var(--page-text)] shadow-2xl backdrop:bg-black/60">
                <form action="{{ route('posts.store') }}" method="POST" enctype="multipart/form-data" data-home-post-composer data-hashtag-suggestions-url="{{ route('posts.hashtags.suggestions') }}" data-max-images="{{ (int) config('souq.posts.max_images') }}" data-max-size="{{ (int) config('souq.posts.max_image_kb') * 1024 }}" data-no-images-message="{{ __('validation.posts.images_required') }}" data-too-many-images-message="{{ __('validation.posts.images_max', ['max' => (int) config('souq.posts.max_images')]) }}" data-image-too-large-message="{{ __('validation.posts.image_size', ['max' => (int) config('souq.posts.max_image_kb')]) }}" data-success-message="{{ __('ui.post_submitted') }}" data-sending-message="{{ __('ui.home_composer_sending') }}">
                    @csrf
                    <header class="flex items-center justify-between border-b border-[var(--page-border)] px-4 py-3">
                        <span class="size-10" aria-hidden="true"></span>
                        <h2 id="home-composer-heading" class="text-lg font-black">{{ __('ui.home_composer_create') }}</h2>
                        <button type="button" data-home-composer-close class="inline-flex size-10 items-center justify-center rounded-full bg-[var(--page-surface-soft)] text-2xl text-[var(--page-text-muted)] transition hover:bg-[var(--page-border)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]" aria-label="{{ __('ui.home_composer_close') }}">×</button>
                    </header>
                    <div class="max-h-[calc(min(92dvh,48rem)-4rem)] space-y-3 overflow-y-auto p-4 sm:p-5">
                    <div class="flex items-center gap-3">
                        @if (auth()->user()->avatar_url)
                            <img src="{{ auth()->user()->avatar_url }}" alt="" width="44" height="44" class="size-11 shrink-0 rounded-full border border-[var(--page-border)] object-cover">
                        @else
                            <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-[var(--page-accent)] text-base font-black text-[var(--page-accent-contrast)]" aria-hidden="true">
                                {{ mb_substr(auth()->user()->name, 0, 1) }}
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-[var(--page-text)]">
                                {{ __('ui.home_composer_greeting', ['name' => auth()->user()->name]) }}
                            </p>
                        </div>
                    </div>

                    <div>
                        <label for="home-post-caption" class="sr-only">{{ __('ui.post_caption') }}</label>
                        <div class="relative">
                            <textarea id="home-post-caption" name="caption" rows="5" maxlength="2000" required data-home-composer-caption data-hashtag-input class="field-control min-h-36 w-full resize-y rounded-xl border-0 bg-transparent px-1 py-2 text-base leading-7 shadow-none focus:ring-0 sm:text-lg" placeholder="{{ __('ui.home_composer_prompt') }}"></textarea>
                            <div data-hashtag-suggestions role="listbox" aria-label="{{ __('ui.hashtag_suggestions') }}" hidden class="absolute inset-x-0 top-full z-30 mt-1 max-h-48 overflow-y-auto rounded-xl border border-[var(--page-border)] bg-[var(--page-surface)] p-1.5 shadow-xl shadow-[var(--page-shadow)]"></div>
                        </div>
                        <p data-home-composer-caption-error class="mt-1 text-sm text-[var(--page-danger)]" role="alert"></p>
                    </div>

                    <div>
                        <label for="home-post-governorate" class="mb-2 block text-sm font-semibold text-[var(--page-text)]">{{ __('ui.governorate') }} <span class="text-[var(--page-danger)]" aria-hidden="true">*</span></label>
                        <select id="home-post-governorate" name="governorate" required class="field-control w-full rounded-xl px-4 py-3">
                            <option value="">{{ __('ui.select_governorate') }}</option>
                            @foreach ($governorates as $value => $label)
                                <option value="{{ $value }}" @selected(auth()->user()->governorate?->value === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p data-home-composer-governorate-error class="mt-1 text-sm text-[var(--page-danger)]" role="alert"></p>
                    </div>

                    <div class="space-y-3 rounded-xl border border-[var(--page-border)] p-3">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="text-sm font-bold text-[var(--page-text)]">{{ __('ui.home_composer_add_to_post') }}</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <input id="home-post-images" class="sr-only" type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif,image/bmp" multiple data-home-composer-images>
                                <label for="home-post-images" class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-lg bg-[var(--page-surface-soft)] px-3 text-sm font-bold text-[var(--page-text)] transition hover:bg-[var(--page-border)] focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[var(--page-accent)]">
                                    <svg class="size-5 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <rect x="3" y="3" width="18" height="18" rx="3" />
                                        <circle cx="8.5" cy="8.5" r="1.5" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21" />
                                    </svg>
                                    {{ __('ui.home_composer_add_images') }}
                                </label>
                                <span data-home-composer-image-count class="text-xs text-[var(--page-text-muted)]" aria-live="polite"></span>
                                <button type="button" data-home-composer-clear-images hidden class="min-h-10 rounded-xl px-3 text-xs font-semibold text-[var(--page-danger)] hover:bg-[var(--page-danger)]/10">{{ __('ui.home_composer_clear_images') }}</button>
                            </div>
                        </div>
                        <label for="home-post-images" data-home-composer-dropzone class="flex min-h-24 cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-[var(--page-border)] bg-[var(--page-surface-soft)] px-4 py-4 text-center text-sm text-[var(--page-text-muted)] transition hover:border-[var(--page-accent)] data-[dragging=true]:border-[var(--page-accent)] data-[dragging=true]:bg-[var(--page-accent)]/10">
                            <svg class="size-7 text-[var(--page-accent)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L7 9m5-5 5 5M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" /></svg>
                            <span class="font-bold text-[var(--page-text)]">{{ __('ui.home_composer_drop_images') }}</span>
                            <span class="text-xs">{{ __('ui.home_composer_image_limit', ['max' => (int) config('souq.posts.max_images')]) }}</span>
                        </label>
                        <div data-home-composer-preview class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6" aria-live="polite"></div>
                        <p data-home-composer-images-error class="text-sm text-[var(--page-danger)]" role="alert"></p>
                        <p data-home-composer-feedback class="text-sm text-[var(--page-text-muted)]" role="status" aria-live="polite"></p>
                    </div>
                    <button type="submit" data-home-composer-submit class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-[var(--page-accent)] px-5 text-sm font-black text-[var(--page-accent-contrast)] shadow-sm transition hover:brightness-105 disabled:cursor-wait disabled:opacity-60 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">{{ __('ui.submit_post') }}</button>
                    </div>
                </form>
                </dialog>
            </section>
        @endguest

        @if ($platformAdvertisements->isNotEmpty())
            <section id="featured-listings" class="space-y-4" aria-labelledby="featured-heading">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.18em] text-[var(--page-accent-strong)]">QAID</p>
                        <h2 id="featured-heading" class="mt-1 text-xl font-black text-[var(--page-text)] sm:text-2xl">
                            {{ __('ui.home_sponsored_title') }}
                        </h2>
                    </div>
                    <span class="rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] px-3 py-1.5 text-xs font-semibold text-[var(--page-text-muted)]">
                        {{ __('ui.home_market_location') }}
                    </span>
                </div>

                <div class="grid auto-rows-fr grid-cols-2 items-stretch gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-6">
                    @foreach ($platformAdvertisements as $advertisement)
                        <x-platform-advertisement :advertisement="$advertisement" />
                    @endforeach
                </div>
            </section>
        @endif

        @if (session('status'))
            <p class="rounded-xl border border-[var(--page-success)]/40 bg-[var(--page-success)]/10 px-4 py-3 text-sm text-[var(--page-success)]" role="status">
                {{ session('status') }}
            </p>
        @endif

        @auth
            @php
                $activeStrikeCount = auth()->user()->activeStrikes()->count();
            @endphp
            @if ($activeStrikeCount === 2)
                <div class="rounded-2xl border border-[var(--page-accent)]/60 bg-[var(--page-accent)]/10 px-4 py-3 text-sm font-semibold text-[var(--page-text)]">
                    {{ __('ui.strike_warning_banner') }}
                </div>
            @endif
        @endauth

        <section id="latest-posts" class="space-y-5 scroll-mt-28" aria-labelledby="latest-heading">
            <div class="flex flex-wrap items-end justify-between gap-4 border-b border-[var(--page-border)] pb-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-[var(--page-accent-strong)]">{{ __('ui.home_market_eyebrow') }}</p>
                        <h2 id="latest-heading" class="mt-1 text-2xl font-black text-[var(--page-text)] sm:text-3xl">
                        {{ $searchTerm !== '' ? __('ui.home_search_results', ['query' => $searchTerm]) : ($selectedGovernorate !== '' ? __('ui.home_governorate_results', ['governorate' => $governorates[$selectedGovernorate]]) : __('ui.home_latest_title')) }}
                    </h2>
                </div>
                <p class="rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] px-3 py-1.5 text-sm font-semibold text-[var(--page-text-muted)]">
                    {{ __('ui.home_posts_count', ['count' => $posts->total()]) }}
                </p>
            </div>

            <div data-feed-grid class="grid auto-rows-fr grid-cols-2 items-stretch gap-2 sm:gap-4 lg:grid-cols-4 xl:grid-cols-6">
                @forelse ($posts as $post)
                    @php
                        $images = $post->images;
                        $firstImage = $images->first();
                    @endphp
                    <article class="group relative flex h-full min-w-0 flex-col overflow-visible rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] shadow-md shadow-[var(--page-shadow)] transition duration-200 hover:z-30 hover:-translate-y-1 hover:shadow-xl" data-post-card data-post-id="{{ $post->id }}">
                        <div class="relative z-40 flex min-w-0 items-center justify-between gap-2 px-3 py-3 sm:px-4">
                            <div class="flex min-w-0 items-center gap-2">
                                @if ($post->user->avatar_url)
                                    <img src="{{ $post->user->avatar_url }}" alt="" width="36" height="36" class="size-9 shrink-0 rounded-full border border-[var(--page-border)] object-cover" loading="lazy">
                                @else
                                    <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-full bg-[var(--page-surface-soft)] text-sm font-black text-[var(--page-accent-strong)]" aria-hidden="true">
                                        {{ mb_substr($post->user->name, 0, 1) }}
                                    </span>
                                @endif
                                <div class="min-w-0">
                                    <p class="truncate text-xs font-bold text-[var(--page-text)]" title="{{ $post->user->name }}">{{ $post->user->name }}</p>
                                    <time class="text-[10px] text-[var(--page-text-muted)]" datetime="{{ $post->published_at->toIso8601String() }}">
                                        {{ $post->published_at->locale('ar')->diffForHumans() }}
                                    </time>
                                    @if ($post->governorate)
                                        <span class="block truncate text-[10px] text-[var(--page-accent-strong)]">{{ $post->governorate->label() }}</span>
                                    @endif
                                </div>
                            </div>
                            <a href="{{ auth()->check() ? route('posts.reports.create', $post) : route('login') }}" class="inline-flex size-9 shrink-0 items-center justify-center rounded-full text-[var(--page-text-muted)] transition hover:bg-[var(--page-surface-soft)] hover:text-[var(--page-danger)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]" aria-label="{{ __('ui.report_content') }}" title="{{ __('ui.report_content') }}">
                                    <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 21V5m0 0c4-3 7 3 11 0l3-1v11l-3 1c-4 3-7-3-11 0" />
                                    </svg>
                            </a>
                        </div>

                        <div class="relative overflow-hidden bg-[var(--page-surface-soft)]" data-post-gallery>
                            @if ($firstImage)
                                <a
                                    href="{{ route('posts.images.show', $firstImage) }}"
                                    class="relative block aspect-[4/3] overflow-hidden focus-visible:outline-2 focus-visible:outline-offset-[-3px] focus-visible:outline-[var(--page-accent)]"
                                    data-gallery-image
                                    data-image-alt="{{ __('ui.open_post_image', ['number' => 1]) }}"
                                    aria-label="{{ __('ui.open_post_image', ['number' => 1]) }}"
                                >
                                    <img
                                        src="{{ route('posts.images.show', $firstImage) }}"
                                        alt="{{ __('ui.post_image_alt', ['number' => 1]) }}"
                                        width="{{ $firstImage->width }}"
                                        height="{{ $firstImage->height }}"
                                        class="size-full object-cover transition duration-500 group-hover:scale-[1.03]"
                                        @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                                    >
                                    <span class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/50 to-transparent" aria-hidden="true"></span>
                                    @if ($images->count() > 1)
                                        <span class="absolute bottom-3 end-3 rounded-full border border-white/25 bg-black/65 px-2.5 py-1 text-xs font-bold text-white">
                                            {{ __('ui.post_image_count', ['count' => $images->count()]) }}
                                        </span>
                                    @endif
                                </a>

                                @foreach ($images->skip(1) as $image)
                                    <a
                                        href="{{ route('posts.images.show', $image) }}"
                                        data-gallery-image
                                        data-image-alt="{{ __('ui.open_post_image', ['number' => $loop->iteration + 1]) }}"
                                        aria-label="{{ __('ui.open_post_image', ['number' => $loop->iteration + 1]) }}"
                                        hidden
                                    ></a>
                                @endforeach
                            @else
                                <div class="flex aspect-[4/3] items-center justify-center text-[var(--page-accent)]/60" aria-hidden="true">
                                    <svg class="size-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3">
                                        <rect x="3" y="3" width="18" height="18" rx="3" />
                                        <circle cx="8.5" cy="8.5" r="1.5" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 15-5-5L5 21" />
                                    </svg>
                                </div>
                            @endif
                        </div>

                        <div class="flex-1 p-3 sm:p-4">
                            <div class="h-[4.5rem] overflow-hidden">
                                <a href="{{ route('posts.show', $post) }}" class="block rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                                    <h3 class="line-clamp-3 break-words text-xs font-bold leading-6 text-[var(--page-text)] transition-colors group-hover:text-[var(--page-accent-strong)] sm:text-sm">
                                        {{ $post->caption }}
                                    </h3>
                                </a>
                            </div>
                        </div>

                        <div class="mt-auto">
                            @include('posts._post-actions', ['post' => $post, 'homeCard' => true])
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-2xl border border-dashed border-[var(--page-border)] bg-[var(--page-surface)] px-5 py-14 text-center shadow-sm">
                        <span class="mx-auto inline-flex size-14 items-center justify-center rounded-full bg-[var(--page-surface-soft)] text-[var(--page-accent)]" aria-hidden="true">
                            <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                                <circle cx="11" cy="11" r="7" />
                                <path stroke-linecap="round" d="m16 16 4 4" />
                            </svg>
                        </span>
                        <p class="mt-4 text-base font-bold text-[var(--page-text)]">
                            {{ ($searchTerm !== '' || $selectedGovernorate !== '') ? __('ui.home_no_search_results') : __('ui.feed_empty') }}
                        </p>
                        @if ($searchTerm !== '' || $selectedGovernorate !== '')
                            <a href="{{ route('home') }}" class="mt-4 inline-flex min-h-11 items-center rounded-xl bg-[var(--page-accent)] px-5 text-sm font-bold text-[var(--page-accent-contrast)] hover:brightness-105">
                                {{ __('ui.home_browse_all') }}
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            @if ($posts->hasMorePages())
                <button type="button" data-feed-loader data-next-page="{{ $posts->currentPage() + 1 }}" data-loading-label="{{ __('ui.feed_loading') }}" data-retry-label="{{ __('ui.feed_load_retry') }}" class="min-h-11 w-full rounded-xl px-4 text-sm font-semibold text-[var(--page-text-muted)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)] md:hidden" aria-live="polite">{{ __('ui.feed_load_more') }}</button>
            @endif

            <nav class="hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] p-4 md:block" aria-label="{{ __('ui.feed_title') }}">
                {{ $posts->links() }}
            </nav>
        </section>
    </div>

    <dialog id="feed-lightbox" class="m-auto max-h-[92vh] max-w-[96vw] overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] p-0 text-[var(--page-text)] backdrop:bg-black/60" aria-label="{{ __('ui.post_gallery') }}">
        <div class="flex items-center justify-between gap-4 border-b border-[var(--page-border)] px-4 py-3">
            <p data-gallery-counter class="text-sm text-[var(--page-text-muted)]" aria-live="polite"></p>
            <button type="button" data-gallery-close class="rounded-lg px-3 py-2 text-sm font-semibold text-[var(--page-text)] hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]">
                {{ __('ui.close_gallery') }}
            </button>
        </div>
        <div class="flex max-h-[calc(92vh-4rem)] items-center justify-center gap-2 p-2 sm:gap-4 sm:p-4">
            <button type="button" data-gallery-previous class="rounded-full border border-[var(--page-border)] bg-[var(--page-surface-soft)] px-3 py-3 text-lg text-[var(--page-text)] hover:bg-[var(--page-surface)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]" aria-label="{{ __('ui.previous_image') }}">‹</button>
            <img data-gallery-current alt="" class="max-h-[calc(92vh-7rem)] max-w-[75vw] object-contain">
            <button type="button" data-gallery-next class="rounded-full border border-[var(--page-border)] bg-[var(--page-surface-soft)] px-3 py-3 text-lg text-[var(--page-text)] hover:bg-[var(--page-surface)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]" aria-label="{{ __('ui.next_image') }}">›</button>
        </div>
    </dialog>
@endsection
