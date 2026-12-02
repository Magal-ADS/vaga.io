<?php

namespace App\Enums;

enum ShirtModel: string
{
    case Infantil = 'infantil';
    case Normal = 'normal';
    case BabyLook = 'baby_look';

    public function label(): string
    {
        return match ($this) {
            self::Infantil => 'Infantil',
            self::Normal => 'Normal',
            self::BabyLook => 'Baby look',
        };
    }
}
