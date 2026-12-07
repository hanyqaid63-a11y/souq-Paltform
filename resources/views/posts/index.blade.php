@extends('layouts.app')

@section('title', __('ui.my_posts'))
@section('main_class', 'mx-auto w-full max-w-5xl px-4 py-8 sm:px-6')

@section('content')
    <section class="w-full space-y-6">
        <header class="flex flex-col gap-4 rounded-[26px] border border-[var(--page-border)] bg-[var(--page-surface)] p-5 shadow-xl shadow-[var(--page-shadow)] sm:flex-row sm:items-center sm:justify-between sm:p-7">
            <div class="flex-1">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-full border border-[var(--page-accent)]/30 bg-[var(--page-surface)]/80 px-3 py-1.5 text-xs font-bold tracking-wide text-[var(--page-accent-strong)] transition hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                    <span class="size-2 rounded-full bg-[var(--page-accent)]" aria-hidden="true"></span>
                    الرئيسية
                </a>
                <h1 class="mt-2 text-2xl font-bold text-[var(--page-text)] sm:text-3xl">{{ __('ui.my_posts') }}</h1>
            </div>
            @if ($posts->isNotEmpty())
                <div class="flex justify-end">
                    <a href="{{ route('posts.create') }}" class="inline-flex rounded-xl bg-[var(--page-accent)] px-5 py-3 text-center font-bold text-[var(--page-accent-contrast)] transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                        {{ __('ui.create_post') }}
                    </a>
                </div>
            @endif
        </header>

        @if (session('status'))
            <p class="rounded-xl border border-emerald-400/40 bg-emerald-950/30 px-4 py-3 text-sm text-emerald-200" role="status">
                {{ session('status') }}
            </p>
        @endif

        @forelse ($posts as $post)
            @php
                $status = $post->status->value;
                $statusColor = match ($status) {
                    'published' => 'border-emerald-400/40 bg-emerald-950/30 text-emerald-200',
                    'rejected', 'removed' => 'border-red-400/40 bg-red-950/30 text-red-200',
                    default => 'border-amber-300/40 bg-amber-950/30 text-amber-200',
                };
            @endphp
            <article class="overflow-hidden rounded-[26px] border border-[var(--page-border)] bg-[var(--page-surface)] shadow-xl shadow-[var(--page-shadow)]">
                @if ($post->images->isNotEmpty())
                    <div class="grid grid-cols-2 gap-1 sm:grid-cols-4">
                        @foreach ($post->images as $image)
                            <a href="{{ route('posts.images.show', $image) }}" class="block overflow-hidden focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[var(--page-accent)]">
                                <img
                                    src="{{ route('posts.images.show', $image) }}"
                                    alt="{{ __('ui.post_image_alt', ['number' => $loop->iteration]) }}"
                                    class="aspect-square w-full object-cover transition hover:scale-[1.02]"
                                    loading="lazy"
                                >
                            </a>
                        @endforeach
                    </div>
                @endif

                <div class="space-y-4 p-5 sm:p-7">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold {{ $statusColor }}">
                            {{ __('ui.post_status_'.$status) }}
                        </span>
                        <time class="text-xs text-[var(--page-text-muted)]" datetime="{{ $post->created_at->toIso8601String() }}">
                            {{ $post->created_at->timezone('Africa/Cairo')->format('Y-m-d H:i') }}
                        </time>
                    </div>

                    @if ($post->governorate)
                        <p class="text-sm font-semibold text-[var(--page-accent-strong)]">{{ __('ui.governorate') }}: {{ $post->governorate->label() }}</p>
                    @endif

                    <p class="break-words whitespace-pre-line leading-8 text-[var(--page-text)]">{{ $post->caption }}</p>

                    @can('viewContactMetrics', $post)
                        <div class="flex flex-wrap gap-x-6 gap-y-2 border-t border-[var(--page-border)] pt-4 text-sm text-[var(--page-text-muted)]" aria-label="{{ __('ui.post_contact_metrics') }}">
                            <p>{{ __('ui.post_contact_clicks') }}: <span class="font-semibold text-[var(--page-text)]">{{ $post->contact_clicks_count }}</span></p>
                            <p>{{ __('ui.post_unique_interested_users') }}: <span class="font-semibold text-[var(--page-text)]">{{ $post->unique_interested_users_count }}</span></p>
                        </div>
                    @endcan

                    @if ($post->rejection_reason)
                        <div class="rounded-xl border border-red-400/30 bg-red-950/20 p-4">
                            <h2 class="text-sm font-bold text-red-200">{{ __('ui.post_reason') }}</h2>
                            <p class="mt-2 break-words whitespace-pre-line text-sm leading-7 text-slate-200">{{ $post->rejection_reason }}</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('my-posts.destroy', $post) }}" onsubmit="return confirm(@json(__('ui.delete_post_confirmation')))" class="flex justify-end border-t border-[var(--page-border)] pt-4">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-xl border border-red-400/50 px-4 py-2 text-sm font-semibold text-red-200 transition hover:bg-red-950/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-300">
                            {{ __('ui.delete_post') }}
                        </button>
                    </form>
                </div>
            </article>
        @empty
            <div class="rounded-[26px] border border-[var(--page-border)] bg-[var(--page-surface)] px-6 py-10 text-center shadow-xl shadow-[var(--page-shadow)]">
                <p class="text-base text-[var(--page-text)]">{{ __('ui.no_posts_yet') }}</p>
                <div class="mt-6 flex justify-center">
                    <a href="{{ route('posts.create') }}" class="inline-flex rounded-xl bg-[var(--page-accent)] px-5 py-3 font-bold text-[var(--page-accent-contrast)] transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                        {{ __('ui.create_post') }}
                    </a>
                </div>
            </div>
        @endforelse

        <div>{{ $posts->links() }}</div>
    </section>
@endsection
