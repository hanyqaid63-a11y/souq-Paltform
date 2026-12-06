<?php

namespace App\Models;

use App\Enums\EgyptGovernorate;
use App\Enums\PostStatus;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory;

    protected $fillable = [
        'caption',
    ];

    protected function casts(): array
    {
        return [
            'status' => PostStatus::class,
            'governorate' => EgyptGovernorate::class,
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }

    public function images(): HasMany
    {
        return $this->hasMany(PostImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function contactClicks(): HasMany
    {
        return $this->hasMany(PostContactClick::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }
}
