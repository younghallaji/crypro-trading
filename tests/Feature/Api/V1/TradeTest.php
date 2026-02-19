<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\MocksCoinGecko;

class TradeTest extends TestCase
{
    use RefreshDatabase, MocksCoinGecko;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->mockCoinGeckoSuccess();
    }

    private function fundWallet(float $amount): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => $amount]);
    }

    // BTC rate: 97,500,000 NGN, ETH rate: 5,250,000 NGN, fee: 1.5%

    // ---- BUY TESTS ----

    public function test_user_can_buy_crypto(): void
    {
        $this->fundWallet(200000000);

        // Spend 100,000 NGN on BTC
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 100000,
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id', 'reference', 'type', 'crypto_currency', 'crypto_amount',
                    'rate', 'naira_amount', 'fee_percentage', 'fee_amount', 'net_amount',
                    'status', 'created_at',
                ],
            ])
            ->assertJsonPath('data.type', 'buy')
            ->assertJsonPath('data.crypto_currency', 'BTC')
            ->assertJsonPath('data.status', 'completed');
    }

    public function test_buy_deducts_correct_naira_amount(): void
    {
        $this->fundWallet(200000000);

        // Spend 100,000 NGN on BTC
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 100000,
            ]);

        // Total debited from wallet = 100,000 NGN (the amount the user specified)
        $wallet = $this->user->wallet->fresh();
        $expectedBalance = bcsub('200000000.0000', '100000.0000', 4);
        $this->assertEquals($expectedBalance, $wallet->balance);
    }

    public function test_buy_credits_correct_crypto_amount(): void
    {
        $this->fundWallet(200000000);

        // Spend 100,000 NGN on BTC
        // grossNaira = 100000 / 1.015 = 98522.1674
        // cryptoAmount = 98522.1674 / 97500000 = 0.00101099 (approx)
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 100000,
            ]);

        $cryptoAmount = $response->json('data.crypto_amount');
        $cryptoWallet = $this->user->cryptoWallets()->where('crypto_currency', 'BTC')->first();
        $this->assertEquals($cryptoAmount, $cryptoWallet->balance);

        // Verify crypto amount is reasonable (around 0.001 BTC for 100k NGN)
        $this->assertGreaterThan(0, (float) $cryptoAmount);
    }

    public function test_buy_creates_all_related_records(): void
    {
        $this->fundWallet(200000000);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 100000,
            ]);

        $this->assertDatabaseCount('trades', 1);
        // Naira transactions: 1 deposit + 1 trade_debit
        $this->assertDatabaseCount('transactions', 2);
        // Crypto transaction: 1 trade_credit
        $this->assertDatabaseCount('crypto_transactions', 1);
        // Platform ledger: 1 fee entry
        $this->assertDatabaseCount('platform_ledger_entries', 1);
    }

    public function test_buy_fails_with_insufficient_naira_balance(): void
    {
        // Don't fund the wallet (balance is 0)
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 100000,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('error_code', 'INSUFFICIENT_BALANCE');
    }

    public function test_buy_fails_below_minimum_naira_amount(): void
    {
        $this->fundWallet(200000000);

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 500, // Below minimum 1,000 NGN
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('amount');
    }

    public function test_buy_fails_with_unsupported_crypto(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'DOGE',
                'amount'          => 100000,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('crypto_currency');
    }

    public function test_buy_response_includes_calculated_crypto_amount(): void
    {
        $this->fundWallet(200000000);

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 100000,
            ]);

        $response->assertStatus(201);
        $data = $response->json('data');

        // net_amount = total user spent (100,000 NGN)
        $this->assertEquals('100000.0000', $data['net_amount']);
        // fee_percentage is 1.5
        $this->assertEquals('1.50', $data['fee_percentage']);
        // crypto_amount should be > 0
        $this->assertGreaterThan(0, (float) $data['crypto_amount']);
        // naira_amount (gross, before fee) should be less than total
        $this->assertLessThan((float) $data['net_amount'], (float) $data['naira_amount']);
    }

    // ---- SELL TESTS ----

    public function test_user_can_sell_crypto(): void
    {
        $this->fundWallet(200000000);

        // Buy BTC first (spend 1M NGN)
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 1000000,
            ]);

        // Sell to receive 100,000 NGN
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/sell', [
                'crypto_currency' => 'BTC',
                'amount'          => 100000,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'sell')
            ->assertJsonPath('data.crypto_currency', 'BTC')
            ->assertJsonPath('data.status', 'completed');
    }

    public function test_sell_credits_correct_naira_amount(): void
    {
        $this->fundWallet(200000000);

        // Buy BTC first
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 1000000,
            ]);

        $balanceAfterBuy = $this->user->wallet->fresh()->balance;

        // Sell to receive 100,000 NGN
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/sell', [
                'crypto_currency' => 'BTC',
                'amount'          => 100000,
            ]);

        // User should receive exactly 100,000 NGN (the amount they requested)
        $expectedBalance = bcadd($balanceAfterBuy, '100000.0000', 4);
        $this->assertEquals($expectedBalance, $this->user->wallet->fresh()->balance);
    }

    public function test_sell_deducts_correct_crypto_amount(): void
    {
        $this->fundWallet(200000000);

        // Buy BTC first
        $buyResponse = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 1000000,
            ]);

        $btcAfterBuy = $this->user->cryptoWallets()->where('crypto_currency', 'BTC')->first()->balance;

        // Sell to receive 100,000 NGN
        $sellResponse = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/sell', [
                'crypto_currency' => 'BTC',
                'amount'          => 100000,
            ]);

        $cryptoSold = $sellResponse->json('data.crypto_amount');
        $expectedBtc = bcsub($btcAfterBuy, $cryptoSold, 8);
        $actualBtc = $this->user->cryptoWallets()->where('crypto_currency', 'BTC')->first()->balance;
        $this->assertEquals($expectedBtc, $actualBtc);
    }

    public function test_sell_fails_with_insufficient_crypto_balance(): void
    {
        // No crypto balance
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/sell', [
                'crypto_currency' => 'BTC',
                'amount'          => 100000,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('error_code', 'INSUFFICIENT_BALANCE');
    }

    public function test_fee_revenue_is_recorded_in_platform_ledger(): void
    {
        $this->fundWallet(200000000);

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 100000,
            ]);

        $this->assertDatabaseHas('platform_ledger_entries', [
            'type'     => 'fee_revenue',
            'currency' => 'NGN',
        ]);

        $entry = \App\Models\PlatformLedgerEntry::first();
        $this->assertEquals($response->json('data.fee_amount'), $entry->amount);
    }

    // ---- TRADE HISTORY TESTS ----

    public function test_user_can_list_trades(): void
    {
        $this->fundWallet(200000000);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', ['crypto_currency' => 'BTC', 'amount' => 100000]);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', ['crypto_currency' => 'ETH', 'amount' => 50000]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/trades');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure([
                'data' => ['*' => ['id', 'reference', 'type', 'crypto_currency']],
                'meta' => ['current_page', 'total'],
            ]);
    }

    public function test_user_can_view_trade_by_reference(): void
    {
        $this->fundWallet(200000000);

        $buyResponse = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', ['crypto_currency' => 'BTC', 'amount' => 100000]);

        $reference = $buyResponse->json('data.reference');

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/trades/{$reference}");

        $response->assertOk()
            ->assertJsonPath('data.reference', $reference);
    }

    public function test_trades_can_be_filtered_by_type(): void
    {
        $this->fundWallet(200000000);

        // Buy BTC (spend 1M NGN)
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', ['crypto_currency' => 'BTC', 'amount' => 1000000]);

        // Sell to receive 100k NGN
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/sell', ['crypto_currency' => 'BTC', 'amount' => 100000]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/trades?type=sell');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'sell');
    }
}
