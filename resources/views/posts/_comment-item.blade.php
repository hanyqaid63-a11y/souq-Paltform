@php($isReply = $isReply ?? false)
<article @class([
    'flex items-start gap-3 sm:gap-4',
    'rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface-elevated)] p-4 shadow-sm shadow-[var(--page-shadow)] sm:p-5' => ! $isReply,
    'rounded-xl border border-[var(--page-border)]/70 bg-[var(--page-surface-soft)]/60 p-3 sm:p-4' => $isReply,
]) data-comment-id="{{ $comment->id }}" data-comment-parent-id="{{ $comment->parent_id ?? '' }}" role="listitem">
    @if ($comment->user->avatar_url)
        <img src="{{ $comment->user->avatar_url }}" alt="" width="44" height="44" class="size-10 shrink-0 rounded-full border border-[var(--page-border)] object-cover sm:size-11">
    @else
        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-[var(--page-border)] bg-[var(--page-surface)] font-bold text-[var(--page-accent)] sm:size-11" aria-hidden="true">{{ mb_substr($comment->user->name, 0, 1) }}</span>
    @endif
    <div class="min-w-0 flex-1 text-start">
        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
            <h3 class="break-words text-sm font-bold text-[var(--page-text)]">{{ $comment->user->name }}</h3>
            <time class="text-xs text-[var(--page-text-muted)]" datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->locale('ar')->diffForHumans() }}</time>
        </div>
        <p class="mt-2 break-words whitespace-pre-line px-1 py-1 leading-7 text-[var(--page-text)]">{{ $comment->body }}</p>

        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-[var(--page-border)]/70 pt-2">
            @can('delete', $comment)
                <form method="POST" action="{{ route('comments.destroy', $comment) }}" data-comment-delete-form>
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="min-h-9 rounded-lg border border-[var(--page-danger)]/40 px-3 py-1.5 text-xs font-semibold text-[var(--page-danger)] transition hover:bg-[var(--page-danger)]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-danger)]">{{ __('ui.delete_comment') }}</button>
                </form>
            @endcan
        </div>

        @can('update', $comment)
            <details class="mt-2">
                <summary class="inline-flex min-h-9 w-fit cursor-pointer list-none items-center rounded-lg px-2 py-1.5 text-xs font-semibold text-[var(--page-accent-strong)] transition hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">{{ __('ui.edit_comment') }}</summary>
                <form method="POST" action="{{ route('comments.update', $comment) }}" data-comment-update-form class="mt-2 w-full max-w-md space-y-3 rounded-xl border border-[var(--page-border)] bg-[var(--page-surface-soft)]/50 p-3 sm:p-4">
                    @csrf
                    @method('PUT')
                    <label for="edit-comment-{{ $comment->id }}" class="text-xs font-semibold text-[var(--page-text)]">{{ __('ui.comment_label') }}</label>
                    <textarea id="edit-comment-{{ $comment->id }}" name="body" rows="3" maxlength="{{ (int) config('souq.comments.max_length') }}" required class="field-control w-full resize-y rounded-xl px-3 py-2 text-sm leading-7" aria-describedby="edit-comment-error-{{ $comment->id }}">{{ $comment->body }}</textarea>
                    <p id="edit-comment-error-{{ $comment->id }}" data-comment-edit-error class="text-sm text-[var(--page-danger)]" role="alert"></p>
                    <div class="flex justify-end">
                        <button type="submit" class="min-h-9 rounded-lg bg-[var(--page-accent)] px-3 py-2 text-xs font-bold text-[var(--page-accent-contrast)] transition hover:brightness-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">{{ __('ui.save_comment') }}</button>
                    </div>
                </form>
            </details>
        @endcan

        @can('report', $comment)
            <details class="mt-2">
                <summary class="inline-flex min-h-9 w-fit cursor-pointer list-none items-center rounded-lg px-2 py-1.5 text-xs font-semibold text-[var(--page-danger)] transition hover:bg-[var(--page-danger)]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-danger)]">{{ __('ui.report_content') }}</summary>
                <form method="POST" action="{{ route('comments.reports.store', $comment) }}" data-comment-report-form class="mt-2 w-full max-w-md space-y-3 rounded-xl border border-[var(--page-border)] bg-[var(--page-surface)] p-3 shadow-sm shadow-[var(--page-shadow)] sm:p-4">
                    @csrf
                    <label for="comment-report-{{ $comment->id }}" class="text-xs font-semibold text-[var(--page-text)]">{{ __('ui.report_reason') }}</label>
                    <textarea id="comment-report-{{ $comment->id }}" name="reason" rows="2" maxlength="2000" required class="field-control w-full resize-y rounded-xl px-3 py-2 text-sm leading-7" placeholder="{{ __('ui.report_reason_placeholder') }}"></textarea>
                    <div class="flex justify-end">
                        <button type="submit" formmethod="POST" class="min-h-9 rounded-lg border border-[var(--page-danger)]/50 px-3 py-2 text-xs font-semibold text-[var(--page-danger)] transition hover:bg-[var(--page-danger)]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-danger)]">{{ __('ui.submit_report') }}</button>
                    </div>
                </form>
            </details>
        @endcan

        @if (! $isReply && auth()->check())
            <details class="mt-2">
                <summary class="inline-flex min-h-9 w-fit cursor-pointer list-none items-center gap-1 rounded-lg px-2 py-1.5 text-xs font-semibold text-[var(--page-accent-strong)] transition hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                    {{ __('ui.reply_to_comment') }}
                    <span data-reply-count>({{ $comment->replies->count() }})</span>
                </summary>
                <form method="POST" action="{{ route('comments.replies.store', $comment) }}" data-comment-reply-form class="mt-2 space-y-3 rounded-xl border border-[var(--page-border)] bg-[var(--page-surface-soft)]/50 p-3 sm:p-4">
                    @csrf
                    <label for="reply-comment-{{ $comment->id }}" class="sr-only">{{ __('ui.reply_to_comment') }}</label>
                    <textarea id="reply-comment-{{ $comment->id }}" name="body" rows="2" maxlength="{{ (int) config('souq.comments.max_length') }}" required data-comment-input class="field-control max-h-36 min-h-20 w-full resize-y rounded-xl px-3 py-2 text-sm leading-7" aria-describedby="reply-error-{{ $comment->id }}" placeholder="{{ __('ui.comment_reply_placeholder') }}"></textarea>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <span data-comment-counter class="text-xs text-[var(--page-text-muted)]">0 / {{ (int) config('souq.comments.max_length') }}</span>
                        <button type="submit" class="min-h-9 rounded-lg bg-[var(--page-accent)] px-3 py-2 text-xs font-bold text-[var(--page-accent-contrast)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">{{ __('ui.send_reply') }}</button>
                    </div>
                    <p id="reply-error-{{ $comment->id }}" data-comment-error class="text-sm text-[var(--page-danger)]" role="alert"></p>
                </form>
            </details>
        @endif

        @if (! $isReply)
            <section class="mt-3 space-y-2 border-s-2 border-[var(--page-border)] ps-3" data-replies-empty-text="{{ __('ui.no_comment_replies') }}" aria-label="{{ __('ui.comment_replies') }}">
                <p data-replies-empty @class(['text-xs text-[var(--page-text-muted)]' => $comment->replies->isEmpty(), 'hidden' => $comment->replies->isNotEmpty()])>{{ __('ui.no_comment_replies') }}</p>
                <div data-replies-list role="list" class="space-y-2">
                    @foreach ($comment->replies as $reply)
                        @include('posts._comment-item', ['comment' => $reply, 'isReply' => true])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</article>