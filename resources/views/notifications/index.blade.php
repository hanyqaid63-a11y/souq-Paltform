@extends('layouts.app')

@section('title', __('ui.notifications_title').' | '.__('ui.brand'))
@section('main_class', 'mx-auto w-full max-w-4xl px-4 py-6 sm:px-6 sm:py-8')

@section('content')
    <section class="w-full space-y-5">
        <header class="flex items-center justify-between gap-4">
            <div>
                <a href="{{ route('home') }}" class="text-sm font-semibold text-[#e3c96f]">{{ __('ui.brand') }}</a>
                <h1 class="mt-2 text-2xl font-bold text-white">{{ __('ui.notifications_title') }}</h1>
            </div>
            <a href="{{ route('home') }}" class="rounded-lg border border-slate-600 px-4 py-2 text-sm font-semibold text-slate-200 hover:bg-slate-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#d4b85c]">
                {{ __('ui.back_to_feed') }}
            </a>
        </header>

        <div class="divide-y divide-slate-700 overflow-hidden rounded-2xl border border-slate-700 bg-[#101b2a]">
            @forelse ($notifications as $notification)
                @php
                    $isUnread = $notification->getOriginal('read_at') === null;
                    $kind = $notification->data['kind'] ?? '';
                @endphp
                <article class="@class(['space-y-3 p-4 sm:p-5', 'bg-[#1c2a3c]' => $isUnread])">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            @if ($kind === 'comment_removed_with_strike')
                                <p class="text-sm font-semibold text-white">{{ __('ui.notification_comment_excerpt', ['excerpt' => $notification->data['comment_excerpt'] ?? '']) }}</p>
                                <p class="mt-2 text-sm text-slate-300">{{ __('ui.notification_reason', ['reason' => $notification->data['reason'] ?? '']) }}</p>
                                <p class="mt-2 text-sm font-semibold text-amber-200">{{ __('ui.notification_strike_count', ['number' => $notification->data['strike_number'] ?? 0, 'limit' => $notification->data['strike_limit'] ?? config('souq.moderation.strike_limit', 3)]) }}</p>
                                <p class="text-sm text-slate-300">{{ __('ui.notification_strike_warning', ['limit' => $notification->data['strike_limit'] ?? config('souq.moderation.strike_limit', 3)]) }}</p>
                            @elseif ($kind === 'comment_removed_without_strike')
                                <p class="text-sm text-slate-200">{{ __('ui.notification_comment_removed_no_strike') }}</p>
                                <p class="mt-2 text-sm text-slate-300">{{ __('ui.notification_reason', ['reason' => $notification->data['reason'] ?? '']) }}</p>
                            @elseif ($kind === 'strike_revoked')
                                <p class="text-sm text-emerald-200">{{ __('ui.notification_strike_revoked') }}</p>
                            @else
                                <p class="text-sm text-slate-200">{{ $notification->data['message'] ?? __('ui.notification_generic') }}</p>
                            @endif
                        </div>
                        @if ($isUnread)
                            <span class="size-2 shrink-0 rounded-full bg-[#d4b85c]" aria-label="{{ __('ui.notification_unread') }}"></span>
                        @endif
                    </div>
                    <time class="block text-xs text-slate-500" datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->locale('ar')->diffForHumans() }}</time>
                </article>
            @empty
                <p class="p-6 text-sm text-slate-400">{{ __('ui.notifications_empty') }}</p>
            @endforelse
        </div>

        {{ $notifications->links() }}
    </section>
@endsection
