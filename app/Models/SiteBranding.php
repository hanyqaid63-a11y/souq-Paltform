<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['logo_path'])]
class SiteBranding extends Model
{
    protected function logoUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => filled($this->logo_path)
                ? Storage::disk('public')->url($this->logo_path)
                : null,
        );
    }
}
