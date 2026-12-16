<?php

namespace App\Http\Controllers;

use App\Models\BankTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    private const CATALOG = [
        'pulsa' => [
            'label' => 'Pulsa',
            'providers' => [
                'telkomsel' => ['label' => 'Telkomsel', 'products' => [
                    'tsel-25' => ['label' => 'Pulsa 25.000', 'amount' => 25000],
                    'tsel-50' => ['label' => 'Pulsa 50.000', 'amount' => 50000],
                    'tsel-100' => ['label' => 'Pulsa 100.000', 'amount' => 100000],
                ]],
                'indosat' => ['label' => 'Indosat', 'products' => [
                    'isat-25' => ['label' => 'Pulsa 25.000', 'amount' => 25000],
                    'isat-50' => ['label' => 'Pulsa 50.000', 'amount' => 50000],
                    'isat-100' => ['label' => 'Pulsa 100.000', 'amount' => 100000],
                ]],
                'xl' => ['label' => 'XL', 'products' => [
                    'xl-25' => ['label' => 'Pulsa 25.000', 'amount' => 25000],
                    'xl-50' => ['label' => 'Pulsa 50.000', 'amount' => 50000],
                ]],
            ],
        ],
        'data' => [
            'label' => 'Paket Data',
            'providers' => [
                'telkomsel' => ['label' => 'Telkomsel', 'products' => [
                    'tsel-data-10' => ['label' => 'Internet 10 GB / 30 Hari', 'amount' => 75000],
                    'tsel-data-25' => ['label' => 'Internet 25 GB / 30 Hari', 'amount' => 120000],
                ]],
                'indosat' => ['label' => 'Indosat', 'products' => [
                    'isat-data-12' => ['label' => 'Internet 12 GB / 30 Hari', 'amount' => 65000],
                ]],
                'xl' => ['label' => 'XL', 'products' => [
                    'xl-data-15' => ['label' => 'Internet 15 GB / 30 Hari', 'amount' => 85000],
                ]],
            ],
        ],
        'ewallet' => [
            'label' => 'Saldo E-Wallet',
            'providers' => [
                'dana' => ['label' => 'DANA', 'products' => [
                    'dana-50' => ['label' => 'Top Up DANA 50.000', 'amount' => 50000],
                    'dana-100' => ['label' => 'Top Up DANA 100.000', 'amount' => 100000],
                ]],
                'gopay' => ['label' => 'GoPay', 'products' => [
                    'gopay-50' => ['label' => 'Top Up GoPay 50.000', 'amount' => 50000],
                    'gopay-100' => ['label' => 'Top Up GoPay 100.000', 'amount' => 100000],
                ]],
                'ovo' => ['label' => 'OVO', 'products' => [
                    'ovo-50' => ['label' => 'Top Up OVO 50.000', 'amount' => 50000],
                    'ovo-100' => ['label' => 'Top Up OVO 100.000', 'amount' => 100000],
                ]],
            ],
        ],
        'voucher' => [
            'label' => 'Voucher Digital',
            'providers' => [
                'googleplay' => ['label' => 'Google Play', 'products' => [
                    'gp-50' => ['label' => 'Voucher Google Play 50.000', 'amount' => 50000],
                    'gp-100' => ['label' => 'Voucher Google Play 100.000', 'amount' => 100000],
                ]],
                'garena' => ['label' => 'Garena', 'products' => [
                    'garena-33' => ['label' => 'Voucher Garena 33.000', 'amount' => 33000],
                    'garena-66' => ['label' => 'Voucher Garena 66.000', 'amount' => 66000],
                ]],
            ],
        ],
    ];

    public function create(Request $request): View
    {
        $account = $request->user()->bankAccount()->firstOrFail();
        $catalog = self::CATALOG;

        return view('purchase.create', compact('account', 'catalog'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(self::CATALOG))],
            'provider' => ['required', 'string'],
            'product_code' => ['required', 'string'],
            'destination_number' => ['required', 'string', 'regex:/^[0-9]+$/', 'digits_between:8,20'],
            'recipient_name' => ['nullable', 'string', 'max:100'],
        ], [
            'category.required' => 'Pilih kategori pembelian.',
            'category.in' => 'Kategori pembelian tidak tersedia.',
            'provider.required' => 'Pilih penyedia.',
            'product_code.required' => 'Pilih produk.',
            'destination_number.required' => 'Nomor tujuan wajib diisi.',
            'destination_number.regex' => 'Nomor tujuan hanya boleh berisi angka.',
            'destination_number.digits_between' => 'Nomor tujuan harus terdiri dari 8 sampai 20 angka.',
        ]);

        $category = self::CATALOG[$validated['category']] ?? null;
        $provider = $category['providers'][$validated['provider']] ?? null;
        $product = $provider['products'][$validated['product_code']] ?? null;

        if (! $category || ! $provider || ! $product) {
            throw ValidationException::withMessages([
                'product_code' => 'Produk yang dipilih tidak sesuai dengan kategori dan penyedia.',
            ]);
        }

        $transaction = DB::transaction(function () use ($request, $validated, $category, $provider, $product): BankTransaction {
            $account = $request->user()
                ->bankAccount()
                ->lockForUpdate()
                ->firstOrFail();
            $amount = (int) $product['amount'];

            if ($account->balance < $amount) {
                throw ValidationException::withMessages([
                    'product_code' => 'Saldo tidak mencukupi untuk pembelian ini.',
                ]);
            }

            $account->decrement('balance', $amount);
            $providerName = $provider['label'];
            $productName = $product['label'];

            return BankTransaction::create([
                'bank_account_id' => $account->id,
                'type' => 'debit',
                'amount' => $amount,
                'reference' => Str::upper(Str::random(16)),
                'description' => 'Pembelian '.$productName.' - '.$validated['destination_number'],
                'metadata' => [
                    'transaction_type' => 'purchase',
                    'service_name' => 'Pembelian '.$category['label'],
                    'category' => $validated['category'],
                    'category_name' => $category['label'],
                    'provider' => $validated['provider'],
                    'provider_name' => $providerName,
                    'product_code' => $validated['product_code'],
                    'product_name' => $productName,
                    'destination_number' => $validated['destination_number'],
                    'recipient_name' => $validated['recipient_name'] ?? null,
                    'channel' => 'Simulasi',
                ],
            ]);
        }, 3);

        return redirect()
            ->route('transactions.receipt', $transaction)
            ->with('status', 'Pembelian simulasi berhasil.');
    }
}
