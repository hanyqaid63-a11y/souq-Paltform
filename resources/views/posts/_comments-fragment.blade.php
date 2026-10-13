<div data-comment-fragment data-page="{{ $page }}" data-has-more="{{ $hasMore ? 'true' : 'false' }}" data-next-page="{{ $hasMore ? $page + 1 : '' }}">
    @forelse ($comments as $comment)
        @include('posts._comment-item', ['comment' => $comment])
    @empty
        @if ($page === 1)
            <p data-comment-empty class="py-3 text-sm text-slate-400">{{ __('ui.no_comments') }}</p>
        @endif
    @endforelse
</div>