<?php

namespace App\Enums;

enum PointTransactionType: string
{
    case Earn = 'EARN';
    case Adjustment = 'ADJUSTMENT';
    case Reversal = 'REVERSAL';

    public function label(): string
    {
        return match ($this) {
            self::Earn => 'Perolehan',
            self::Adjustment => 'Penyesuaian',
            self::Reversal => 'Koreksi',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Earn => 'success',
            self::Adjustment => 'info',
            self::Reversal => 'danger',
        };
    }
}