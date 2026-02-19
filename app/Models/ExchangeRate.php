<?php

namespace App\Models;

use App\Enums\CryptoCurrency;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'crypto_currency',
        'usd_price',
        'ngn_price',
        'usd_ngn_rate',
        'source',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'crypto_currency' => CryptoCurrency::class,
            'usd_price'       => 'decimal:8',
            'ngn_price'       => 'decimal:4',
            'usd_ngn_rate'    => 'decimal:4',
            'fetched_at'      => 'datetime',
        ];
    }
}
