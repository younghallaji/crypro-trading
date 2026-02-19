<?php

namespace App\Models;

use App\Enums\LedgerEntryType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformLedgerEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'trade_id',
        'type',
        'amount',
        'currency',
        'description',
        'reference',
    ];

    protected function casts(): array
    {
        return [
            'type'   => LedgerEntryType::class,
            'amount' => 'decimal:4',
        ];
    }

    public function trade(): BelongsTo
    {
        return $this->belongsTo(Trade::class);
    }
}
