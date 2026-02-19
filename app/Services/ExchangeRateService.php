<?php

namespace App\Services;

use App\DTOs\Trading\CryptoRateDTO;
use App\DTOs\Trading\CryptoRatesCollection;
use App\Enums\CryptoCurrency;
use App\Exceptions\RatesUnavailableException;
use App\Models\ExchangeRate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExchangeRateService
{
    private const CACHE_KEY = 'crypto_rates:all';

    public function getRates(): CryptoRatesCollection
    {
        // Layer 1: Cache
        $cached = Cache::get(self::CACHE_KEY);
        if ($cached instanceof CryptoRatesCollection) {
            return $cached;
        }

        // Layer 2: CoinGecko API
        try {
            $collection = $this->fetchFromCoinGecko();
            Cache::put(self::CACHE_KEY, $collection, config('trading.coingecko.cache_ttl'));
            $this->persistRates($collection);

            return $collection;
        } catch (\Exception $e) {
            Log::warning('CoinGecko API failed, falling back to database', ['error' => $e->getMessage()]);
        }

        // Layer 3: Database fallback
        return $this->fetchFromDatabase();
    }

    public function getRateFor(CryptoCurrency $crypto): CryptoRateDTO
    {
        $rates = $this->getRates();
        $rate = $rates->forCrypto($crypto->value);

        if (! $rate) {
            throw new RatesUnavailableException("Rate not available for {$crypto->value}");
        }

        return $rate;
    }

    private function fetchFromCoinGecko(): CryptoRatesCollection
    {
        $ids = implode(',', array_values(config('trading.coingecko_ids')));
        $baseUrl = config('trading.coingecko.base_url');
        $timeout = config('trading.coingecko.timeout');
        $retryTimes = config('trading.coingecko.retry_times');
        $retrySleep = config('trading.coingecko.retry_sleep_ms');

        $response = Http::retry($retryTimes, $retrySleep)
            ->timeout($timeout)
            ->get("{$baseUrl}/simple/price", [
                'ids'           => $ids,
                'vs_currencies' => 'usd,ngn',
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('CoinGecko API returned status: ' . $response->status());
        }

        $data = $response->json();
        $collection = new CryptoRatesCollection();
        $now = Carbon::now();

        foreach (config('trading.coingecko_ids') as $symbol => $coingeckoId) {
            if (! isset($data[$coingeckoId])) {
                continue;
            }

            $usdPrice = (string) $data[$coingeckoId]['usd'];
            $ngnPrice = (string) $data[$coingeckoId]['ngn'];
            $usdNgnRate = bccomp($usdPrice, '0', 8) > 0
                ? bcdiv($ngnPrice, $usdPrice, 4)
                : '0.0000';

            $collection->add(new CryptoRateDTO(
                crypto: $symbol,
                usdPrice: $usdPrice,
                ngnPrice: $ngnPrice,
                usdNgnRate: $usdNgnRate,
                source: 'coingecko',
                fetchedAt: $now,
            ));
        }

        return $collection;
    }

    private function fetchFromDatabase(): CryptoRatesCollection
    {
        $staleThreshold = config('trading.coingecko.stale_threshold', 600);
        $minTime = Carbon::now()->subSeconds($staleThreshold);

        $collection = new CryptoRatesCollection();

        foreach (CryptoCurrency::cases() as $crypto) {
            $rate = ExchangeRate::where('crypto_currency', $crypto->value)
                ->where('fetched_at', '>=', $minTime)
                ->latest('fetched_at')
                ->first();

            if ($rate) {
                $collection->add(new CryptoRateDTO(
                    crypto: $crypto->value,
                    usdPrice: $rate->usd_price,
                    ngnPrice: $rate->ngn_price,
                    usdNgnRate: $rate->usd_ngn_rate,
                    source: 'database_fallback',
                    fetchedAt: $rate->fetched_at,
                ));
            }
        }

        if (count($collection->all()) === 0) {
            throw new RatesUnavailableException();
        }

        return $collection;
    }

    private function persistRates(CryptoRatesCollection $collection): void
    {
        foreach ($collection->all() as $rate) {
            ExchangeRate::create([
                'crypto_currency' => $rate->crypto,
                'usd_price'       => $rate->usdPrice,
                'ngn_price'       => $rate->ngnPrice,
                'usd_ngn_rate'    => $rate->usdNgnRate,
                'source'          => $rate->source,
                'fetched_at'      => $rate->fetchedAt,
            ]);
        }
    }
}
