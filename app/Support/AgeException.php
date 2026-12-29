<?php

namespace App\Support;

use App\Models\AgeExceptionCode;
use App\Models\Event;

class AgeException
{
    public function findValid(Event $event, string $code, int $age): ?AgeExceptionCode
    {
        $normalized = self::normalize($code);
        if (! preg_match('/^[A-Z0-9]{12}$/', $normalized)) {
            return null;
        }

        return AgeExceptionCode::query()
            ->where('event_id', $event->id)
            ->where('code_hash', hash('sha256', $normalized))
            ->where('authorized_age', $age)
            ->where('expires_at', '>', now())
            ->whereNull('used_at')
            ->whereNull('revoked_at')
            ->first();
    }

    public static function normalize(string $code): string
    {
        return strtoupper(str_replace([' ', '-'], '', trim($code)));
    }
}
