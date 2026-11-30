<?php

namespace App\Support;

class BrazilianPhone
{
    public static function normalize(string $value): string
    {
        $digits = preg_replace('/\D/', '', $value);

        if (str_starts_with($digits, '55') && strlen($digits) > 11) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0') && strlen($digits) > 11) {
            $digits = substr($digits, 1);
        }

        return $digits;
    }
}
