<?php

namespace App\Enums;

enum TargetOrganization: string
{
    case Ipnu = 'IPNU';
    case Ippnu = 'IPPNU';
    case Gabungan = 'GABUNGAN';

    public function label(): string
    {
        return match ($this) {
            self::Ipnu => 'IPNU',
            self::Ippnu => 'IPPNU',
            self::Gabungan => 'IPNU dan IPPNU',
        };
    }

    /** Apakah sasaran kegiatan ini mencakup organisasi anggota tertentu? */
    public function includes(Organization $organization): bool
    {
        return $this === self::Gabungan || $this->value === $organization->value;
    }
}