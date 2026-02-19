<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Notifications\EmailVerificationOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;
use Tests\Traits\MocksCoinGecko;

class FullFlowTest extends TestCase
{
    use RefreshDatabase, MocksCoinGecko;

    public function test_complete_trading_flow(): void
    {
        Notification::fake();
        $this->mockCoinGeckoSuccess();

        // 1. Register
        $registerResponse = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Flow Test User',
            'email'                 => 'flow@test.com',
            'password'              => 'SecureP@ss1',
            'password_confirmation' => 'SecureP@ss1',
        ]);

        $registerResponse->assertStatus(201);
        $user = User::where('email', 'flow@test.com')->first();

        // 1b. Verify OTP was sent
        Notification::assertSentTo($user, EmailVerificationOtp::class);

        // 1c. Verify email (simulate verification)
        $user->forceFill(['email_verified_at' => now()])->save();

        // 2. Check initial wallet balance (should be 0)
        $walletResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/wallet');
        $walletResponse->assertOk()
            ->assertJsonPath('data.balance', '0.0000');

        // 3. Deposit Naira
        $depositResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 500000000]);
        $depositResponse->assertOk()
            ->assertJsonPath('data.wallet.balance', '500000000.0000');

        // 4. Check rates (public endpoint)
        $ratesResponse = $this->getJson('/api/v1/rates');
        $ratesResponse->assertOk()
            ->assertJsonCount(3, 'data');

        // 5. Buy BTC (spend 1,000,000 NGN)
        $buyResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 1000000,
            ]);
        $buyResponse->assertStatus(201)
            ->assertJsonPath('data.type', 'buy')
            ->assertJsonPath('data.crypto_currency', 'BTC');

        $btcBought = $buyResponse->json('data.crypto_amount');

        // 6. Check crypto wallet has the BTC
        $cryptoResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/crypto-wallets/btc');
        $cryptoResponse->assertOk()
            ->assertJsonPath('data.balance', $btcBought);

        // 7. Buy ETH (spend 500,000 NGN)
        $buyEthResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'ETH',
                'amount'          => 500000,
            ]);
        $buyEthResponse->assertStatus(201);

        // 8. Sell BTC to receive 200,000 NGN
        $sellResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/trades/sell', [
                'crypto_currency' => 'BTC',
                'amount'          => 200000,
            ]);
        $sellResponse->assertStatus(201)
            ->assertJsonPath('data.type', 'sell');

        // 9. Check BTC balance decreased
        $btcSold = $sellResponse->json('data.crypto_amount');
        $expectedBtc = bcsub($btcBought, $btcSold, 8);
        $cryptoResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/crypto-wallets/btc');
        $cryptoResponse->assertOk()
            ->assertJsonPath('data.balance', $expectedBtc);

        // 10. Check trade history (2 buys + 1 sell = 3)
        $tradesResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/trades');
        $tradesResponse->assertOk()
            ->assertJsonCount(3, 'data');

        // 11. Check transaction history
        $txResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/transactions');
        $txResponse->assertOk();
        // 1 deposit + 2 buy trade_debits + 1 sell trade_credit = 4
        $this->assertCount(4, $txResponse->json('data'));

        // 12. Check crypto transaction history
        $cryptoTxResponse = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/crypto-transactions');
        $cryptoTxResponse->assertOk();
        // 2 buy trade_credits + 1 sell trade_debit = 3
        $this->assertCount(3, $cryptoTxResponse->json('data'));

        // 13. Verify platform collected fees (3 trades)
        $this->assertDatabaseCount('platform_ledger_entries', 3);

        // 14. Verify wallet has positive balance
        $walletCheck = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/wallet');
        $currentBalance = (float) $walletCheck->json('data.balance');
        $this->assertGreaterThan(0, $currentBalance);

        // 15. Withdraw some Naira
        $withdrawResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/wallet/withdraw', ['amount' => 10000]);
        $withdrawResponse->assertOk();

        // 16. Logout
        $logoutResponse = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/logout');
        $logoutResponse->assertOk();
    }
}
