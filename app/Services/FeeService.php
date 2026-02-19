<?php

namespace App\Services;

class FeeService
{
    public function getBuyFeePercentage(): string
    {
        return (string) config('trading.fees.buy');
    }

    public function getSellFeePercentage(): string
    {
        return (string) config('trading.fees.sell');
    }

    public function calculateFee(string $amount, string $percentage): string
    {
        return bcmul(
            bcdiv($amount, '100', 8),
            $percentage,
            4
        );
    }

    public function calculateBuyTotal(string $grossNaira): string
    {
        $fee = $this->calculateFee($grossNaira, $this->getBuyFeePercentage());

        return bcadd($grossNaira, $fee, 4);
    }

    public function calculateSellNet(string $grossNaira): string
    {
        $fee = $this->calculateFee($grossNaira, $this->getSellFeePercentage());

        return bcsub($grossNaira, $fee, 4);
    }
}
