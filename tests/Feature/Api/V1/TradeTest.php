<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Models\Wallet;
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

    // ---- BUY TESTS ----

    public function test_user_can_buy_crypto(): void
    {
        $this->fundWallet(200000000); // 200M NGN

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.001,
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

    public function test_buy_deducts_correct_naira_amount_with_fee(): void
    {
        $this->fundWallet(200000000);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.001,
            ]);

        // BTC rate = 97,500,000 NGN
        // 0.001 BTC = 97,500 NGN gross
        // Fee = 97,500 * 1.5% = 1,462.5
        // Total debit = 98,962.5
        $wallet = $this->user->wallet->fresh();
        $expectedBalance = bcsub('200000000', '98962.5000', 4);
        $this->assertEquals($expectedBalance, $wallet->balance);
    }

    public function test_buy_credits_correct_crypto_amount(): void
    {
        $this->fundWallet(200000000);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.001,
            ]);

        $cryptoWallet = $this->user->cryptoWallets()->where('crypto_currency', 'BTC')->first();
        $this->assertEquals('0.00100000', $cryptoWallet->balance);
    }

    public function test_buy_creates_all_related_records(): void
    {
        $this->fundWallet(200000000);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.001,
            ]);

        // Trade record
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
                'amount'          => 0.001,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('error_code', 'INSUFFICIENT_BALANCE');
    }

    public function test_buy_fails_below_minimum_crypto_amount(): void
    {
        $this->fundWallet(200000000);

        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.000001, // Below BTC minimum of 0.00001
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('error_code', 'MINIMUM_AMOUNT');
    }

    public function test_buy_fails_with_unsupported_crypto(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'DOGE',
                'amount'          => 1,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('crypto_currency');
    }

    // ---- SELL TESTS ----

    public function test_user_can_sell_crypto(): void
    {
        $this->fundWallet(200000000);

        // Buy first
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.01,
            ]);

        // Then sell
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/sell', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.005,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.type', 'sell')
            ->assertJsonPath('data.crypto_currency', 'BTC')
            ->assertJsonPath('data.status', 'completed');
    }

    public function test_sell_credits_correct_naira_amount_after_fee(): void
    {
        $this->fundWallet(200000000);

        // Buy 0.01 BTC
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.01,
            ]);

        $balanceAfterBuy = $this->user->wallet->fresh()->balance;

        // Sell 0.005 BTC
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/sell', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.005,
            ]);

        // 0.005 BTC at 97,500,000 = 487,500 NGN gross
        // Fee = 487,500 * 1.5% = 7,312.5
        // Net credit = 480,187.5
        $expectedBalance = bcadd($balanceAfterBuy, '480187.5000', 4);
        $this->assertEquals($expectedBalance, $this->user->wallet->fresh()->balance);
    }

    public function test_sell_deducts_correct_crypto_amount(): void
    {
        $this->fundWallet(200000000);

        // Buy 0.01 BTC
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.01,
            ]);

        // Sell 0.005 BTC
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/sell', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.005,
            ]);

        $cryptoWallet = $this->user->cryptoWallets()->where('crypto_currency', 'BTC')->first();
        $this->assertEquals('0.00500000', $cryptoWallet->balance);
    }

    public function test_sell_fails_with_insufficient_crypto_balance(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/sell', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.001,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('error_code', 'INSUFFICIENT_BALANCE');
    }

    public function test_fee_revenue_is_recorded_in_platform_ledger(): void
    {
        $this->fundWallet(200000000);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.001,
            ]);

        $this->assertDatabaseHas('platform_ledger_entries', [
            'type'     => 'fee_revenue',
            'currency' => 'NGN',
        ]);

        $entry = \App\Models\PlatformLedgerEntry::first();
        $this->assertEquals('1462.5000', $entry->amount);
    }

    // ---- TRADE HISTORY TESTS ----

    public function test_user_can_list_trades(): void
    {
        $this->fundWallet(200000000);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', ['crypto_currency' => 'BTC', 'amount' => 0.001]);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', ['crypto_currency' => 'ETH', 'amount' => 0.01]);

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
            ->postJson('/api/v1/trades/buy', ['crypto_currency' => 'BTC', 'amount' => 0.001]);

        $reference = $buyResponse->json('data.reference');

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/trades/{$reference}");

        $response->assertOk()
            ->assertJsonPath('data.reference', $reference);
    }

    public function test_trades_can_be_filtered_by_type(): void
    {
        $this->fundWallet(200000000);

        // Buy BTC
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/buy', ['crypto_currency' => 'BTC', 'amount' => 0.01]);

        // Sell half
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/trades/sell', ['crypto_currency' => 'BTC', 'amount' => 0.005]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/trades?type=sell');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'sell');
    }
}
