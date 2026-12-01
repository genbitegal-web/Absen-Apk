<?php

namespace App\Enums;

enum AttendanceMethod: string
{
    case Qr = 'qr';
    case Token = 'token';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'Scan QR',
            self::Token => 'Token Mandiri',
            self::Manual => 'Input Admin',
        };
    }
}
