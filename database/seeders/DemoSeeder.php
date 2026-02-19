<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\WalletService;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Create demo user
        $user = User::create([
            'name'              => 'Demo User',
            'email'             => 'demo@pgold.com',
            'phone'             => '08000000000',
            'password'          => 'password',
            'email_verified_at' => now(),
        ]);

        // Fund wallet with 1,000,000 NGN
        $walletService = app(WalletService::class);
        $walletService->deposit($user, 1000000, 'Initial demo deposit');

        // Create additional test users
        User::factory(3)->create();

        $this->command->info('Demo seeder completed:');
        $this->command->info('  Email: demo@pgold.com');
        $this->command->info('  Password: password');
        $this->command->info('  Naira Balance: NGN 1,000,000');
    }
}
