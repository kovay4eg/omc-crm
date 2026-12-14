<?php

namespace App\Enums;

enum SnowIntensity: string
{
    case Light = 'light';
    case Medium = 'medium';
    case Heavy = 'heavy';

    public function label(): string
    {
        return match ($this) {
            self::Light => 'Легка',
            self::Medium => 'Помірна',
            self::Heavy => 'Посилена',
        };
    }
}
