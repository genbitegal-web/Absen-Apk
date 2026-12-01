<?php

namespace App\Enums;

enum UserRole: string
{
    case Member = 'member';
    case AdminDivisi = 'admin_divisi';
    case AdminKomisariat = 'admin_komisariat';
    case AdminKementerian = 'admin_kementerian';
    case AdminKorwil = 'admin_korwil';

    public function label(): string
    {
        return match ($this) {
            self::Member => 'Anggota',
            self::AdminDivisi => 'Admin Divisi',
            self::AdminKomisariat => 'Admin Komisariat',
            self::AdminKementerian => 'Admin Kementerian',
            self::AdminKorwil => 'Admin Korwil',
        };
    }

    public function isAdmin(): bool
    {
        return in_array($this, [
            self::AdminDivisi,
            self::AdminKomisariat,
            self::AdminKementerian,
            self::AdminKorwil,
        ], true);
    }
}
