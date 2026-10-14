@extends('layouts.app')

@section('title', __('ui.feed_title'))
@section('main_class', 'mx-auto w-full max-w-4xl px-4 py-6 sm:px-6 sm:py-8')

@section('content')
    <section class="w-full space-y-6">
        <header class="flex flex-col gap-5 rounded-3xl border border-[#827847]/60 bg-[#101b2a] p-5 shadow-xl shadow-black/20 sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div class="flex items-center gap-4">
                <a class="inline-flex size-12 shrink-0 items-center justify-center rounded-2xl bg-[#d4b85c] text-xl font-bold text-[#111827]" href="{{ route('home') }}" aria-label="{{ __('ui.brand') }}">
                    {{ __('ui.brand') }}
                </a>
                <div>
                    @auth
                        <h1 class="text-xl font-bold text-white">{{ __('ui.welcome', ['name' => auth()->user()->name]) }}</h1>
                    @else
                        <h1 class="text-xl font-bold text-white">{{ __('ui.brand') }}</h1>
                    @endauth
                    <p class="mt-1 text-sm text-slate-400">{{ __('ui.feed_title') }}</p>
                </div>
            </div>

            <nav class="flex flex-wrap items-center gap-2" aria-label="{{ __('ui.brand') }}">
                @auth
                    @php
                        $unreadNotificationCount = auth()->user()->unreadNotifications()->count();
                    @endphp
                    <a href="{{ route('notifications.index') }}" class="relative inline-flex items-center gap-2 rounded-xl border border-[#827847]/70 px-4 py-2 text-sm font-semibold text-[#e3c96f] transition hover:bg-[#d4b85c]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                        <span aria-hidden="true">🔔</span>
                        <span>{{ __('ui.notifications_title') }}</span>
                        @if ($unreadNotificationCount > 0)
                            <span class="inline-flex min-w-5 items-center justify-center rounded-full bg-[#d4b85c] px-1.5 py-0.5 text-[10px] font-bold text-[#111827]">{{ $unreadNotificationCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('profile') }}" class="rounded-xl border border-[#827847]/70 px-4 py-2 text-sm font-semibold text-[#e3c96f] transition hover:bg-[#d4b85c]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                        {{ __('ui.my_profile') }}
                    </a>
                    <a href="{{ route('posts.create') }}" class="rounded-xl bg-[#d4b85c] px-4 py-2 text-sm font-bold text-[#151a20] transition hover:bg-[#e1c96e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#f2d779]">
                        {{ __('ui.create_post') }}
                    </a>
                    <a href="{{ route('my-posts') }}" class="rounded-xl border border-[#827847]/70 px-4 py-2 text-sm font-semibold text-[#e3c96f] transition hover:bg-[#d4b85c]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                        {{ __('ui.my_posts') }}
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-xl border border-slate-600 px-4 py-2 text-sm font-semibold text-slate-200 transition hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                            {{ __('ui.logout') }}
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl border border-[#827847]/70 px-4 py-2 text-sm font-semibold text-[#e3c96f] transition hover:bg-[#d4b85c]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                        {{ __('ui.login') }}
                    </a>
                    <a href="{{ route('register') }}" class="rounded-xl bg-[#d4b85c] px-4 py-2 text-sm font-bold text-[#151a20] transition hover:bg-[#e1c96e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#f2d779]">
                        {{ __('ui.create_account') }}
                    </a>
                @endauth
            </nav>
        </header>

        @auth
            @php
                $activeStrikeCount = auth()->user()->activeStrikes()->count();
            @endphp
            @if ($activeStrikeCount === 2)
                <div class="rounded-2xl border border-amber-500/60 bg-amber-500/10 px-4 py-3 text-sm font-semibold text-amber-100">
                    {{ __('ui.strike_warning_banner') }}
                </div>
            @endif
        @endauth

        <p class="px-1 text-xs text-slate-500">{{ __('ui.contact_click_recorded_note') }}</p>

        @forelse ($posts as $post)
            @php
                $images = $post->images;
                $imageCount = $images->count();
                $visibleImages = $imageCount >= 4 ? $images->take(4) : $images;
            @endphp
            <article class="overflow-hidden rounded-3xl border border-slate-700 bg-[#101b2a] shadow-xl shadow-black/20" data-post-card>
                <div class="flex items-center gap-3 p-5 sm:px-6 sm:py-5">
                    @if ($post->user->avatar_url)
                        <img src="{{ $post->user->avatar_url }}" alt="" width="48" height="48" class="size-12 rounded-full border border-slate-600 object-cover">
                    @else
                        <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-full border border-slate-600 bg-slate-800 text-lg font-bold text-[#e3c96f]" aria-hidden="true">
                            {{ mb_substr($post->user->name, 0, 1) }}
                        </span>
                    @endif
                    <div class="min-w-0">
                        <h2 class="truncate font-bold text-white">{{ $post->user->name }}</h2>
                        <time class="text-xs text-slate-400" datetime="{{ $post->published_at->toIso8601String() }}">
                            {{ $post->published_at->locale('ar')->diffForHumans() }}
                        </time>
                    </div>
                </div>

                <div class="px-5 pb-5 sm:px-6">
                    @if (\Illuminate\Support\Str::length($post->caption) > 360)
                        <p class="break-words whitespace-pre-line leading-8 text-slate-100">{{ \Illuminate\Support\Str::limit($post->caption, 360) }}</p>
                        <details class="mt-1 text-sm">
                            <summary class="w-fit cursor-pointer font-semibold text-[#e3c96f] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                                {{ __('ui.show_more') }}
                            </summary>
                            <p class="mt-2 break-words whitespace-pre-line leading-8 text-slate-100">{{ $post->caption }}</p>
                        </details>
                    @else
                        <p class="break-words whitespace-pre-line leading-8 text-slate-100">{{ $post->caption }}</p>
                    @endif
                </div>

                @if ($visibleImages->isNotEmpty())
                    <div @class([
                        'mx-4 mb-3 grid gap-1 overflow-hidden rounded-3xl bg-black/20',
                        'grid-cols-1' => $imageCount === 1,
                        'grid-cols-2' => $imageCount > 1,
                    ]) data-post-gallery>
                        @foreach ($visibleImages as $image)
                            @php
                                $tileClass = 'relative block overflow-hidden focus-visible:z-10 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#d4b85c]';
                                if ($imageCount === 3 && $loop->first) {
                                    $tileClass .= ' col-span-2';
                                }
                            @endphp
                            <a
                                href="{{ route('posts.images.show', $image) }}"
                                class="{{ $tileClass }}"
                                data-gallery-image
                                data-image-alt="{{ __('ui.open_post_image', ['number' => $loop->iteration]) }}"
                                aria-label="{{ __('ui.open_post_image', ['number' => $loop->iteration]) }}"
                            >
                                <img
                                    src="{{ route('posts.images.show', $image) }}"
                                    alt="{{ __('ui.post_image_alt', ['number' => $loop->iteration]) }}"
                                    width="{{ $image->width }}"
                                    height="{{ $image->height }}"
                                    class="{{ $imageCount === 1 ? 'max-h-[42rem] w-full object-contain' : 'aspect-square h-full w-full object-cover' }}"
                                    loading="lazy"
                                >
                                @if ($imageCount >= 4 && $loop->last)
                                    <span class="absolute inset-0 flex items-center justify-center bg-black/55 text-3xl font-bold text-white" aria-hidden="true">
                                        +{{ $imageCount - 3 }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif

                @include('posts._post-actions', ['post' => $post, 'inlineComments' => true])
            </article>
        @empty
            <div class="rounded-3xl border border-slate-700 bg-[#101b2a] p-10 text-center text-slate-300">
                <p>{{ __('ui.feed_empty') }}</p>
            </div>
        @endforelse

        <nav class="rounded-2xl border border-slate-700 bg-[#101b2a] p-4" aria-label="{{ __('ui.feed_title') }}">
            {{ $posts->links() }}
        </nav>
    </section>

    <dialog id="feed-lightbox" class="m-auto max-h-[92vh] max-w-[96vw] overflow-hidden rounded-2xl border border-slate-600 bg-[#101b2a] p-0 text-white backdrop:bg-black/85" aria-label="{{ __('ui.post_gallery') }}">
        <div class="flex items-center justify-between gap-4 border-b border-slate-700 px-4 py-3">
            <p data-gallery-counter class="text-sm text-slate-300" aria-live="polite"></p>
            <button type="button" data-gallery-close class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-[#d4b85c]">
                {{ __('ui.close_gallery') }}
            </button>
        </div>
        <div class="flex max-h-[calc(92vh-4rem)] items-center justify-center gap-2 p-2 sm:gap-4 sm:p-4">
            <button type="button" data-gallery-previous class="rounded-full bg-slate-800/90 px-3 py-3 text-lg hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-[#d4b85c]" aria-label="{{ __('ui.previous_image') }}">‹</button>
            <img data-gallery-current alt="" class="max-h-[calc(92vh-7rem)] max-w-[75vw] object-contain">
            <button type="button" data-gallery-next class="rounded-full bg-slate-800/90 px-3 py-3 text-lg hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-[#d4b85c]" aria-label="{{ __('ui.next_image') }}">›</button>
        </div>
    </dialog>
@endsection
