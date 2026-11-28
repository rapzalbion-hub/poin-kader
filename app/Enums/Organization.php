<?php

namespace App\Enums;

enum Organization: string
{
    case Ipnu = 'IPNU';
    case Ippnu = 'IPPNU';

    public function label(): string
    {
        return match ($this) {
            self::Ipnu => 'IPNU',
            self::Ippnu => 'IPPNU',
        };
    }

    public function fullName(): string
    {
        return match ($this) {
            self::Ipnu => 'Ikatan Pelajar Nahdlatul Ulama',
            self::Ippnu => 'Ikatan Pelajar Putri Nahdlatul Ulama',
        };
    }
}