<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $demoUser = User::firstOrCreate(
            ['email' => 'demo@mbanking.test'],
            ['name' => 'Andi Demo', 'password' => Hash::make('password')],
        );
        $recipient = User::firstOrCreate(
            ['email' => 'sari@mbanking.test'],
            ['name' => 'Sari Demo', 'password' => Hash::make('password')],
        );

        $demoUser->bankAccount()->updateOrCreate([], [
            'account_number' => '100000000001',
            'balance' => 50000000,
        ]);
        $recipient->bankAccount()->firstOrCreate([], [
            'account_number' => '100000000002',
            'balance' => 2000000,
        ]);
    }
}
