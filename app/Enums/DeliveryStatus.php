<?php

namespace App\Enums;

enum DeliveryStatus: string
{
    case Pending = 'pending';
    case Diproses = 'diproses';
    case Dikirim = 'dikirim';
    case Selesai = 'selesai';

    /**
     * Cek apakah transisi status diperbolehkan.
     * Alur wajib: pending -> diproses -> dikirim -> selesai.
     */
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::Pending => $next === self::Diproses,
            self::Diproses => $next === self::Dikirim,
            self::Dikirim => $next === self::Selesai,
            self::Selesai => false,
        };
    }
}
