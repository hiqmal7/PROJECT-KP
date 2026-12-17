<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'address'])]
class Supplier extends Model
{
    use Auditable, HasFactory;

    public function stockIns(): HasMany
    {
        return $this->hasMany(StockIn::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
