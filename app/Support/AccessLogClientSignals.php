<?php

namespace App\Support;

use DateTimeZone;

class AccessLogClientSignals
{
    private const FIELDS = [
        'client_screen',
        'client_timezone',
        'client_language',
        'client_cores',
        'client_memory',
        'client_platform',
    ];

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string|int|float|null>
     */
    public static function sanitize(array $input): array
    {
        $screen = self::string($input['client_screen'] ?? null);
        if (is_string($screen) && preg_match('/\A([0-9]{1,5})[xX]([0-9]{1,5})\z/', $screen, $matches) === 1) {
            $width = (int) $matches[1];
            $height = (int) $matches[2];
            $screen = ($width >= 1 && $width <= 20000 && $height >= 1 && $height <= 20000)
                ? $width.'x'.$height
                : null;
        } else {
            $screen = null;
        }

        $timezone = self::string($input['client_timezone'] ?? null, 64);
        if (
            ! is_string($timezone)
            || ! in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)
        ) {
            $timezone = null;
        }

        $language = self::string($input['client_language'] ?? null, 35);
        if (! is_string($language) || preg_match('/\A[a-zA-Z]{2,3}(?:-[a-zA-Z0-9]{2,8})*\z/', $language) !== 1) {
            $language = null;
        }

        $platform = self::string($input['client_platform'] ?? null, 100);
        if (is_string($platform)) {
            $platform = trim(preg_replace('/[^a-zA-Z0-9._ -]/', '', $platform) ?? '');
            $platform = $platform !== '' ? $platform : null;
        }

        $cores = self::integer($input['client_cores'] ?? null, 1, 1024);
        $memory = self::decimal($input['client_memory'] ?? null, 0, 1024);

        return [
            'client_screen' => $screen,
            'client_timezone' => $timezone,
            'client_language' => $language,
            'client_cores' => $cores,
            'client_memory' => $memory,
            'client_platform' => $platform,
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function validationRules(): array
    {
        return [
            'client_screen' => ['nullable', 'string', 'max:11', 'regex:/\A[0-9]{1,5}x[0-9]{1,5}\z/'],
            'client_timezone' => ['nullable', 'string', 'max:64'],
            'client_language' => ['nullable', 'string', 'max:35', 'regex:/\A[a-zA-Z]{2,3}(?:-[a-zA-Z0-9]{2,8})*\z/'],
            'client_cores' => ['nullable', 'integer', 'min:1', 'max:1024'],
            'client_memory' => ['nullable', 'numeric', 'min:0', 'max:1024'],
            'client_platform' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function sanitizeRequestInput(array $input): array
    {
        return self::sanitize(array_intersect_key($input, array_flip(self::FIELDS)));
    }

    private static function string(mixed $value, int $maxLength = 100): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value !== '' && mb_strlen($value) <= $maxLength ? $value : null;
    }

    private static function integer(mixed $value, int $minimum, int $maximum): ?int
    {
        if (! is_int($value) && (! is_string($value) || preg_match('/\A[0-9]+\z/', $value) !== 1)) {
            return null;
        }

        $value = (int) $value;

        return $value >= $minimum && $value <= $maximum ? $value : null;
    }

    private static function decimal(mixed $value, float $minimum, float $maximum): ?float
    {
        if (! is_int($value) && ! is_float($value) && ! is_string($value)) {
            return null;
        }

        if (! is_numeric($value)) {
            return null;
        }

        $value = (float) $value;

        return is_finite($value) && $value >= $minimum && $value <= $maximum ? $value : null;
    }
}
