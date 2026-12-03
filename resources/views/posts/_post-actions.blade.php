@php
    $homeCard = $homeCard ?? false;
@endphp
<div @class([
    'border-t border-[var(--page-border)] px-3 py-2',
    'flex justify-center' => $homeCard,
    'grid grid-cols-2 items-center' => ! $homeCard,
]) dir="ltr" role="group" aria-label="{{ __('ui.post_actions') }}">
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
        @elseif (! $homeCard)
            <span class="size-11" aria-hidden="true"></span>
        @endif
    </div>

    @if (! $homeCard)
        <div class="flex justify-center">
            @auth
                <a href="{{ route('posts.reports.create', $post) }}" class="inline-flex min-h-11 items-center justify-center rounded-full px-3 text-sm font-semibold text-[var(--page-danger)] hover:bg-[var(--page-danger)]/10 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-danger)]">{{ __('ui.report_content') }}</a>
            @else
                <span class="size-11" aria-hidden="true"></span>
            @endauth
        </div>
    @endif
</div>
