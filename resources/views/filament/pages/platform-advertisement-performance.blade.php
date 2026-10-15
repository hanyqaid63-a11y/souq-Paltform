<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            Advertisement performance
        </x-slot>
        <x-slot name="description">
            Review WhatsApp opens, placement, and advertiser details for each advertisement.
        </x-slot>

        <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">
            Counts track clicks that open WhatsApp; WhatsApp does not report whether a visitor sent the pre-filled message.
        </p>

        {{ $this->table }}
    </x-filament::section>
</x-filament-panels::page>
