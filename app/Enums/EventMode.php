<?php

namespace App\Enums;

enum EventMode: string
{
    case Offline = 'offline';
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::Offline => 'Offline',
            self::Online => 'Online',
        };
    }
}
