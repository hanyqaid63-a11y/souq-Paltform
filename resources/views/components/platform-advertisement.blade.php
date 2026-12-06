@props(['advertisement'])

<article class="relative flex h-full flex-col overflow-hidden rounded-2xl border border-[var(--page-border)] bg-[var(--page-surface)] shadow-lg shadow-[var(--page-shadow)]" data-platform-advertisement="{{ $advertisement->id }}">
    <form
        method="POST"
        action="{{ route('platform-advertisements.contact', $advertisement) }}"
        target="_blank"
        rel="noopener"
        aria-label="{{ $advertisement->alt_text }}"
    >
        @csrf
        <button
            type="submit"
            class="block w-full focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--page-accent)]"
            aria-label="تواصل عبر واتساب بشأن {{ $advertisement->alt_text }}"
        >
            <img
                src="{{ $advertisement->image_url }}"
                alt="{{ $advertisement->alt_text }}"
                width="600"
                height="600"
                class="aspect-square w-full object-cover"
                loading="lazy"
            >
        </button>
    </form>

    <span class="absolute start-2 top-2 rounded-full bg-black/70 px-2.5 py-1 text-xs font-semibold text-white">
        ممول
    </span>

    @if (filled($advertisement->description))
        <p class="flex-1 break-words px-3 py-3 text-sm leading-6 text-[var(--page-text)] sm:px-4">
            {{ $advertisement->description }}
        </p>
    @endif
</article>
