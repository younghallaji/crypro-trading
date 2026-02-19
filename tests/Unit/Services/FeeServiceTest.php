<?php

namespace Tests\Unit\Services;

use App\Services\FeeService;
use Tests\TestCase;

class FeeServiceTest extends TestCase
{
    private FeeService $feeService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->feeService = new FeeService();
    }

    public function test_buy_fee_calculation(): void
    {
        $fee = $this->feeService->calculateFee('100000', '1.5');
        $this->assertEquals('1500.0000', $fee);
    }

    public function test_sell_fee_calculation(): void
    {
        $fee = $this->feeService->calculateFee('50000', '1.5');
        $this->assertEquals('750.0000', $fee);
    }

    public function test_buy_total_includes_fee(): void
    {
        $total = $this->feeService->calculateBuyTotal('100000');
        $this->assertEquals('101500.0000', $total);
    }

    public function test_sell_net_deducts_fee(): void
    {
        $net = $this->feeService->calculateSellNet('100000');
        $this->assertEquals('98500.0000', $net);
    }

    public function test_fee_with_small_amount(): void
    {
        $fee = $this->feeService->calculateFee('1000', '1.5');
        $this->assertEquals('15.0000', $fee);
    }

    public function test_fee_percentages_from_config(): void
    {
        $this->assertEquals('1.5', $this->feeService->getBuyFeePercentage());
        $this->assertEquals('1.5', $this->feeService->getSellFeePercentage());
    }
}
