<?php

namespace App\DTOs\Trading;

class CryptoRatesCollection
{
    /** @var array<string, CryptoRateDTO> */
    private array $rates = [];

    public function add(CryptoRateDTO $rate): void
    {
        $this->rates[$rate->crypto] = $rate;
    }

    public function forCrypto(string $crypto): ?CryptoRateDTO
    {
        return $this->rates[strtoupper($crypto)] ?? null;
    }

    /** @return CryptoRateDTO[] */
    public function all(): array
    {
        return array_values($this->rates);
    }
}
