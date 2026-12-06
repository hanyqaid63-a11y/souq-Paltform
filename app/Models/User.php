<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\EgyptGovernorate;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'email', 'phone', 'whatsapp_number', 'address', 'governorate', 'bio', 'password', 'terms_accepted_at', 'terms_version', 'privacy_version'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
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
            'last_seen_at' => 'datetime',
            'blocked_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'terms_version' => 'integer',
            'privacy_version' => 'integer',
            'password' => 'hashed',
            'governorate' => EgyptGovernorate::class,
        ];
    }

    protected function avatarUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => filled($this->avatar_path)
                ? Storage::disk('public')->url($this->avatar_path)
                : null,
        );
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => filled($this->cover_path)
                ? Storage::disk('public')->url($this->cover_path)
                : null,
        );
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

    public function strikes(): HasMany
    {
        return $this->hasMany(UserStrike::class);
    }

    public function activeStrikes(): HasMany
    {
        return $this->hasMany(UserStrike::class)->whereNull('revoked_at');
    }

    public function notifications()
    {
        return $this->morphMany(DatabaseNotification::class, 'notifiable');
    }

    public function unreadNotifications()
    {
        return $this->morphMany(DatabaseNotification::class, 'notifiable')->whereNull('read_at');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function postContactClicksAsClicker(): HasMany
    {
        return $this->hasMany(PostContactClick::class, 'clicker_id');
    }

    public function postContactClicksAsPublisher(): HasMany
    {
        return $this->hasMany(PostContactClick::class, 'publisher_id');
    }

    public function blockedBy(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'blocked_by');
    }
}
