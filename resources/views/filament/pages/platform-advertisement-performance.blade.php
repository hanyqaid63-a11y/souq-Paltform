<x-filament-panels::page>
    <div class="space-y-6">
        <x-filament::section>
            <x-slot name="heading">
                WhatsApp opens
            </x-slot>

            <p class="text-sm text-gray-600 dark:text-gray-300">
                Total times visitors selected an active advertisement and were redirected to WhatsApp:
                <strong>{{ number_format($totalClicks) }}</strong>
            </p>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                This records advertisement clicks that open WhatsApp. WhatsApp does not report whether a visitor sent the pre-filled message.
            </p>
        </x-filament::section>

        <x-filament::section>
            <div class="overflow-x-auto">
                <table class="w-full text-start text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-600 dark:border-gray-700 dark:text-gray-300">
                            <th class="px-3 py-3 font-semibold">Image</th>
                            <th class="px-3 py-3 font-semibold">Side</th>
                            <th class="px-3 py-3 font-semibold">Slot</th>
                            <th class="px-3 py-3 font-semibold">Advertiser</th>
                            <th class="px-3 py-3 font-semibold">Status</th>
                            <th class="px-3 py-3 text-end font-semibold">WhatsApp opens</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($advertisements as $advertisement)
                            <tr class="border-b border-gray-100 last:border-0 dark:border-gray-800">
                                <td class="px-3 py-3">
                                    @if ($advertisement->image_url)
                                        <img
                                            src="{{ $advertisement->image_url }}"
                                            alt="{{ $advertisement->alt_text }}"
                                            class="size-12 rounded-lg object-cover"
                                        >
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3">{{ ucfirst($advertisement->side) }}</td>
                                <td class="px-3 py-3">{{ $advertisement->sort_order }}</td>
                                <td class="px-3 py-3">{{ $advertisement->whatsapp_number ?: '-' }}</td>
                                <td class="px-3 py-3">{{ $advertisement->is_active ? 'Visible' : 'Hidden' }}</td>
                                <td class="px-3 py-3 text-end font-semibold tabular-nums">{{ number_format($advertisement->clicks_count) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
