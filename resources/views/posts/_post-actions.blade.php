@php
    $commentsPanelId = 'post-'.$post->id.'-comments';
@endphp
<div class="grid grid-cols-3 items-center border-t border-[var(--page-border)] px-3 py-2" dir="ltr" role="group" aria-label="{{ __('ui.post_actions') }}">
    <div class="flex justify-center">
        @if (! auth()->check() || auth()->id() !== $post->user_id)
            <form method="POST" action="{{ route('posts.contact', $post) }}" target="_blank" rel="noopener noreferrer">
                @csrf
                <button type="submit" formtarget="_blank" aria-label="{{ __('ui.contact_via_whatsapp') }}" title="{{ __('ui.contact_via_whatsapp') }}" class="inline-flex size-11 min-h-11 min-w-11 items-center justify-center rounded-full text-[#25D366] transition hover:bg-[#25D366]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#25D366]">
                    <svg aria-hidden="true" viewBox="0 0 24 24" class="size-6 fill-current">
                        <path d="M12.04 2a9.87 9.87 0 0 0-8.47 14.95L2 22l5.2-1.36A9.93 9.93 0 1 0 12.04 2Zm0 18.02a8.06 8.06 0 0 1-4.11-1.12l-.3-.18-3.08.8.82-3-.2-.31a8.1 8.1 0 1 1 6.87 3.81Zm4.44-6.07c-.24-.12-1.43-.7-1.65-.78-.22-.08-.38-.12-.54.12-.16.24-.62.78-.76.94-.14.16-.28.18-.52.06-.24-.12-1.02-.38-1.94-1.2-.72-.64-1.2-1.43-1.34-1.67-.14-.24-.02-.37.1-.49.11-.11.24-.28.36-.42.12-.14.16-.24.24-.4.08-.16.04-.3-.02-.42-.06-.12-.54-1.3-.74-1.78-.2-.47-.4-.4-.54-.4h-.46c-.16 0-.42.06-.64.3-.22.24-.84.82-.84 2s.86 2.32.98 2.48c.12.16 1.69 2.58 4.1 3.62.57.25 1.02.4 1.37.52.58.18 1.1.16 1.51.1.46-.07 1.43-.58 1.63-1.14.2-.56.2-1.04.14-1.14-.06-.1-.22-.16-.46-.28Z"/>
                    </svg>
                </button>
            </form>
        @else
            <span class="size-11" aria-hidden="true"></span>
        @endif
    </div>
    <div class="flex justify-center">
        <a
            href="{{ $inlineComments ? route('posts.show', $post).'#comments' : '#comments' }}"
            aria-label="{{ __('ui.post_comments', ['count' => $post->visible_comments_count]) }}"
            title="{{ __('ui.comments_heading') }}"
            @if ($inlineComments)
                data-comments-toggle
                data-comments-url="{{ route('posts.comments.index', $post) }}"
                aria-expanded="false"
                aria-controls="{{ $commentsPanelId }}"
            @else
                aria-expanded="true"
                aria-controls="comments"
            @endif
            class="inline-flex min-h-11 min-w-16 items-center justify-center gap-2 rounded-full px-3 text-[var(--page-text)] transition hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]"
        >
            <svg aria-hidden="true" viewBox="0 0 24 24" class="size-5 fill-none stroke-current" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M7 18.5 3.5 21v-5.2A8.5 8.5 0 1 1 7 18.5Z"/>
                <path stroke-linecap="round" d="M8 10h8M8 13.5h5"/>
            </svg>
            <span data-comment-count>{{ $post->visible_comments_count }}</span>
        </a>
    </div>
    <div class="flex justify-center">
        @auth
            <details class="relative">
                <summary class="inline-flex min-h-11 cursor-pointer items-center justify-center rounded-full px-3 text-sm font-semibold text-[var(--page-danger)] hover:bg-[var(--page-danger)]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-danger)]">{{ __('ui.report_content') }}</summary>
                <form method="POST" action="{{ route('posts.reports.store', $post) }}" class="absolute end-0 top-full z-20 mt-2 w-72 space-y-2 rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] p-4 text-start shadow-xl shadow-[var(--page-shadow)]">
                    @csrf
                    <label for="post-report-{{ $post->id }}" class="block text-xs font-semibold text-[var(--page-text)]">{{ __('ui.report_reason') }}</label>
                    <textarea id="post-report-{{ $post->id }}" name="reason" rows="3" maxlength="2000" required class="field-control w-full rounded-xl px-3 py-2 text-sm" placeholder="{{ __('ui.report_reason_placeholder') }}"></textarea>
                    <button type="submit" class="rounded-lg border border-[var(--page-danger)]/50 px-3 py-2 text-xs font-semibold text-[var(--page-danger)] hover:bg-[var(--page-danger)]/10">{{ __('ui.submit_report') }}</button>
                </form>
            </details>
        @else
            <span class="size-11" aria-hidden="true"></span>
        @endauth
    </div>
</div>

@if ($inlineComments)
    <section id="{{ $commentsPanelId }}" data-inline-comments hidden class="border-t border-[var(--page-border)]">
        <div data-comment-list role="list" aria-live="polite" aria-busy="false" class="divide-y divide-[var(--page-border)] px-4 sm:px-5"></div>
        <p data-comments-load-error class="hidden px-4 py-3 text-sm text-red-300 sm:px-5" role="alert"></p>
        <div class="px-4 py-3 text-center sm:px-5">
            <button type="button" data-comments-more hidden class="min-h-11 rounded-lg px-4 text-sm font-semibold text-[var(--page-accent)] underline underline-offset-4 hover:text-[var(--page-text)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">{{ __('ui.show_more') }}</button>
        </div>
        @auth
            @include('posts._comment-form', ['post' => $post])
        @else
            <p class="border-t border-[var(--page-border)] px-4 py-4 text-sm text-[var(--page-text-muted)] sm:px-5">
                <a href="{{ route('login', ['comment_post' => $post->id]) }}" class="font-semibold text-[var(--page-accent)] underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">{{ __('ui.login_to_comment') }}</a>
            </p>
        @endauth
    </section>
@endif