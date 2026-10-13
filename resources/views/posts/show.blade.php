@extends('layouts.app')

@section('title', __('ui.post_detail_title'))
@section('main_class', 'mx-auto w-full max-w-4xl px-4 py-6 sm:px-6 sm:py-8')

@section('content')
    <section class="w-full space-y-6">
        <header class="flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="text-sm font-semibold text-[#e3c96f] hover:text-white">{{ __('ui.brand') }}</a>
            <a href="{{ route('home') }}" class="rounded-xl border border-slate-600 px-4 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">{{ __('ui.back_to_feed') }}</a>
        </header>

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
                    <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-full border border-slate-600 bg-slate-800 text-lg font-bold text-[#e3c96f]" aria-hidden="true">{{ mb_substr($post->user->name, 0, 1) }}</span>
                @endif
                <div class="min-w-0">
                    <h2 class="truncate font-bold text-white">{{ $post->user->name }}</h2>
                    <time class="text-xs text-slate-400" datetime="{{ $post->published_at->toIso8601String() }}">{{ $post->published_at->locale('ar')->diffForHumans() }}</time>
                </div>
            </div>

            <div class="px-5 pb-5 sm:px-6">
                @if (\Illuminate\Support\Str::length($post->caption) > 360)
                    <p class="break-words whitespace-pre-line leading-8 text-slate-100">{{ \Illuminate\Support\Str::limit($post->caption, 360) }}</p>
                    <details class="mt-1 text-sm">
                        <summary class="w-fit cursor-pointer font-semibold text-[#e3c96f] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">{{ __('ui.show_more') }}</summary>
                        <p class="mt-2 break-words whitespace-pre-line leading-8 text-slate-100">{{ $post->caption }}</p>
                    </details>
                @else
                    <p class="break-words whitespace-pre-line leading-8 text-slate-100">{{ $post->caption }}</p>
                @endif
            </div>

            @if ($visibleImages->isNotEmpty())
                <div @class([
                    'grid gap-1 overflow-hidden bg-black/20',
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
                        <a href="{{ route('posts.images.show', $image) }}" data-gallery-image data-image-alt="{{ __('ui.open_post_image', ['number' => $loop->iteration]) }}" aria-label="{{ __('ui.open_post_image', ['number' => $loop->iteration]) }}" class="{{ $tileClass }}">
                            <img src="{{ route('posts.images.show', $image) }}" alt="{{ __('ui.post_image_alt', ['number' => $loop->iteration]) }}" width="{{ $image->width }}" height="{{ $image->height }}" class="{{ $imageCount === 1 ? 'max-h-[42rem] w-full object-contain' : 'aspect-square h-full w-full object-cover' }}" loading="lazy">
                            @if ($imageCount >= 4 && $loop->last)
                                <span class="absolute inset-0 flex items-center justify-center bg-black/55 text-3xl font-bold text-white" aria-hidden="true">+{{ $imageCount - 3 }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endif

            @if (! auth()->check() || auth()->id() !== $post->user_id)
                <div class="space-y-2 border-t border-slate-700 px-5 py-4 sm:px-6">
                    <form method="POST" action="{{ route('posts.contact', $post) }}" target="_blank" rel="noopener noreferrer">
                        @csrf
                        <button type="submit" formtarget="_blank" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-[#25D366] px-5 py-3 font-bold text-[#062b17] transition hover:bg-[#51df83] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#86efac]">
                            <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5 fill-current">
                                <path d="M12.04 2a9.87 9.87 0 0 0-8.47 14.95L2 22l5.2-1.36A9.93 9.93 0 1 0 12.04 2Zm0 18.02a8.06 8.06 0 0 1-4.11-1.12l-.3-.18-3.08.8.82-3-.2-.31a8.1 8.1 0 1 1 6.87 3.81Zm4.44-6.07c-.24-.12-1.43-.7-1.65-.78-.22-.08-.38-.12-.54.12-.16.24-.62.78-.76.94-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.43-1.34-1.67-.14-.24-.02-.37.1-.49.11-.11.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.2-.47-.4-.4-.54-.4h-.46c-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2s.86 2.32.98 2.48c.12.16 1.69 2.58 4.1 3.62.57.25 1.02.4 1.37.52.58.18 1.1.16 1.51.1.46-.07 1.43-.58 1.63-1.14.2-.56.2-1.04.14-1.14-.06-.1-.22-.16-.46-.28Z"/>
                            </svg>
                            {{ __('ui.contact_via_whatsapp') }}
                        </button>
                    </form>
                    <p class="text-center text-xs text-slate-500">{{ __('ui.contact_click_recorded_note') }}</p>
                </div>
            @endif
            <div class="border-t border-slate-700 px-5 py-3 sm:px-6">
                <a href="#comments" class="text-sm font-semibold text-[#e3c96f] hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                    {{ __('ui.post_comments', ['count' => $post->visible_comments_count]) }}
                </a>
            </div>
        </article>

        <section id="comments" class="scroll-mt-6 space-y-5 rounded-3xl border border-slate-700 bg-[#101b2a] p-5 shadow-xl shadow-black/20 sm:p-7" aria-labelledby="comments-heading">
            <div class="flex items-center justify-between gap-3">
                <h1 id="comments-heading" class="text-xl font-bold text-white">{{ __('ui.comments_heading') }}</h1>
                <span class="text-sm text-slate-400">{{ $post->visible_comments_count }}</span>
            </div>

            @if (session('status'))
                <p class="rounded-xl border border-emerald-400/40 bg-emerald-950/30 px-4 py-3 text-sm text-emerald-200" role="status">{{ session('status') }}</p>
            @endif

            @auth
                <form method="POST" action="{{ route('posts.comments.store', $post) }}" class="space-y-3 border-b border-slate-700 pb-5">
                    @csrf
                    <div class="flex items-center justify-between gap-3">
                        <label for="comment-body" class="text-sm font-semibold text-slate-100">{{ __('ui.comment_label') }}</label>
                        <span id="comment-count" class="text-xs text-slate-400" aria-live="polite">0 / {{ (int) config('souq.comments.max_length') }}</span>
                    </div>
                    <textarea id="comment-body" name="body" rows="4" maxlength="{{ (int) config('souq.comments.max_length') }}" required aria-invalid="{{ $errors->has('body') ? 'true' : 'false' }}" aria-describedby="comment-hint comment-error" class="field-control w-full rounded-xl px-4 py-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]" placeholder="{{ __('ui.comment_placeholder') }}">{{ old('body') }}</textarea>
                    <p id="comment-hint" class="text-xs text-slate-400">{{ __('ui.comment_plain_text_hint') }}</p>
                    <p id="comment-error" class="min-h-5 text-sm text-red-300" role="alert">{{ $errors->first('body') }}</p>
                    <button type="submit" class="rounded-xl bg-[#d4b85c] px-5 py-3 font-bold text-[#151a20] transition hover:bg-[#e1c96e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#f2d779]">{{ __('ui.add_comment') }}</button>
                </form>
            @else
                <p class="border-b border-slate-700 pb-5 text-sm text-slate-300"><a href="{{ route('login') }}" class="font-semibold text-[#e3c96f] underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">{{ __('ui.login_to_comment') }}</a></p>
            @endauth

            <div class="divide-y divide-slate-700">
                @forelse ($comments as $comment)
                    <article class="flex gap-3 py-5 first:pt-0 last:pb-0">
                        @if ($comment->user->avatar_url)
                            <img src="{{ $comment->user->avatar_url }}" alt="" width="40" height="40" class="size-10 shrink-0 rounded-full border border-slate-600 object-cover">
                        @else
                            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-slate-600 bg-slate-800 font-bold text-[#e3c96f]" aria-hidden="true">{{ mb_substr($comment->user->name, 0, 1) }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                                <h2 class="break-words font-semibold text-white">{{ $comment->user->name }}</h2>
                                <time class="text-xs text-slate-400" datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->locale('ar')->diffForHumans() }}</time>
                            </div>
                            <p class="mt-2 break-words whitespace-pre-line leading-7 text-slate-200">{{ $comment->body }}</p>
                            @can('delete', $comment)
                                <form method="POST" action="{{ route('comments.destroy', $comment) }}" onsubmit="return confirm(@json(__('ui.comment_delete_confirmation')))" class="mt-3">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-red-400/40 px-3 py-1.5 text-xs font-semibold text-red-200 hover:bg-red-950/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-300">{{ __('ui.delete_comment') }}</button>
                                </form>
                            @endcan
                        </div>
                    </article>
                @empty
                    <p class="py-3 text-sm text-slate-400">{{ __('ui.no_comments') }}</p>
                @endforelse
            </div>

            {{ $comments->fragment('comments')->links() }}
        </section>
    </section>

    <dialog id="feed-lightbox" class="m-auto max-h-[92vh] max-w-[96vw] overflow-hidden rounded-2xl border border-slate-600 bg-[#101b2a] p-0 text-white backdrop:bg-black/85" aria-label="{{ __('ui.post_gallery') }}">
        <div class="flex items-center justify-between gap-4 border-b border-slate-700 px-4 py-3">
            <p data-gallery-counter class="text-sm text-slate-300" aria-live="polite"></p>
            <button type="button" data-gallery-close class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-[#d4b85c]">{{ __('ui.close_gallery') }}</button>
        </div>
        <div class="flex max-h-[calc(92vh-4rem)] items-center justify-center gap-2 p-2 sm:gap-4 sm:p-4">
            <button type="button" data-gallery-previous class="rounded-full bg-slate-800/90 px-3 py-3 text-lg hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-[#d4b85c]" aria-label="{{ __('ui.previous_image') }}">‹</button>
            <img data-gallery-current alt="" class="max-h-[calc(92vh-7rem)] max-w-[75vw] object-contain">
            <button type="button" data-gallery-next class="rounded-full bg-slate-800/90 px-3 py-3 text-lg hover:bg-slate-700 focus-visible:outline-2 focus-visible:outline-[#d4b85c]" aria-label="{{ __('ui.next_image') }}">›</button>
        </div>
    </dialog>

    @auth
        <script>
            (() => {
                const body = document.querySelector('#comment-body');
                const count = document.querySelector('#comment-count');
                if (!body || !count) return;
                const updateCount = () => { count.textContent = `${Array.from(body.value).length} / ${body.maxLength}`; };
                body.addEventListener('input', updateCount);
                updateCount();
            })();
        </script>
    @endauth
@endsection