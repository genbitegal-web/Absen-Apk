<?php

namespace App\Enums;

enum EventLevel: string
{
    case Korwil = 'korwil';
    case Komisariat = 'komisariat';
    case Divisi = 'divisi';

    public function label(): string
    {
        return match ($this) {
            self::Korwil => 'Korwil Tegal',
            self::Komisariat => 'Komisariat',
            self::Divisi => 'Divisi',
        };
    }
}
