<?php

namespace App\Filament\Resources\SiteBrandings\Pages;

use App\Filament\Resources\SiteBrandings\SiteBrandingResource;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class EditSiteBranding extends EditRecord
{
    protected static string $resource = SiteBrandingResource::class;

    private ?string $previousLogoPath = null;

    protected function beforeSave(): void
    {
        $this->previousLogoPath = $this->record->logo_path;
    }

    protected function afterSave(): void
    {
        if (
            ! is_string($this->previousLogoPath)
            || $this->previousLogoPath === $this->record->logo_path
        ) {
            return;
        }

        $previousLogoPath = $this->previousLogoPath;

        DB::afterCommit(function () use ($previousLogoPath): void {
            if (preg_match('~\Asite-brandings/[^/]+\z~D', $previousLogoPath) !== 1) {
                return;
            }

            $disk = Storage::disk('public');

            if ($disk->exists($previousLogoPath) && ! $disk->delete($previousLogoPath)) {
                throw new RuntimeException('Unable to delete the previous site logo image.');
            }
        });
    }
}
