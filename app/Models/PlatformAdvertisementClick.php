<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['platform_advertisement_id'])]
class PlatformAdvertisementClick extends Model
{
    public function advertisement(): BelongsTo
    {
        return $this->belongsTo(PlatformAdvertisement::class, 'platform_advertisement_id');
    }
}
