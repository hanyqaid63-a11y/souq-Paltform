<?php

namespace App\Support;

class EgyptianMobileNumber
{
    private const VALIDATION_PATTERN = '/\A01[0125][0-9]{8}\z/';

    public static function normalize(string $number): string
    {
        $number = strtr(trim($number), [
            '٠' => '0',
            '١' => '1',
            '٢' => '2',
            '٣' => '3',
            '٤' => '4',
            '٥' => '5',
            '٦' => '6',
            '٧' => '7',
            '٨' => '8',
            '٩' => '9',
            '۰' => '0',
            '۱' => '1',
            '۲' => '2',
            '۳' => '3',
            '۴' => '4',
            '۵' => '5',
            '۶' => '6',
            '۷' => '7',
            '۸' => '8',
            '۹' => '9',
        ]);

        $number = preg_replace('/[\s\p{Pd}()]+/u', '', $number) ?? $number;
        $number = preg_replace('/\A(?:\+20|0020|20)/', '', $number, 1) ?? $number;

        if (preg_match('/\A1[0125][0-9]{8}\z/', $number) === 1) {
            return '0'.$number;
        }

        return $number;
    }

    public static function validationPattern(): string
    {
        return self::VALIDATION_PATTERN;
    }
}
