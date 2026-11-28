<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Pengurus = 'pengurus';
    case Anggota = 'anggota';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin Utama',
            self::Pengurus => 'Pengurus',
            self::Anggota => 'Anggota',
        };
    }

    /** Admin dan Pengurus (peran operasional). */
    public function isStaff(): bool
    {
        return $this !== self::Anggota;
    }
}