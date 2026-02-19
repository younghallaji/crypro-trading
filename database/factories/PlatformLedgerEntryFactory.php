<?php

namespace Database\Factories;

use App\Enums\LedgerEntryType;
use App\Models\PlatformLedgerEntry;
use App\Models\Trade;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PlatformLedgerEntry>
 */
class PlatformLedgerEntryFactory extends Factory
{
    protected $model = PlatformLedgerEntry::class;

    public function definition(): array
    {
        return [
            'trade_id'    => Trade::factory(),
            'type'        => LedgerEntryType::FEE_REVENUE->value,
            'amount'      => fake()->randomFloat(4, 100, 10000),
            'currency'    => 'NGN',
            'description' => 'Trading fee revenue',
            'reference'   => 'FEE-' . Str::uuid(),
        ];
    }
}
