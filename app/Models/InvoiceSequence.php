<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvoiceSequence extends Model
{
    use HasFactory;

    protected $fillable = ['type', 'date', 'sequence'];

    protected $casts = [
        'date' => 'date',
        'sequence' => 'integer',
    ];
}
