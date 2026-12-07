@extends('layouts.app')

@section('title', __('ui.notifications_title'))
@section('main_class', 'mx-auto w-full max-w-4xl px-4 py-6 sm:px-6 sm:py-8')

@section('content')
    <section class="w-full space-y-5">
        @if (session('status'))
            <p class="rounded-xl border border-[var(--page-success)]/40 bg-[var(--page-success)]/10 px-4 py-3 text-sm text-[var(--page-success)]" role="status">
                {{ session('status') }}
            </p>
        @endif

        <header class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] p-4 shadow-sm shadow-[var(--page-shadow)] sm:p-5">
            <div>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-full border border-[var(--page-accent)]/30 bg-[var(--page-surface)]/80 px-3 py-1.5 text-xs font-bold tracking-wide text-[var(--page-accent-strong)] transition hover:bg-[var(--page-surface-soft)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]">
                    <span class="size-2 rounded-full bg-[var(--page-accent)]" aria-hidden="true"></span>
                    الرئيسية
                </a>
                <h1 class="mt-2 text-2xl font-bold text-[var(--page-text)]">{{ __('ui.notifications_title') }}</h1>
            </div>
            @if ($notifications->total() > 0)
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('notifications.destroy') }}" onsubmit="return confirm(@json(__('ui.clear_notifications_confirmation')))">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-[var(--page-danger)]/40 px-4 py-2 text-sm font-semibold text-[var(--page-danger)] transition hover:bg-[var(--page-danger)]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-danger)]">
                            {{ __('ui.clear_notifications') }}
                        </button>
                    </form>
                </div>
            @endif
        </header>

        <div class="divide-y divide-[var(--page-border)] overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] shadow-xl shadow-[var(--page-shadow)]">
            @forelse ($notifications as $notification)
                @php
                    $isUnread = $notification->getOriginal('read_at') === null;
                    $kind = $notification->data['kind'] ?? '';
                @endphp
                <article @class([
                    'space-y-3 border-s-4 p-4 transition-colors sm:p-5',
                    'border-[var(--page-accent)] bg-[var(--page-accent)]/10' => $isUnread,
                    'border-transparent' => ! $isUnread,
                ])>
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            @if ($kind === 'comment_removed_with_strike')
                                <p class="text-sm font-semibold text-[var(--page-text)]">{{ __('ui.notification_comment_excerpt', ['excerpt' => $notification->data['comment_excerpt'] ?? '']) }}</p>
                                <p class="mt-2 text-sm text-[var(--page-text-muted)]">{{ __('ui.notification_reason', ['reason' => $notification->data['reason'] ?? '']) }}</p>
                                <p class="mt-2 text-sm font-semibold text-[var(--page-accent-strong)]">{{ __('ui.notification_strike_count', ['number' => $notification->data['strike_number'] ?? 0, 'limit' => $notification->data['strike_limit'] ?? config('souq.moderation.strike_limit', 3)]) }}</p>
                                <p class="text-sm text-[var(--page-text-muted)]">{{ __('ui.notification_strike_warning', ['limit' => $notification->data['strike_limit'] ?? config('souq.moderation.strike_limit', 3)]) }}</p>
                            @elseif ($kind === 'comment_added')
                                <p class="text-sm font-semibold text-[var(--page-text)]">{{ __('ui.notification_new_comment', ['name' => $notification->data['commenter_name'] ?? '']) }}</p>
                                @if (isset($notification->data['post_id']))
                                    <a href="{{ route('posts.show', $notification->data['post_id']).'#comments' }}" class="mt-2 inline-block text-sm font-semibold text-[var(--page-accent)] underline underline-offset-4">
                                        {{ __('ui.notification_comment_post', ['post' => $notification->data['post_caption'] ?? '']) }}
                                    </a>
                                @endif
                                <p class="mt-2 break-words whitespace-pre-line text-sm text-[var(--page-text-muted)]">{{ $notification->data['comment_body'] ?? '' }}</p>
                                <time class="mt-2 block text-xs text-[var(--page-text-muted)]" datetime="{{ $notification->data['comment_created_at'] ?? $notification->created_at->toIso8601String() }}">
                                    {{ __('ui.notification_comment_date', ['date' => \Illuminate\Support\Carbon::parse($notification->data['comment_created_at'] ?? $notification->created_at)->timezone('Africa/Cairo')->format('Y-m-d H:i')]) }}
                                </time>
                            @elseif ($kind === 'comment_reply')
                                <p class="text-sm font-semibold text-[var(--page-text)]">{{ __('ui.notification_comment_reply', ['name' => $notification->data['commenter_name'] ?? '']) }}</p>
                                <a href="{{ route('posts.show', $notification->data['post_id']).'#comments' }}" class="mt-2 inline-block text-sm font-semibold text-[var(--page-accent)] underline underline-offset-4">
                                    {{ __('ui.notification_comment_post', ['post' => $notification->data['post_caption'] ?? '']) }}
                                </a>
                                <p class="mt-2 break-words whitespace-pre-line text-sm text-[var(--page-text-muted)]">{{ __('ui.notification_comment_reply_parent', ['comment' => $notification->data['parent_comment_body'] ?? '']) }}</p>
                                <p class="mt-2 break-words whitespace-pre-line text-sm text-[var(--page-text)]">{{ __('ui.notification_comment_reply_content', ['reply' => $notification->data['reply_body'] ?? '']) }}</p>
                                <time class="mt-2 block text-xs text-[var(--page-text-muted)]" datetime="{{ $notification->data['reply_created_at'] ?? $notification->created_at->toIso8601String() }}">
                                    {{ __('ui.notification_comment_date', ['date' => \Illuminate\Support\Carbon::parse($notification->data['reply_created_at'] ?? $notification->created_at)->timezone('Africa/Cairo')->format('Y-m-d H:i')]) }}
                                </time>
                            @elseif ($kind === 'comment_removed_without_strike')
                                <p class="text-sm text-[var(--page-text)]">{{ __('ui.notification_comment_removed_no_strike') }}</p>
                                <p class="mt-2 text-sm text-[var(--page-text-muted)]">{{ __('ui.notification_reason', ['reason' => $notification->data['reason'] ?? '']) }}</p>
                            @elseif (in_array($kind, ['content_report_submitted', 'content_report_reviewed'], true))
                                <p class="text-sm font-semibold text-[var(--page-text)]">{{ $notification->data['message'] ?? '' }}</p>
                                <p class="mt-2 text-sm text-[var(--page-text-muted)]">
                                    {{ __('ui.notification_report_target_'.$notification->data['target_type']) }}
                                    · {{ __('ui.notification_report_status_'.$notification->data['status']) }}
                                </p>
                                <p class="mt-2 break-words whitespace-pre-line text-sm text-[var(--page-text)]">{{ $notification->data['reported_content'] ?? '' }}</p>
                                <p class="mt-2 text-sm text-[var(--page-text-muted)]">{{ __('ui.notification_report_reason', ['reason' => $notification->data['reason'] ?? '']) }}</p>
                                @if ($kind === 'content_report_reviewed')
                                    <p class="mt-2 text-sm text-[var(--page-text-muted)]">
                                        {{ __('ui.notification_report_action', ['action' => $notification->data['moderation_action_label'] ?? __('ui.report_action_none')]) }}
                                    </p>
                                    @if (filled($notification->data['review_note'] ?? null))
                                        <p class="mt-2 text-sm text-[var(--page-text-muted)]">{{ __('ui.notification_report_review_note', ['note' => $notification->data['review_note']]) }}</p>
                                    @endif
                                @endif
                            @elseif ($kind === 'strike_revoked')
                                <p class="text-sm font-semibold text-[var(--page-success)]">{{ __('ui.notification_strike_revoked') }}</p>
                            @else
                                <p class="text-sm text-[var(--page-text)]">{{ $notification->data['message'] ?? __('ui.notification_generic') }}</p>
                            @endif
                        </div>
                        @if ($isUnread)
                            <span class="mt-1 size-2 shrink-0 rounded-full bg-[var(--page-accent)]" aria-label="{{ __('ui.notification_unread') }}"></span>
                        @endif
                    </div>
                    <time class="block text-xs text-[var(--page-text-muted)]" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->locale('ar')->diffForHumans() }}</time>
                </article>
            @empty
                <p class="p-6 text-sm text-[var(--page-text-muted)]">{{ __('ui.notifications_empty') }}</p>
            @endforelse
        </div>

        {{ $notifications->links() }}
    </section>
@endsection
