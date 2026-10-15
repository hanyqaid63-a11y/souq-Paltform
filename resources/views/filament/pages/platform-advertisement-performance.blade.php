<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid gap-4 md:grid-cols-[minmax(0,1fr)_16rem]">
            <x-filament::section>
                <x-slot name="heading">
                    WhatsApp opens
                </x-slot>

                <p class="text-sm leading-6 text-gray-600 dark:text-gray-300">
                    Total times visitors selected an active advertisement and were redirected to WhatsApp.
                </p>
                <p class="mt-4 text-4xl font-semibold tracking-tight text-gray-950 dark:text-white">
                    {{ number_format($totalClicks) }}
                </p>
                <p class="mt-3 text-sm leading-6 text-gray-500 dark:text-gray-400">
                    This records advertisement clicks that open WhatsApp. WhatsApp does not report whether a visitor sent the pre-filled message.
                </p>
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">
                    Advertisements
                </x-slot>

                <p class="text-4xl font-semibold tracking-tight text-gray-950 dark:text-white">
                    {{ number_format($advertisements->count()) }}
                </p>
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">
                    {{ number_format($advertisements->where('is_active', true)->count()) }} visible
                </p>
            </x-filament::section>
        </div>

        <x-filament::section>
            <x-slot name="heading">
                Performance by advertisement
            </x-slot>
            <x-slot name="description">
                Compare WhatsApp opens by placement and visibility.
            </x-slot>

            @if ($advertisements->isNotEmpty())
                <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($advertisements as $advertisement)
                        <article class="flex min-w-0 flex-col gap-4 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-white/5">
                            <div class="flex items-start gap-3">
                                @if ($advertisement->image_url)
                                    <img
                                        src="{{ $advertisement->image_url }}"
                                        alt="{{ $advertisement->alt_text }}"
                                        class="size-16 shrink-0 rounded-lg border border-gray-200 object-cover dark:border-white/10"
                                    >
                                @else
                                    <div class="flex size-16 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-xs font-medium text-gray-500 dark:bg-white/10 dark:text-gray-400">
                                        No image
                                    </div>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h3 class="font-semibold text-gray-950 dark:text-white">
                                            {{ ucfirst($advertisement->side) }} placement
                                        </h3>
                                        <span @class([
                                            'inline-flex rounded-full px-2.5 py-1 text-xs font-medium',
                                            'bg-success-50 text-success-700 dark:bg-success-400/10 dark:text-success-400' => $advertisement->is_active,
                                            'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-400' => ! $advertisement->is_active,
                                        ])>
                                            {{ $advertisement->is_active ? 'Visible' : 'Hidden' }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                        Slot {{ $advertisement->sort_order }}
                                    </p>
                                </div>
                            </div>

                            <dl class="grid grid-cols-2 gap-3 border-t border-gray-200 pt-3 text-sm dark:border-white/10">
                                <div class="min-w-0">
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">WhatsApp opens</dt>
                                    <dd class="mt-1 text-2xl font-semibold tabular-nums text-gray-950 dark:text-white">
                                        {{ number_format($advertisement->clicks_count) }}
                                    </dd>
                                </div>
                                <div class="min-w-0">
                                    <dt class="text-xs text-gray-500 dark:text-gray-400">Advertiser</dt>
                                    <dd class="mt-1 truncate font-medium text-gray-700 dark:text-gray-200" title="{{ $advertisement->whatsapp_number ?: 'Not set' }}">
                                        {{ $advertisement->whatsapp_number ?: 'Not set' }}
                                    </dd>
                                </div>
                            </dl>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl border border-dashed border-gray-300 px-6 py-12 text-center dark:border-white/20">
                    <p class="font-medium text-gray-950 dark:text-white">No advertisements yet</p>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Advertisement performance will appear here after placements are created.
                    </p>
                </div>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>
