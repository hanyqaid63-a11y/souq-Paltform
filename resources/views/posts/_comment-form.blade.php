<form method="POST" action="{{ route('posts.comments.store', $post) }}" data-comment-form class="border-t border-[var(--page-border)] px-4 py-4 sm:px-5">
    @csrf
    <div class="space-y-3 rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface-soft)] p-3 sm:p-4">
        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
            <label for="comment-body-{{ $post->id }}" class="text-sm font-semibold text-[var(--page-text)]">{{ __('ui.comment_label') }}</label>
            <p class="text-xs text-[var(--page-text-muted)]">{{ __('ui.comment_plain_text_hint') }}</p>
        </div>
        <div class="min-w-0">
            <textarea
                id="comment-body-{{ $post->id }}"
                name="body"
                rows="1"
                maxlength="{{ (int) config('souq.comments.max_length') }}"
                required
                data-comment-input
                aria-describedby="comment-hint-{{ $post->id }} comment-error-{{ $post->id }}"
                class="field-control max-h-36 min-h-20 w-full resize-none rounded-xl px-4 py-3 leading-7 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]"
                placeholder="{{ __('ui.comment_placeholder') }}"
            >{{ old('body') }}</textarea>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <span data-comment-counter class="text-xs text-[var(--page-text-muted)]" aria-live="polite">{{ mb_strlen(old('body', '')) }} / {{ (int) config('souq.comments.max_length') }}</span>
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[var(--page-accent)] px-5 font-bold text-[var(--page-accent-contrast)] shadow-sm transition hover:-translate-y-px hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)] disabled:cursor-not-allowed disabled:opacity-60">
                {{ __('ui.add_comment') }}
            </button>
        </div>
        <p id="comment-hint-{{ $post->id }}" class="sr-only">{{ __('ui.comment_plain_text_hint') }}</p>
        <p id="comment-error-{{ $post->id }}" data-comment-error class="min-h-5 text-sm text-[var(--page-danger)]" role="alert">{{ $errors->first('body') }}</p>
    </div>
</form>