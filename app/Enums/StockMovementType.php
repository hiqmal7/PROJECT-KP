<?php

namespace App\Enums;

enum StockMovementType: string
{
    case In = 'in';
    case Out = 'out';
    case Rusak = 'rusak';
    case Hilang = 'hilang';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Masuk',
            self::Out => 'Keluar',
            self::Rusak => 'Rusak',
            self::Hilang => 'Hilang',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::In => 'success',
            self::Out => 'info',
            self::Rusak => 'warning',
            self::Hilang => 'danger',
        };
    }

    public function isIncoming(): bool
    {
        return $this === self::In;
    }

    public function isDamageOrLoss(): bool
    {
        return $this === self::Rusak || $this === self::Hilang;
    }
}
