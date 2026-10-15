<?php

namespace App\Filament\Resources\HomeBanners\Pages;

use App\Filament\Resources\HomeBanners\HomeBannerResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class EditHomeBanner extends EditRecord
{
    protected static string $resource = HomeBannerResource::class;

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
            if (preg_match('~\Ahome-banners/[^/]+\z~D', $previousImagePath) !== 1) {
                return;
            }

            $disk = Storage::disk('public');

            if ($disk->exists($previousImagePath) && ! $disk->delete($previousImagePath)) {
                throw new RuntimeException('Unable to delete the previous home banner image.');
            }
        });
    }
}
