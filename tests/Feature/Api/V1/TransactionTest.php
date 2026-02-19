<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransactionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();

        // Create some transactions
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 100000]);
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/withdraw', ['amount' => 20000]);
        $this->actingAs($this->user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 50000]);
    }

    public function test_user_can_list_transactions(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/transactions');

        $response->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'reference', 'type', 'amount', 'balance_before', 'balance_after', 'created_at'],
                ],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
    }

    public function test_transactions_are_paginated(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/transactions?per_page=2');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3);
    }

    public function test_transactions_can_be_filtered_by_type(): void
    {
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/transactions?type=deposit');

        $response->assertOk()
            ->assertJsonCount(2, 'data');

        foreach ($response->json('data') as $tx) {
            $this->assertEquals('deposit', $tx['type']);
        }
    }

    public function test_transactions_can_be_filtered_by_date_range(): void
    {
        $today = now()->format('Y-m-d');

        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson("/api/v1/transactions?date_from={$today}&date_to={$today}");

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }

    public function test_user_cannot_see_other_users_transactions(): void
    {
        $otherUser = User::factory()->create();

        $this->actingAs($otherUser, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 5000]);

        // Other user should only see their own transaction
        $response = $this->actingAs($otherUser, 'sanctum')
            ->getJson('/api/v1/transactions');

        $response->assertOk()
            ->assertJsonCount(1, 'data');

        // Original user still sees 3
        $response = $this->actingAs($this->user, 'sanctum')
            ->getJson('/api/v1/transactions');

        $response->assertOk()
            ->assertJsonCount(3, 'data');
    }
}
