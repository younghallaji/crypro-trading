<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_user_can_view_wallet_balance(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/wallet');

        $response->assertOk()
            ->assertJsonStructure(['data' => ['id', 'balance', 'currency', 'updated_at']])
            ->assertJsonPath('data.currency', 'NGN')
            ->assertJsonPath('data.balance', '0.0000');
    }

    public function test_user_can_deposit_naira(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 50000]);

        $response->assertOk()
            ->assertJsonPath('data.wallet.balance', '50000.0000')
            ->assertJsonPath('data.transaction.type', 'deposit')
            ->assertJsonPath('data.transaction.amount', '50000.0000');
    }

    public function test_deposit_creates_transaction_record(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 25000]);

        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('transactions', [
            'user_id'        => $this->user->id,
            'type'           => 'deposit',
            'balance_before' => '0.0000',
            'balance_after'  => '25000.0000',
        ]);
    }

    public function test_user_can_withdraw_naira(): void
    {
        // First deposit
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 100000]);

        // Then withdraw
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/withdraw', ['amount' => 30000]);

        $response->assertOk()
            ->assertJsonPath('data.wallet.balance', '70000.0000')
            ->assertJsonPath('data.transaction.type', 'withdrawal')
            ->assertJsonPath('data.transaction.amount', '30000.0000');
    }

    public function test_withdraw_fails_with_insufficient_balance(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/withdraw', ['amount' => 50000]);

        $response->assertStatus(422)
            ->assertJsonPath('error_code', 'INSUFFICIENT_BALANCE');
    }

    public function test_deposit_validates_minimum_amount(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 10]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('amount');
    }

    public function test_balance_snapshots_are_accurate(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 50000]);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 25000]);

        $transactions = $this->user->transactions()->orderBy('id')->get();

        $this->assertEquals('0.0000', $transactions[0]->balance_before);
        $this->assertEquals('50000.0000', $transactions[0]->balance_after);
        $this->assertEquals('50000.0000', $transactions[1]->balance_before);
        $this->assertEquals('75000.0000', $transactions[1]->balance_after);
    }

    public function test_multiple_deposits_accumulate(): void
    {
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 10000]);

        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 20000]);

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/wallet');

        $response->assertJsonPath('data.balance', '30000.0000');
    }
}
