<?php

namespace Tests\Feature;

use App\Models\BankAccount;
use App\Models\BankTransaction;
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

    public function test_top_up_credits_balance_and_creates_a_receipt(): void
    {
        [$user, $account] = $this->makeAccount('topup@example.test', 'Top Up User', 25000);

        $response = $this->actingAs($user)->post('/top-up', ['amount' => 100000]);
        $transaction = BankTransaction::firstOrFail();

        $response
            ->assertRedirect(route('transactions.receipt', $transaction))
            ->assertSessionHas('status');
        $this->assertSame(125000, $account->fresh()->balance);
        $this->assertSame('credit', $transaction->type);
        $this->assertSame(100000, $transaction->amount);
        $this->assertSame('top_up', $transaction->metadata['transaction_type']);
        $this->get(route('transactions.receipt', $transaction))
            ->assertOk()
            ->assertSee('Top Up Saldo')
            ->assertSee('Simulasi');
    }

    public function test_top_up_form_discloses_that_it_is_simulated(): void
    {
        [$user] = $this->makeAccount('topup@example.test', 'Top Up User', 25000);

        $this->actingAs($user)
            ->get('/top-up')
            ->assertOk()
            ->assertSee('Saldo akan langsung bertambah')
            ->assertSee('Tidak ada pembayaran uang sungguhan');
    }

    public function test_top_up_rejects_amount_below_the_minimum(): void
    {
        [$user, $account] = $this->makeAccount('topup@example.test', 'Top Up User', 25000);

        $this->actingAs($user)
            ->post('/top-up', ['amount' => 999])
            ->assertSessionHasErrors('amount');

        $this->assertSame(25000, $account->fresh()->balance);
        $this->assertDatabaseCount('bank_transactions', 0);
    }

    public function test_transfer_moves_funds_and_records_both_sides(): void
    {
        [$sender, $senderAccount] = $this->makeAccount('sender@example.test', 'Sender', 100000);
        [, $recipientAccount] = $this->makeAccount('recipient@example.test', 'Recipient', 25000);

        $response = $this->actingAs($sender)->post('/transfer', [
            'destination_bank' => 'nusabank',
            'destination_account' => $recipientAccount->account_number,
            'amount' => 30000,
            'description' => 'Uji transfer',
        ])->assertSessionHas('status');

        $transaction = BankTransaction::where('bank_account_id', $senderAccount->id)->firstOrFail();
        $response->assertRedirect(route('transactions.receipt', $transaction));
        $this->assertSame(70000, $senderAccount->fresh()->balance);
        $this->assertSame(55000, $recipientAccount->fresh()->balance);
        $this->assertDatabaseCount('bank_transactions', 2);
    }

    public function test_transfer_with_insufficient_balance_does_not_change_accounts(): void
    {
        [$sender, $senderAccount] = $this->makeAccount('sender@example.test', 'Sender', 5000);
        [, $recipientAccount] = $this->makeAccount('recipient@example.test', 'Recipient', 1000);

        $this->actingAs($sender)->post('/transfer', [
            'destination_bank' => 'nusabank',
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
            'destination_bank' => 'nusabank',
            'destination_account' => $account->account_number,
            'amount' => 1000,
        ])->assertSessionHasErrors('destination_account');

        $this->assertSame(10000, $account->fresh()->balance);
        $this->assertDatabaseCount('bank_transactions', 0);
    }

    public function test_nusabank_transfer_requires_exactly_twelve_account_digits(): void
    {
        [$sender] = $this->makeAccount('sender@example.test', 'Sender', 100000);

        $this->actingAs($sender)->post('/transfer', [
            'destination_bank' => 'nusabank',
            'destination_account' => '37505900694',
            'amount' => 1000,
        ])->assertSessionHasErrors([
            'destination_account' => 'Untuk rekening NusaBank, nomor rekening harus tepat 12 angka.',
        ]);
    }

    public function test_transfer_form_explains_the_account_format_and_offers_banks(): void
    {
        [$user] = $this->makeAccount('sender@example.test', 'Sender', 100000);

        $this->actingAs($user)
            ->get('/transfer')
            ->assertOk()
            ->assertSee('12 angka')
            ->assertSee('Bank Central Asia (BCA)')
            ->assertSee('Nama pemilik rekening');
    }

    public function test_external_bank_transfer_debits_account_and_saves_receipt_details(): void
    {
        [$sender, $senderAccount] = $this->makeAccount('sender@example.test', 'Sender', 100000);

        $response = $this->actingAs($sender)->post('/transfer', [
            'destination_bank' => 'bca',
            'destination_account' => '12345678901',
            'destination_name' => 'Penerima BCA',
            'amount' => 30000,
        ]);

        $transaction = BankTransaction::firstOrFail();
        $response->assertRedirect(route('transactions.receipt', $transaction));
        $this->assertSame(70000, $senderAccount->fresh()->balance);
        $this->assertSame('Bank Central Asia (BCA)', $transaction->metadata['destination_bank']);
        $this->assertSame('12345678901', $transaction->metadata['destination_account']);
        $this->assertDatabaseCount('bank_transactions', 1);
        $this->get(route('transactions.receipt', $transaction))
            ->assertOk()
            ->assertSee('Penerima BCA')
            ->assertSee('Bank Central Asia (BCA)');
    }

    public function test_supported_bill_payments_debit_balance_and_create_receipts(): void
    {
        [$user, $account] = $this->makeAccount('payer@example.test', 'Payer', 100000);

        foreach ([
            ['electricity', 'PLN-12345678', 10000],
            ['pdam', 'PDAM123456', 20000],
            ['bpjs', 'BPJS123456789', 30000],
        ] as [$service, $customerNumber, $amount]) {
            $response = $this->actingAs($user)->post('/payments', [
                'service' => $service,
                'customer_number' => $customerNumber,
                'amount' => $amount,
            ]);

            $transaction = BankTransaction::latest('id')->firstOrFail();
            $response->assertRedirect(route('transactions.receipt', $transaction));
            $this->assertSame($service, $transaction->metadata['service_code']);
            $this->assertSame($customerNumber, $transaction->metadata['customer_number']);
        }

        $this->assertSame(40000, $account->fresh()->balance);
        $this->assertDatabaseCount('bank_transactions', 3);
        $this->get('/payments')->assertOk()->assertSee('BPJS Kesehatan')->assertSee('PDAM');
    }

    public function test_purchase_deducts_balance_and_creates_purchase_receipt(): void
    {
        [$user, $account] = $this->makeAccount('buyer@example.test', 'Buyer', 200000);

        $response = $this->actingAs($user)->post('/purchase', [
            'category' => 'pulsa',
            'provider' => 'telkomsel',
            'product_code' => 'tsel-50',
            'destination_number' => '081234567890',
            'recipient_name' => 'Pembeli Demo',
        ]);

        $transaction = BankTransaction::firstOrFail();
        $response->assertRedirect(route('transactions.receipt', $transaction));
        $this->assertSame(150000, $account->fresh()->balance);
        $this->assertSame(50000, $transaction->amount);
        $this->assertSame('purchase', $transaction->metadata['transaction_type']);
        $this->assertSame('Telkomsel', $transaction->metadata['provider_name']);
        $this->assertSame('Pulsa 50.000', $transaction->metadata['product_name']);
        $this->assertSame('081234567890', $transaction->metadata['destination_number']);
        $this->get(route('transactions.receipt', $transaction))
            ->assertOk()
            ->assertSee('Pembelian Pulsa')
            ->assertSee('Pulsa 50.000');
    }

    public function test_purchase_rejects_product_that_does_not_match_provider(): void
    {
        [$user, $account] = $this->makeAccount('buyer@example.test', 'Buyer', 100000);

        $this->actingAs($user)->post('/purchase', [
            'category' => 'pulsa',
            'provider' => 'telkomsel',
            'product_code' => 'isat-50',
            'destination_number' => '081234567890',
        ])->assertSessionHasErrors('product_code');

        $this->assertSame(100000, $account->fresh()->balance);
        $this->assertDatabaseCount('bank_transactions', 0);
    }

    public function test_purchase_form_lists_catalog_and_purchase_action(): void
    {
        [$user] = $this->makeAccount('buyer@example.test', 'Buyer', 100000);

        $this->actingAs($user)
            ->get('/purchase')
            ->assertOk()
            ->assertSee('Paket Data')
            ->assertSee('Voucher Digital')
            ->assertSee('Nomor tujuan');
    }

    public function test_bill_payment_with_insufficient_balance_does_not_create_transaction(): void
    {
        [$user, $account] = $this->makeAccount('payer@example.test', 'Payer', 5000);

        $this->actingAs($user)->post('/payments', [
            'service' => 'electricity',
            'customer_number' => 'PLN12345678',
            'amount' => 10000,
        ])->assertSessionHasErrors('amount');

        $this->assertSame(5000, $account->fresh()->balance);
        $this->assertDatabaseCount('bank_transactions', 0);
    }

    public function test_receipt_is_not_visible_to_another_user(): void
    {
        [$owner, $ownerAccount] = $this->makeAccount('owner@example.test', 'Owner', 10000);
        [$otherUser] = $this->makeAccount('other@example.test', 'Other', 10000);
        $transaction = BankTransaction::create([
            'bank_account_id' => $ownerAccount->id,
            'type' => 'debit',
            'amount' => 1000,
            'reference' => 'RECEIPTREFERENCE',
            'description' => 'Pembayaran simulasi',
            'metadata' => ['transaction_type' => 'bill_payment'],
        ]);

        $this->actingAs($otherUser)
            ->get(route('transactions.receipt', $transaction))
            ->assertNotFound();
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
