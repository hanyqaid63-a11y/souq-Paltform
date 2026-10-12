<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'whatsapp_number', 'address', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_admin' => 'boolean',
            'last_seen_at' => 'datetime',
            'blocked_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_admin === true && ! $this->isBlocked();
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    public function isOnline(): bool
    {
        $lastSeenAt = $this->last_seen_at;
        $now = now();

        return ! $this->isBlocked()
            && $lastSeenAt !== null
            && $lastSeenAt->greaterThanOrEqualTo($now->copy()->subMinutes((int) config('souq.stats.online_user_minutes')))
            && $lastSeenAt->lessThanOrEqualTo($now);
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    public function scopeOnline(Builder $query): Builder
    {
        $now = now();
        $cutoff = $now->copy()->subMinutes((int) config('souq.stats.online_user_minutes'));

        return $query
            ->whereNull('blocked_at')
            ->whereNotNull('last_seen_at')
            ->where('last_seen_at', '>=', $cutoff)
            ->where('last_seen_at', '<=', $now);
    }

    public function accessLogs(): HasMany
    {
        return $this->hasMany(UserAccessLog::class);
    }

    public function moderationLogs(): HasMany
    {
        return $this->hasMany(UserModerationLog::class);
    }

    public function blockedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }
}
