<?php

namespace App\Filament\Resources\PlatformAdvertisements\Pages;

use App\Filament\Resources\PlatformAdvertisements\PlatformAdvertisementResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class EditPlatformAdvertisement extends EditRecord
{
    protected static string $resource = PlatformAdvertisementResource::class;

    private ?string $previousImagePath = null;

    protected function beforeSave(): void
    {
        $this->previousImagePath = $this->record->image_path;
    }

    protected function afterSave(): void
    {
        if (
            ! is_string($this->previousImagePath)
            || $this->previousImagePath === $this->record->image_path
        ) {
            return;
        }

        $previousImagePath = $this->previousImagePath;

        DB::afterCommit(function () use ($previousImagePath): void {
            if (preg_match('~\Aplatform-advertisements/[^/]+\z~D', $previousImagePath) !== 1) {
                return;
            }

            $disk = Storage::disk('public');

            if ($disk->exists($previousImagePath) && ! $disk->delete($previousImagePath)) {
                throw new RuntimeException('Unable to delete the previous platform advertisement image.');
            }
        });
    }
}
