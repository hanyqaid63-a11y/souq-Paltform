@extends('layouts.app')

@section('title', __('ui.my_posts'))
@section('main_class', 'mx-auto w-full max-w-5xl px-4 py-8 sm:px-6')

@section('content')
    <section class="w-full space-y-6">
        <header class="flex flex-col gap-4 rounded-3xl border border-[#827847]/60 bg-[#101b2a] p-5 shadow-xl shadow-black/20 sm:flex-row sm:items-center sm:justify-between sm:p-7">
            <div>
                <a href="{{ route('home') }}" class="text-sm font-semibold text-[#e3c96f] hover:text-white">{{ __('ui.brand') }}</a>
                <h1 class="mt-2 text-2xl font-bold text-white sm:text-3xl">{{ __('ui.my_posts') }}</h1>
            </div>
            <a href="{{ route('posts.create') }}" class="rounded-xl bg-[#d4b85c] px-5 py-3 text-center font-bold text-[#151a20] transition hover:bg-[#e1c96e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#f2d779]">
                {{ __('ui.create_post') }}
            </a>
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
            <article class="overflow-hidden rounded-3xl border border-slate-700 bg-[#101b2a] shadow-xl shadow-black/20">
                @if ($post->images->isNotEmpty())
                    <div class="grid grid-cols-2 gap-1 sm:grid-cols-4">
                        @foreach ($post->images as $image)
                            <a href="{{ route('posts.images.show', $image) }}" class="block overflow-hidden focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[#d4b85c]">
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
                        <time class="text-xs text-slate-400" datetime="{{ $post->created_at->toIso8601String() }}">
                            {{ $post->created_at->timezone('Africa/Cairo')->format('Y-m-d H:i') }}
                        </time>
                    </div>

                    <p class="break-words whitespace-pre-line leading-8 text-slate-100">{{ $post->caption }}</p>

                    @can('viewContactMetrics', $post)
                        <div class="flex flex-wrap gap-x-6 gap-y-2 border-t border-slate-700 pt-4 text-sm text-slate-400" aria-label="{{ __('ui.post_contact_metrics') }}">
                            <p>{{ __('ui.post_contact_clicks') }}: <span class="font-semibold text-slate-200">{{ $post->contact_clicks_count }}</span></p>
                            <p>{{ __('ui.post_unique_interested_users') }}: <span class="font-semibold text-slate-200">{{ $post->unique_interested_users_count }}</span></p>
                        </div>
                    @endcan

                    @if ($post->rejection_reason)
                        <div class="rounded-xl border border-red-400/30 bg-red-950/20 p-4">
                            <h2 class="text-sm font-bold text-red-200">{{ __('ui.post_reason') }}</h2>
                            <p class="mt-2 break-words whitespace-pre-line text-sm leading-7 text-slate-200">{{ $post->rejection_reason }}</p>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('my-posts.destroy', $post) }}" onsubmit="return confirm(@json(__('ui.delete_post_confirmation')))" class="flex justify-end border-t border-slate-700 pt-4">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-xl border border-red-400/50 px-4 py-2 text-sm font-semibold text-red-200 transition hover:bg-red-950/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-300">
                            {{ __('ui.delete_post') }}
                        </button>
                    </form>
                </div>
            </article>
        @empty
            <div class="rounded-3xl border border-slate-700 bg-[#101b2a] p-10 text-center text-slate-300">
                <p>{{ __('ui.no_posts_yet') }}</p>
                <a href="{{ route('posts.create') }}" class="mt-5 inline-flex rounded-xl bg-[#d4b85c] px-5 py-3 font-bold text-[#151a20]">
                    {{ __('ui.create_post') }}
                </a>
            </div>
        @endforelse

        <div>{{ $posts->links() }}</div>
    </section>
@endsection
