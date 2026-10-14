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
        @can('delete', $comment)
            <form method="POST" action="{{ route('comments.destroy', $comment) }}" data-comment-delete-form class="mt-3">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg border border-red-400/40 px-3 py-1.5 text-xs font-semibold text-red-200 hover:bg-red-950/40 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-red-300">{{ __('ui.delete_comment') }}</button>
            </form>
        @endcan
    </div>
</article>