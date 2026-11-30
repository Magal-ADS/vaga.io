<?php

namespace App\Support;

class SafeWhatsappInvite
{
    public static function url(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        $parts = parse_url($url);

        return is_array($parts)
            && strtolower($parts['scheme'] ?? '') === 'https'
            && strtolower($parts['host'] ?? '') === 'chat.whatsapp.com'
            && ! isset($parts['user'])
            && ! isset($parts['pass'])
            && ! empty($parts['path'])
            && $parts['path'] !== '/'
                ? $url
                : null;
    }
}
