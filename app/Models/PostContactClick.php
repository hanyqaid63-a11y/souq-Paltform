<?php

namespace App\Models;

use Database\Factories\PostContactClickFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostContactClick extends Model
{
    /** @use HasFactory<PostContactClickFactory> */
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'post_id',
        'clicker_id',
        'publisher_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function clicker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'clicker_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publisher_id');
    }
}
