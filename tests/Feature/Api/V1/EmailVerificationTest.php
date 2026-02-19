<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use App\Notifications\EmailVerificationOtp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;
use Tests\Traits\MocksCoinGecko;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase, MocksCoinGecko;

    public function test_otp_is_sent_on_registration(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Test User',
            'email'                 => 'test@example.com',
            'password'              => 'SecureP@ss1',
            'password_confirmation' => 'SecureP@ss1',
        ]);

        $user = User::where('email', 'test@example.com')->first();
        Notification::assertSentTo($user, EmailVerificationOtp::class);
    }

    public function test_user_can_verify_email_with_valid_otp(): void
    {
        $user = User::factory()->unverified()->create();
        $otp = '123456';

        Cache::put("email_otp:{$user->id}", Hash::make($otp), now()->addMinutes(15));

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/email/verify', ['code' => $otp]);

        $response->assertOk()
            ->assertJson(['message' => 'Email verified successfully.']);

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_verification_fails_with_invalid_otp(): void
    {
        $user = User::factory()->unverified()->create();
        $otp = '123456';

        Cache::put("email_otp:{$user->id}", Hash::make($otp), now()->addMinutes(15));

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/email/verify', ['code' => '999999']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('code');

        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_verification_fails_with_expired_otp(): void
    {
        $user = User::factory()->unverified()->create();

        // No OTP in cache (simulates expiration)

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/email/verify', ['code' => '123456']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }

    public function test_already_verified_user_gets_appropriate_response(): void
    {
        $user = User::factory()->create(); // verified by default

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/email/verify', ['code' => '123456']);

        $response->assertOk()
            ->assertJson(['message' => 'Email already verified.']);
    }

    public function test_user_can_resend_otp(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/email/resend');

        $response->assertOk()
            ->assertJson(['message' => 'Verification code sent.']);

        Notification::assertSentTo($user, EmailVerificationOtp::class);
    }

    public function test_resend_is_throttled_by_cooldown(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        Cache::put("email_otp_cooldown:{$user->id}", true, now()->addSeconds(60));

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/email/resend');

        $response->assertStatus(429)
            ->assertJson(['message' => 'Please wait before requesting a new code.']);

        Notification::assertNotSentTo($user, EmailVerificationOtp::class);
    }

    public function test_resend_returns_already_verified_for_verified_user(): void
    {
        $user = User::factory()->create(); // verified by default

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/email/resend');

        $response->assertOk()
            ->assertJson(['message' => 'Email already verified.']);
    }

    public function test_unverified_user_can_view_wallet(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/wallet');

        $response->assertOk();
    }

    public function test_unverified_user_can_view_profile(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/auth/user');

        $response->assertOk()
            ->assertJsonPath('data.email_verified_at', null);
    }

    public function test_unverified_user_cannot_deposit(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 50000]);

        $response->assertStatus(403)
            ->assertJsonPath('error_code', 'EMAIL_NOT_VERIFIED');
    }

    public function test_unverified_user_cannot_withdraw(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/wallet/withdraw', ['amount' => 10000]);

        $response->assertStatus(403)
            ->assertJsonPath('error_code', 'EMAIL_NOT_VERIFIED');
    }

    public function test_unverified_user_cannot_buy(): void
    {
        $this->mockCoinGeckoSuccess();

        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/trades/buy', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.001,
            ]);

        $response->assertStatus(403)
            ->assertJsonPath('error_code', 'EMAIL_NOT_VERIFIED');
    }

    public function test_unverified_user_cannot_sell(): void
    {
        $this->mockCoinGeckoSuccess();

        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/trades/sell', [
                'crypto_currency' => 'BTC',
                'amount'          => 0.001,
            ]);

        $response->assertStatus(403)
            ->assertJsonPath('error_code', 'EMAIL_NOT_VERIFIED');
    }

    public function test_verified_user_can_deposit(): void
    {
        $user = User::factory()->create(); // verified by default

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/wallet/deposit', ['amount' => 50000]);

        $response->assertOk();
    }

    public function test_verify_request_validates_code_format(): void
    {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/auth/email/verify', ['code' => '123']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('code');
    }
}
