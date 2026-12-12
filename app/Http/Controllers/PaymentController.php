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

class PaymentController extends Controller
{
    private const SERVICES = [
        'electricity' => 'Listrik PLN',
        'pdam' => 'PDAM',
        'bpjs' => 'BPJS Kesehatan',
    ];

    public function create(Request $request): View
    {
        $account = $request->user()->bankAccount()->firstOrFail();
        $services = self::SERVICES;

        return view('payments.create', compact('account', 'services'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'service' => ['required', Rule::in(array_keys(self::SERVICES))],
            'customer_number' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9-]+$/'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'amount' => ['required', 'integer', 'min:1000', 'max:999999999'],
        ], [
            'service.required' => 'Pilih jenis pembayaran.',
            'service.in' => 'Jenis pembayaran tidak tersedia.',
            'customer_number.required' => 'Nomor pelanggan atau peserta wajib diisi.',
            'customer_number.regex' => 'Nomor pelanggan hanya boleh berisi huruf, angka, dan tanda hubung.',
            'customer_number.max' => 'Nomor pelanggan maksimal 40 karakter.',
            'customer_name.max' => 'Nama pelanggan maksimal 100 karakter.',
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.integer' => 'Nominal harus berupa angka bulat dalam rupiah.',
            'amount.min' => 'Minimal pembayaran adalah Rp1.000.',
            'amount.max' => 'Maksimal pembayaran adalah Rp999.999.999.',
        ]);

        $transaction = DB::transaction(function () use ($request, $validated): BankTransaction {
            $account = $request->user()
                ->bankAccount()
                ->lockForUpdate()
                ->firstOrFail();
            $amount = (int) $validated['amount'];

            if ($account->balance < $amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Saldo tidak mencukupi untuk pembayaran ini.',
                ]);
            }

            $account->decrement('balance', $amount);
            $serviceName = self::SERVICES[$validated['service']];
            $reference = Str::upper(Str::random(16));

            return BankTransaction::create([
                'bank_account_id' => $account->id,
                'type' => 'debit',
                'amount' => $amount,
                'reference' => $reference,
                'description' => 'Pembayaran '.$serviceName.' - '.$validated['customer_number'],
                'metadata' => [
                    'transaction_type' => 'bill_payment',
                    'service_code' => $validated['service'],
                    'service_name' => $serviceName,
                    'customer_number' => $validated['customer_number'],
                    'customer_name' => $validated['customer_name'] ?? null,
                ],
            ]);
        }, 3);

        return redirect()
            ->route('transactions.receipt', $transaction)
            ->with('status', 'Pembayaran simulasi berhasil.');
    }
}
