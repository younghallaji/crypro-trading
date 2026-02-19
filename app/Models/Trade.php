<?php

namespace App\Models;

use App\Enums\CryptoCurrency;
use App\Enums\TradeStatus;
use App\Enums\TradeType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Trade extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'reference',
        'type',
        'crypto_currency',
        'crypto_amount',
        'rate',
        'naira_amount',
        'fee_percentage',
        'fee_amount',
        'net_amount',
        'status',
        'transaction_id',
        'crypto_transaction_id',
        'rate_source',
        'usd_rate',
        'usd_ngn_rate',
    ];

    protected function casts(): array
    {
        return [
            'type'            => TradeType::class,
            'crypto_currency' => CryptoCurrency::class,
            'status'          => TradeStatus::class,
            'crypto_amount'   => 'decimal:8',
            'rate'            => 'decimal:4',
            'naira_amount'    => 'decimal:4',
            'fee_percentage'  => 'decimal:2',
            'fee_amount'      => 'decimal:4',
            'net_amount'      => 'decimal:4',
            'usd_rate'        => 'decimal:8',
            'usd_ngn_rate'    => 'decimal:4',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function cryptoTransaction(): BelongsTo
    {
        return $this->belongsTo(CryptoTransaction::class);
    }

    public function ledgerEntry(): HasOne
    {
        return $this->hasOne(PlatformLedgerEntry::class);
    }
}
