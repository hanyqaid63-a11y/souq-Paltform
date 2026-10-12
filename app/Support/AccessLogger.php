<?php

namespace App\Support;

use App\Models\User;
use App\Models\UserAccessLog;
use DeviceDetector\DeviceDetector;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class AccessLogger
{
    public function record(User $user, string $event, Request $request): UserAccessLog
    {
        if (! in_array($event, ['register', 'login'], true)) {
            throw new InvalidArgumentException('Unsupported access log event.');
        }

        $ipAddress = $request->ip();
        if (! is_string($ipAddress) || $ipAddress === '') {
            throw new RuntimeException('The request IP address is unavailable.');
        }

        $userAgent = mb_convert_encoding($request->userAgent() ?? '', 'UTF-8', 'UTF-8');
        $client = AccessLogClientSignals::sanitizeRequestInput($request->all());
        $detector = new DeviceDetector($userAgent);
        $detector->parse();

        $deviceType = match (true) {
            $detector->isBot() => 'bot',
            $detector->isTablet() => 'tablet',
            $detector->isSmartphone(), $detector->isFeaturePhone() => 'mobile',
            $detector->isDesktop() => 'desktop',
            default => null,
        };

        $normalizedSignals = [
            'user_agent' => Str::of($userAgent)->squish()->lower()->toString(),
            'platform' => Str::of((string) ($client['client_platform'] ?? ''))->squish()->lower()->toString(),
            'screen' => $client['client_screen'],
            'timezone' => Str::lower((string) ($client['client_timezone'] ?? '')),
            'language' => Str::lower((string) ($client['client_language'] ?? '')),
            'cores' => $client['client_cores'],
            'memory' => $client['client_memory'],
        ];

        return UserAccessLog::query()->create([
            'user_id' => $user->getKey(),
            'event' => $event,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent !== '' ? $userAgent : null,
            'browser' => $detector->getClient('name'),
            'browser_version' => $detector->getClient('version'),
            'os' => $detector->getOs('name'),
            'device_type' => $deviceType,
            'screen' => $client['client_screen'],
            'timezone' => $client['client_timezone'],
            'language' => $client['client_language'],
            'cpu_cores' => $client['client_cores'],
            'device_memory_gb' => $client['client_memory'],
            'device_hash' => hash_hmac(
                'sha256',
                json_encode($normalizedSignals, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                (string) config('app.key'),
            ),
            'created_at' => now(),
        ]);
    }
}
