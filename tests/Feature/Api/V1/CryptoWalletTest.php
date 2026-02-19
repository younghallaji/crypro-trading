<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CryptoWalletTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_can_list_all_crypto_wallets(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/crypto-wallets');

        $response->assertOk()
            ->assertJsonCount(3, 'data');

        $currencies = collect($response->json('data'))->pluck('crypto_currency')->sort()->values();
        $this->assertEquals(['BTC', 'ETH', 'USDT'], $currencies->toArray());
    }

    public function test_user_can_view_specific_crypto_wallet(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/crypto-wallets/btc');

        $response->assertOk()
            ->assertJsonPath('data.crypto_currency', 'BTC')
            ->assertJsonPath('data.balance', '0.00000000');
    }

    public function test_invalid_crypto_returns_404(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/crypto-wallets/DOGE');

        $response->assertStatus(404);
    }
}
