<?php

namespace App\DTOs\Trading;

use Carbon\Carbon;

class CryptoRateDTO
{
    public function __construct(
        public readonly string $crypto,
        public readonly string $usdPrice,
        public readonly string $ngnPrice,
        public readonly string $usdNgnRate,
        public readonly string $source,
        public readonly Carbon $fetchedAt,
    ) {}
}
