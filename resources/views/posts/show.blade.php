@extends('layouts.app')

@section('title', __('ui.post_detail_title'))
@section('main_class', 'mx-auto w-full max-w-4xl px-4 py-6 sm:px-6 sm:py-8')

@section('content')
    <section class="w-full space-y-6">
        <header class="flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="text-sm font-semibold text-[var(--page-accent-strong)] hover:text-[var(--page-accent)]">{{ __('ui.brand') }}</a>
            <a href="{{ route('home') }}" class="rounded-xl border border-[var(--page-border)] bg-[var(--page-surface)] px-4 py-2 text-sm font-semibold text-[var(--page-text)] shadow-sm transition hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">{{ __('ui.back_to_feed') }}</a>
        </header>

        @php
            $images = $post->images;
            $imageCount = $images->count();
            $visibleImages = $imageCount >= 4 ? $images->take(4) : $images;
        @endphp
        <article class="overflow-visible rounded-3xl border border-[var(--page-border)] bg-[var(--page-surface)] shadow-xl shadow-[var(--page-shadow)]" data-post-card>
            <div class="flex items-center gap-3 p-5 sm:px-6 sm:py-5">
                @if ($post->user->avatar_url)
                    <img src="{{ $post->user->avatar_url }}" alt="" width="48" height="48" class="size-12 rounded-full border border-[var(--page-border)] object-cover">
                @else
                    <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-full border border-[var(--page-border)] bg-[var(--page-surface-soft)] text-lg font-bold text-[var(--page-accent)]" aria-hidden="true">{{ mb_substr($post->user->name, 0, 1) }}</span>
                @endif
                <div class="min-w-0">
                    <h2 class="truncate font-bold text-[var(--page-text)]">{{ $post->user->name }}</h2>
                    <time class="text-xs text-[var(--page-text-muted)]" datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->locale('ar')->diffForHumans() }}</time>
                </div>
            </div>

            <div class="px-5 pb-5 sm:px-6">
                @if (\Illuminate\Support\Str::length($post->caption) > 360)
                    <p class="break-words whitespace-pre-line leading-8 text-[var(--page-text)]">{{ \Illuminate\Support\Str::limit($post->caption, 360) }}</p>
                    <details class="mt-1 text-sm">
                        <summary class="w-fit cursor-pointer font-semibold text-[var(--page-accent-strong)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">{{ __('ui.show_more') }}</summary>
                        <p class="mt-2 break-words whitespace-pre-line leading-8 text-[var(--page-text)]">{{ $post->caption }}</p>
                    </details>
                @else
                    <p class="break-words whitespace-pre-line leading-8 text-[var(--page-text)]">{{ $post->caption }}</p>
                @endif
            </div>

            @if ($visibleImages->isNotEmpty())
                <div @class([
                    'mx-4 mb-3 grid gap-1 overflow-hidden rounded-3xl bg-[var(--page-surface-soft)]',
                    'grid-cols-1' => $imageCount === 1,
                    'grid-cols-2' => $imageCount > 1,
                ]) data-post-gallery>
                    @foreach ($visibleImages as $image)
                        @php
                            $tileClass = 'relative block overflow-hidden focus-visible:z-10 focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[var(--page-accent)]';
                            if ($imageCount === 3 && $loop->first) {
                                $tileClass .= ' col-span-2';
                            }
                        @endphp
                        <a href="{{ route('posts.images.show', $image) }}" data-gallery-image data-image-alt="{{ __('ui.open_post_image', ['number' => $loop->iteration]) }}" aria-label="{{ __('ui.open_post_image', ['number' => $loop->iteration]) }}" class="{{ $tileClass }}">
                            <img src="{{ route('posts.images.show', $image) }}" alt="{{ __('ui.post_image_alt', ['number' => $loop->iteration]) }}" width="{{ $image->width }}" height="{{ $image->height }}" class="{{ $imageCount === 1 ? 'max-h-[42rem] w-full object-contain' : 'aspect-square h-full w-full object-cover' }}" loading="lazy">
                            @if ($imageCount >= 4 && $loop->last)
                                <span class="absolute inset-0 flex items-center justify-center bg-black/55 text-3xl font-bold text-white" aria-hidden="true">+{{ $imageCount - 3 }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif

            @include('posts._post-actions', ['post' => $post, 'inlineComments' => false])
        </article>

        <section id="comments" data-inline-comments data-comments-loaded="true" class="scroll-mt-6 space-y-5 rounded-3xl border border-[var(--page-border)] bg-[var(--page-surface)] p-5 shadow-xl shadow-[var(--page-shadow)] sm:p-7" aria-labelledby="comments-heading">
            <div class="flex items-center justify-between gap-3">
                <h1 id="comments-heading" class="text-xl font-bold text-[var(--page-text)]">{{ __('ui.comments_heading') }}</h1>
                <span class="text-sm text-[var(--page-text-muted)]">{{ $post->visible_comments_count }}</span>
            </div>

            @if (session('status'))
                <p class="rounded-xl border border-[var(--page-success)]/40 bg-[var(--page-success)]/10 px-4 py-3 text-sm text-[var(--page-success)]" role="status">{{ session('status') }}</p>
            @endif

            @auth
                @include('posts._comment-form', ['post' => $post])
            @else
                <p class="border-b border-[var(--page-border)] pb-5 text-sm text-[var(--page-text-muted)]"><a href="{{ route('login', ['comment_post' => $post->id]) }}" class="font-semibold text-[var(--page-accent-strong)] underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">{{ __('ui.login_to_comment') }}</a></p>
            @endauth

            <div data-comment-list role="list" aria-live="polite" aria-busy="false" class="grid gap-3">
                @forelse ($comments as $comment)
                    @include('posts._comment-item', ['comment' => $comment])
                @empty
                    <p class="py-3 text-sm text-[var(--page-text-muted)]">{{ __('ui.no_comments') }}</p>
                @endforelse
            </div>

            {{ $comments->fragment('comments')->links() }}
        </section>
    </section>

    <dialog id="feed-lightbox" class="m-auto max-h-[92vh] max-w-[96vw] overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] p-0 text-[var(--page-text)] shadow-2xl shadow-[var(--page-shadow)] backdrop:bg-black/70" aria-label="{{ __('ui.post_gallery') }}">
        <div class="flex items-center justify-between gap-4 border-b border-[var(--page-border)] px-4 py-3">
            <p data-gallery-counter class="text-sm text-[var(--page-text-muted)]" aria-live="polite"></p>
            <button type="button" data-gallery-close class="rounded-lg px-3 py-2 text-sm font-semibold text-[var(--page-text)] hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]">{{ __('ui.close_gallery') }}</button>
        </div>
        <div class="flex max-h-[calc(92vh-4rem)] items-center justify-center gap-2 p-2 sm:gap-4 sm:p-4">
            <button type="button" data-gallery-previous class="rounded-full bg-[var(--page-surface-soft)] px-3 py-3 text-lg text-[var(--page-text)] hover:bg-[var(--page-border)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]" aria-label="{{ __('ui.previous_image') }}">‹</button>
            <img data-gallery-current alt="" class="max-h-[calc(92vh-7rem)] max-w-[75vw] object-contain">
            <button type="button" data-gallery-next class="rounded-full bg-[var(--page-surface-soft)] px-3 py-3 text-lg text-[var(--page-text)] hover:bg-[var(--page-border)] focus-visible:outline-2 focus-visible:outline-[var(--page-accent)]" aria-label="{{ __('ui.next_image') }}">›</button>
        </div>
    </dialog>

@endsection