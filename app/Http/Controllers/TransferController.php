<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransferController extends Controller
{
    public function create(Request $request): View
    {
        $account = $request->user()->bankAccount()->firstOrFail();

        return view('transfer.create', compact('account'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'destination_account' => ['required', 'digits:12'],
            'amount' => ['required', 'integer', 'min:1000', 'max:999999999'],
            'description' => ['nullable', 'string', 'max:120'],
        ], [
            'destination_account.required' => 'Nomor rekening tujuan wajib diisi.',
            'destination_account.digits' => 'Nomor rekening harus terdiri dari 12 angka.',
            'amount.required' => 'Nominal transfer wajib diisi.',
            'amount.integer' => 'Nominal harus berupa angka bulat dalam rupiah.',
            'amount.min' => 'Minimal transfer adalah Rp1.000.',
            'amount.max' => 'Maksimal transfer adalah Rp999.999.999.',
            'description.max' => 'Catatan maksimal 120 karakter.',
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $senderAccount = $request->user()->bankAccount()->firstOrFail();
            $recipientAccount = BankAccount::query()
                ->where('account_number', $validated['destination_account'])
                ->first();

            if (! $recipientAccount) {
                throw ValidationException::withMessages([
                    'destination_account' => 'Rekening tujuan tidak ditemukan.',
                ]);
            }

            if ($senderAccount->is($recipientAccount)) {
                throw ValidationException::withMessages([
                    'destination_account' => 'Tidak dapat transfer ke rekening sendiri.',
                ]);
            }

            $accounts = BankAccount::query()
                ->whereIn('id', [$senderAccount->id, $recipientAccount->id])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $senderAccount = $accounts->get($senderAccount->id);
            $recipientAccount = $accounts->get($recipientAccount->id);

            if (! $senderAccount || ! $recipientAccount) {
                throw ValidationException::withMessages([
                    'destination_account' => 'Rekening tidak tersedia untuk transfer.',
                ]);
            }

            $amount = (int) $validated['amount'];

            if ($senderAccount->balance < $amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Saldo tidak mencukupi untuk transfer ini.',
                ]);
            }

            $senderAccount->decrement('balance', $amount);
            $recipientAccount->increment('balance', $amount);

            $reference = Str::upper(Str::random(16));
            $description = trim($validated['description'] ?? '');

            BankTransaction::create([
                'bank_account_id' => $senderAccount->id,
                'related_account_id' => $recipientAccount->id,
                'type' => 'debit',
                'amount' => $amount,
                'reference' => $reference,
                'description' => 'Transfer ke '.$recipientAccount->user->name
                    .($description !== '' ? ' - '.$description : ''),
            ]);

            BankTransaction::create([
                'bank_account_id' => $recipientAccount->id,
                'related_account_id' => $senderAccount->id,
                'type' => 'credit',
                'amount' => $amount,
                'reference' => $reference,
                'description' => 'Transfer dari '.$senderAccount->user->name
                    .($description !== '' ? ' - '.$description : ''),
            ]);
        }, 3);

        return redirect()->route('dashboard')->with('status', 'Transfer simulasi berhasil.');
    }
}
