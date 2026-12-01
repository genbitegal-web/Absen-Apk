<?php

namespace App\Enums;

enum EventLevel: string
{
    case Korwil = 'korwil';
    case Kementerian = 'kementerian';
    case Komisariat = 'komisariat';
    case Divisi = 'divisi';

    public function label(): string
    {
        return match ($this) {
            self::Korwil => 'Korwil Tegal',
            self::Kementerian => 'Kementerian Korwil',
            self::Komisariat => 'Komisariat',
            self::Divisi => 'Divisi',
        };
    }
}
