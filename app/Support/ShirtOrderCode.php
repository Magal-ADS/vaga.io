<?php

namespace App\Support;

use App\Models\ShirtOrder;

class ShirtOrderCode
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public static function generate(): string
    {
        do {
            $code = '';
            for ($index = 0; $index < 8; $index++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
        } while (ShirtOrder::withoutGlobalScopes()->where('tracking_code', $code)->exists());

        return $code;
    }
}
