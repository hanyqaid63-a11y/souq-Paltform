<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

class UserAccessLog extends Model
{
    use Prunable;

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'event',
        'ip_address',
        'user_agent',
        'browser',
        'browser_version',
        'os',
        'device_type',
        'screen',
        'timezone',
        'language',
        'cpu_cores',
        'device_memory_gb',
        'device_hash',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'cpu_cores' => 'integer',
            'device_memory_gb' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()
            ->where('created_at', '<', now()->subDays((int) config('souq.access_log_retention_days', 180)));
    }
}
