<?php

namespace App\Enums;

enum Division: string
{
    case Komunikasi = 'komunikasi';
    case Sdm = 'sdm';
    case External = 'external';

    public function label(): string
    {
        return match ($this) {
            self::Komunikasi => 'Komunikasi',
            self::Sdm => 'SDM',
            self::External => 'External',
        };
    }
}
