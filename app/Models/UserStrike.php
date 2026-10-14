<?php

namespace App\Models;

use App\Notifications\CommentModerationNotification;
use Database\Factories\UserStrikeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;

class UserStrike extends Model
{
    /** @use HasFactory<UserStrikeFactory> */
    use HasFactory;

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return [
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function comment(): BelongsTo
    {
        return $this->belongsTo(Comment::class);
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'issued_by');
    }

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'revoked_by');
    }

    public function isActive(): bool
    {
        return is_null($this->revoked_at);
    }

    /**
     * @param  Builder<UserStrike>  $query
     * @return Builder<UserStrike>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('revoked_at');
    }

    public function revoke(Admin $admin, string $reason): self
    {
        $validated = Validator::make(
            ['reason' => trim($reason)],
            ['reason' => ['required', 'string', 'max:2000']],
            [
                'reason.required' => __('validation.comments.removal_reason_required'),
                'reason.max' => __('validation.comments.removal_reason_max'),
            ],
        )->validate();

        if (! $this->isActive()) {
            return $this;
        }

        $this->revoked_at = now();
        $this->revoked_by = $admin->getKey();
        $this->revoke_reason = $validated['reason'];
        $this->save();

        $this->user->notify(new CommentModerationNotification(
            kind: 'strike_revoked',
            reason: $validated['reason'],
            strikeNumber: $this->user->activeStrikes()->count() + 1,
            strikeLimit: (int) config('souq.moderation.strike_limit', 3),
        ));

        return $this;
    }
}
