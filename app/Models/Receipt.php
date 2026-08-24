<?php

namespace App\Models;

use Database\Factories\ReceiptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'order_id',
    'number',
    'issuer_name',
    'issuer_tax_id',
    'recipient_name',
    'recipient_tax_id',
    'amount',
    'currency',
    'issue_date',
    'notes',
    'status',
])]
class Receipt extends Model
{
    /** @use HasFactory<ReceiptFactory> */
    use HasFactory;

    protected $casts = [
        'amount' => 'decimal:2',
        'issue_date' => 'date',
    ];

    protected $attributes = [
        'currency' => 'USD',
        'status' => 'issued',
    ];
}
