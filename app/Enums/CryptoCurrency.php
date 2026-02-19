<?php

namespace App\Enums;

enum CryptoCurrency: string
{
    case BTC  = 'BTC';
    case ETH  = 'ETH';
    case USDT = 'USDT';

    public function coingeckoId(): string
    {
        return match ($this) {
            self::BTC  => 'bitcoin',
            self::ETH  => 'ethereum',
            self::USDT => 'tether',
        };
    }

    public function minimumAmount(): string
    {
        return match ($this) {
            self::BTC  => '0.00001000',
            self::ETH  => '0.00100000',
            self::USDT => '1.00000000',
        };
    }
}
