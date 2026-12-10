<?php

namespace App\Support;

final class Phone
{
    public static function normalize(string $value): ?string
    {
        if (! preg_match('/^\+?[0-9()\s-]+$/u', trim($value))) {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $value);

        if (strlen($digits) === 10) {
            return '7'.$digits;
        }

        return strlen($digits) === 11 && in_array($digits[0], ['7', '8'], true)
            ? '7'.substr($digits, 1)
            : null;
    }

    public static function format(string $phone): string
    {
        return sprintf('+7 (%s) %s-%s-%s', substr($phone, 1, 3), substr($phone, 4, 3),
            substr($phone, 7, 2), substr($phone, 9, 2));
    }
}
