<?php

namespace App\Enums;

enum AttendanceMethod: string
{
    case Qr = 'qr';
    case ManualCode = 'manual_code';

    public function label(): string
    {
        return match ($this) {
            self::Qr => 'Scan QR',
            self::ManualCode => 'Kode manual',
        };
    }
}