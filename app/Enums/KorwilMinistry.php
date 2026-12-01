<?php

namespace App\Enums;

enum KorwilMinistry: string
{
    case Komunikasi = 'komunikasi';
    case Sdm = 'sdm';
    case Keuangan = 'keuangan';

    public function label(): string
    {
        return match ($this) {
            self::Komunikasi => 'Kementerian Komunikasi',
            self::Sdm => 'Kementerian SDM',
            self::Keuangan => 'Kementerian Keuangan',
        };
    }
}
