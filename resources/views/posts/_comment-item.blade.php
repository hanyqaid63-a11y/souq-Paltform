<article class="flex gap-3 py-4 first:pt-0 last:pb-0" data-comment-id="{{ $comment->id }}" role="listitem">
    @if ($comment->user->avatar_url)
        <img src="{{ $comment->user->avatar_url }}" alt="" width="40" height="40" class="size-10 shrink-0 rounded-full border border-[var(--page-border)] object-cover">
    @else
        <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-[var(--page-border)] bg-[var(--page-surface-soft)] font-bold text-[var(--page-accent)]" aria-hidden="true">{{ mb_substr($comment->user->name, 0, 1) }}</span>
    @endif
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
            <h3 class="break-words font-semibold text-[var(--page-text)]">{{ $comment->user->name }}</h3>
            <time class="text-xs text-[var(--page-text-muted)]" datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->locale('ar')->diffForHumans() }}</time>
        </div>
        <p class="mt-2 break-words whitespace-pre-line leading-7 text-[var(--page-text)]">{{ $comment->body }}</p>
        @can('update', $comment)
            <details class="mt-3">
                <summary class="w-fit cursor-pointer text-xs font-semibold text-[var(--page-accent)] underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">{{ __('ui.edit_comment') }}</summary>
                <form method="POST" action="{{ route('comments.update', $comment) }}" data-comment-update-form class="mt-3 space-y-2">
                    @csrf
                    @method('PUT')
                    <label for="edit-comment-{{ $comment->id }}" class="sr-only">{{ __('ui.comment_label') }}</label>
                    <textarea id="edit-comment-{{ $comment->id }}" name="body" rows="3" maxlength="{{ (int) config('souq.comments.max_length') }}" required class="field-control w-full rounded-xl px-3 py-2 text-sm" aria-describedby="edit-comment-error-{{ $comment->id }}">{{ $comment->body }}</textarea>
                    <p id="edit-comment-error-{{ $comment->id }}" data-comment-edit-error class="text-sm text-[var(--page-danger)]" role="alert"></p>
                    <button type="submit" class="rounded-lg bg-[var(--page-accent)] px-3 py-2 text-xs font-bold text-[var(--page-accent-contrast)]">{{ __('ui.save_comment') }}</button>
                </form>
            </details>
        @endcan
        @can('delete', $comment)
            <form method="POST" action="{{ route('comments.destroy', $comment) }}" data-comment-delete-form class="mt-3">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg border border-[var(--page-danger)]/40 px-3 py-1.5 text-xs font-semibold text-[var(--page-danger)] hover:bg-[var(--page-danger)]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-danger)]">{{ __('ui.delete_comment') }}</button>
            </form>
        @endcan
        @auth
            <details class="mt-3">
                <summary class="w-fit cursor-pointer text-xs font-semibold text-[var(--page-danger)] underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-danger)]">{{ __('ui.report_content') }}</summary>
                <form method="POST" action="{{ route('comments.reports.store', $comment) }}" class="mt-3 space-y-2">
                    @csrf
                    <label for="comment-report-{{ $comment->id }}" class="text-xs font-semibold text-[var(--page-text)]">{{ __('ui.report_reason') }}</label>
                    <textarea id="comment-report-{{ $comment->id }}" name="reason" rows="2" maxlength="2000" required class="field-control w-full rounded-xl px-3 py-2 text-sm" placeholder="{{ __('ui.report_reason_placeholder') }}"></textarea>
                    <button type="submit" formmethod="POST" class="rounded-lg border border-[var(--page-danger)]/50 px-3 py-2 text-xs font-semibold text-[var(--page-danger)] hover:bg-[var(--page-danger)]/10">{{ __('ui.submit_report') }}</button>
                </form>
            </details>
        @endauth
    </div>
</article>