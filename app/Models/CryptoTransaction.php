<?php

namespace App\Models;

use App\Enums\CryptoTransactionType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CryptoTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'crypto_wallet_id',
        'type',
        'crypto_currency',
        'amount',
        'balance_before',
        'balance_after',
        'description',
        'reference',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'type'           => CryptoTransactionType::class,
            'amount'         => 'decimal:8',
            'balance_before' => 'decimal:8',
            'balance_after'  => 'decimal:8',
            'metadata'       => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cryptoWallet(): BelongsTo
    {
        return $this->belongsTo(CryptoWallet::class);
    }
}
