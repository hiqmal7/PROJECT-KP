<?php

namespace App\Models;

use App\Enums\DeliveryType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'invoice_number', 'total_price', 'payment_method', 'paid_at', 'paid_by', 'delivery_type', 'notes'])]
class Transaction extends Model
{
    use Auditable, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_price' => 'decimal:2',
            'paid_at' => 'datetime',
            'delivery_type' => DeliveryType::class,
            'picked_up_at' => 'datetime',
        ];
    }

    public function isDiambil(): bool
    {
        return $this->delivery_type->value === DeliveryType::Diambil->value;
    }

    public function isPickedUp(): bool
    {
        return $this->isDiambil() && $this->picked_up_at !== null;
    }

    public function isBon(): bool
    {
        return $this->payment_method === 'bon';
    }

    public function isPaid(): bool
    {
        return ! $this->isBon() || $this->paid_at !== null;
    }

    public function paymentStatusLabel(): string
    {
        return $this->isPaid() ? 'Lunas' : 'Belum Lunas';
    }

    public function paymentMethodLabel(): string
    {
        return match ($this->payment_method) {
            'transfer' => 'Transfer',
            'qris' => 'QRIS',
            'bon' => 'Bon/Kredit',
            default => 'Tunai',
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(TransactionDetail::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function paidBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }
}
