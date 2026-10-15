<?php

namespace App\Models;

use App\Enums\CommentStatus;
use Database\Factories\CommentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['post_id', 'parent_id', 'user_id', 'body'])]
class Comment extends Model
{
    /** @use HasFactory<CommentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => CommentStatus::class,
            'removed_at' => 'datetime',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function removedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'removed_by');
    }

    public function strikes(): HasMany
    {
        return $this->hasMany(UserStrike::class);
    }

    public function activeStrike(): BelongsTo
    {
        return $this->belongsTo(UserStrike::class, 'id', 'comment_id');
    }

    /** @param Builder<Comment> $query */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', CommentStatus::Visible->value);
    }

    /** @param Builder<Comment> $query */
    public function scopeVisibleInThread(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('parent_id')
                ->orWhereHas('parent', fn (Builder $parentQuery): Builder => $parentQuery
                    ->where('status', CommentStatus::Visible->value));
        });
    }
}
