<?php

namespace App\Filament\Resources\SiteBrandings\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Schema;

class SiteBrandingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                FileUpload::make('logo_path')
                    ->label('Site logo')
                    ->image()
                    ->imageEditor()
                    ->imageEditorAspectRatioOptions(['1:1'])
                    ->imageAspectRatio('1:1')
                    ->automaticallyOpenImageEditorForAspectRatio()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->disk('public')
                    ->directory('site-brandings')
                    ->visibility('public')
                    ->nullable()
                    ->helperText('Accepted formats: JPEG, PNG, or WebP. Maximum size: 5 MB. Crop to a square. Leave empty to show the text logo.'),
            ]);
    }
}
