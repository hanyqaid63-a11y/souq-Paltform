<form method="POST" action="{{ route('posts.comments.store', $post) }}" data-comment-form class="space-y-3 border-t border-slate-700 px-4 py-4 sm:px-5">
    @csrf
    <label for="comment-body-{{ $post->id }}" class="sr-only">{{ __('ui.comment_label') }}</label>
    <div class="flex items-end gap-3">
        <div class="min-w-0 flex-1">
            <textarea
                id="comment-body-{{ $post->id }}"
                name="body"
                rows="1"
                maxlength="{{ (int) config('souq.comments.max_length') }}"
                required
                data-comment-input
                aria-describedby="comment-hint-{{ $post->id }} comment-error-{{ $post->id }}"
                class="field-control max-h-36 min-h-11 w-full resize-none rounded-xl px-4 py-3 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]"
                placeholder="{{ __('ui.comment_placeholder') }}"
            >{{ old('body') }}</textarea>
        </div>
        <button type="submit" class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-[#d4b85c] px-4 font-bold text-[#151a20] transition hover:bg-[#e1c96e] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#f2d779]">
            {{ __('ui.add_comment') }}
        </button>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
        <p id="comment-hint-{{ $post->id }}" class="text-xs text-slate-400">{{ __('ui.comment_plain_text_hint') }}</p>
        <span data-comment-counter class="text-xs text-slate-400" aria-live="polite">{{ mb_strlen(old('body', '')) }} / {{ (int) config('souq.comments.max_length') }}</span>
    </div>
    <p id="comment-error-{{ $post->id }}" data-comment-error class="min-h-5 text-sm text-red-300" role="alert">{{ $errors->first('body') }}</p>
</form>