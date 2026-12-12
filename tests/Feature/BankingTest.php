<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_demo_credentials_are_hidden_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->get('/login')
            ->assertDontSee('demo@mbanking.test')
            ->assertDontSee('Jalankan seeder lebih dahulu.');
    }

    public function test_demo_users_are_not_seeded_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->app->make(DatabaseSeeder::class)->run();

        $this->assertDatabaseMissing('users', ['email' => 'demo@mbanking.test']);
        $this->assertDatabaseMissing('users', ['email' => 'sari@mbanking.test']);
    }

    public function test_registration_creates_a_fifty_million_balance_account(): void
    {
        $this->post('/register', [
            'name' => 'Budi Test',
            'email' => 'budi@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'budi@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame(50000000, $user->bankAccount->balance);
        $this->assertSame(12, strlen($user->bankAccount->account_number));
    }

    public function test_transfer_moves_funds_and_records_both_sides(): void
    {
        [$sender, $senderAccount] = $this->makeAccount('sender@example.test', 'Sender', 100000);
        [, $recipientAccount] = $this->makeAccount('recipient@example.test', 'Recipient', 25000);

        $this->actingAs($sender)->post('/transfer', [
            'destination_account' => $recipientAccount->account_number,
            'amount' => 30000,
            'description' => 'Uji transfer',
        ])->assertRedirect('/dashboard')->assertSessionHas('status');

        $this->assertSame(70000, $senderAccount->fresh()->balance);
        $this->assertSame(55000, $recipientAccount->fresh()->balance);
        $this->assertDatabaseCount('bank_transactions', 2);
    }

    public function test_transfer_with_insufficient_balance_does_not_change_accounts(): void
    {
        [$sender, $senderAccount] = $this->makeAccount('sender@example.test', 'Sender', 5000);
        [, $recipientAccount] = $this->makeAccount('recipient@example.test', 'Recipient', 1000);

        $this->actingAs($sender)->post('/transfer', [
            'destination_account' => $recipientAccount->account_number,
            'amount' => 10000,
        ])->assertSessionHasErrors('amount');

        $this->assertSame(5000, $senderAccount->fresh()->balance);
        $this->assertSame(1000, $recipientAccount->fresh()->balance);
        $this->assertDatabaseCount('bank_transactions', 0);
    }

    public function test_account_cannot_transfer_to_itself(): void
    {
        [$user, $account] = $this->makeAccount('self@example.test', 'Self', 10000);

        $this->actingAs($user)->post('/transfer', [
            'destination_account' => $account->account_number,
            'amount' => 1000,
        ])->assertSessionHasErrors('destination_account');

        $this->assertSame(10000, $account->fresh()->balance);
        $this->assertDatabaseCount('bank_transactions', 0);
    }

    private function makeAccount(string $email, string $name, int $balance): array
    {
        $user = User::factory()->create(compact('email', 'name'));
        $account = BankAccount::create([
            'user_id' => $user->id,
            'account_number' => (string) fake()->unique()->numberBetween(100000000000, 999999999999),
            'balance' => $balance,
        ]);

        return [$user, $account];
    }
}
