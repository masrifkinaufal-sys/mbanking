<?php

namespace App\Http\Controllers;

use App\Models\BankTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TopUpController extends Controller
{
    public function create(Request $request): View
    {
        $account = $request->user()->bankAccount()->firstOrFail();

        return view('topup.create', compact('account'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1000', 'max:999999999'],
        ], [
            'amount.required' => 'Nominal top up wajib diisi.',
            'amount.integer' => 'Nominal harus berupa angka bulat dalam rupiah.',
            'amount.min' => 'Minimal top up adalah Rp1.000.',
            'amount.max' => 'Maksimal top up adalah Rp999.999.999.',
        ]);

        $transaction = DB::transaction(function () use ($request, $validated): BankTransaction {
            $account = $request->user()
                ->bankAccount()
                ->lockForUpdate()
                ->firstOrFail();
            $amount = (int) $validated['amount'];

            $account->increment('balance', $amount);

            return BankTransaction::create([
                'bank_account_id' => $account->id,
                'type' => 'credit',
                'amount' => $amount,
                'reference' => Str::upper(Str::random(16)),
                'description' => 'Top up saldo simulasi',
                'metadata' => [
                    'transaction_type' => 'top_up',
                    'service_name' => 'Top Up Saldo',
                    'channel' => 'Simulasi',
                ],
            ]);
        }, 3);

        return redirect()
            ->route('transactions.receipt', $transaction)
            ->with('status', 'Top up simulasi berhasil.');
    }
}
