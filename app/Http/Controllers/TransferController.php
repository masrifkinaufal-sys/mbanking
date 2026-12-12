<?php

namespace App\Http\Controllers;

use App\Models\BankAccount;
use App\Models\BankTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TransferController extends Controller
{
    private const BANKS = [
        'nusabank' => 'NusaBank',
        'bca' => 'Bank Central Asia (BCA)',
        'bri' => 'Bank Rakyat Indonesia (BRI)',
        'mandiri' => 'Bank Mandiri',
        'bni' => 'Bank Negara Indonesia (BNI)',
        'btn' => 'Bank Tabungan Negara (BTN)',
        'bsi' => 'Bank Syariah Indonesia (BSI)',
        'cimb' => 'CIMB Niaga',
    ];

    public function create(Request $request): View
    {
        $account = $request->user()->bankAccount()->firstOrFail();
        $banks = self::BANKS;

        return view('transfer.create', compact('account', 'banks'));
    }

    public function store(Request $request): RedirectResponse
    {
        $destinationBank = $request->input('destination_bank');
        $accountRules = $destinationBank === 'nusabank'
            ? ['required', 'string', 'regex:/^[0-9]+$/', 'digits:12']
            : ['required', 'string', 'regex:/^[0-9]+$/', 'digits_between:8,20'];

        $validated = $request->validate([
            'destination_bank' => ['required', Rule::in(array_keys(self::BANKS))],
            'destination_account' => $accountRules,
            'destination_name' => [
                Rule::requiredIf($destinationBank !== 'nusabank'),
                'nullable',
                'string',
                'max:100',
            ],
            'amount' => ['required', 'integer', 'min:1000', 'max:999999999'],
            'description' => ['nullable', 'string', 'max:120'],
        ], [
            'destination_bank.required' => 'Pilih bank tujuan.',
            'destination_bank.in' => 'Bank tujuan tidak tersedia.',
            'destination_account.required' => 'Nomor rekening tujuan wajib diisi.',
            'destination_account.digits' => 'Untuk rekening NusaBank, nomor rekening harus tepat 12 angka.',
            'destination_account.digits_between' => 'Nomor rekening bank tujuan harus terdiri dari 8 sampai 20 angka.',
            'destination_account.regex' => 'Nomor rekening hanya boleh berisi angka.',
            'destination_name.required' => 'Nama pemilik rekening tujuan wajib diisi.',
            'destination_name.max' => 'Nama pemilik rekening maksimal 100 karakter.',
            'amount.required' => 'Nominal transfer wajib diisi.',
            'amount.integer' => 'Nominal harus berupa angka bulat dalam rupiah.',
            'amount.min' => 'Minimal transfer adalah Rp1.000.',
            'amount.max' => 'Maksimal transfer adalah Rp999.999.999.',
            'description.max' => 'Catatan maksimal 120 karakter.',
        ]);

        $transaction = DB::transaction(function () use ($request, $validated): BankTransaction {
            $senderAccount = $request->user()->bankAccount()->firstOrFail();
            $recipientAccount = null;
            $destinationName = $validated['destination_name'] ?? null;

            if ($validated['destination_bank'] === 'nusabank') {
                $recipientAccount = BankAccount::query()
                    ->where('account_number', $validated['destination_account'])
                    ->first();

                if (! $recipientAccount) {
                    throw ValidationException::withMessages([
                        'destination_account' => 'Rekening NusaBank tujuan tidak ditemukan.',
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
                $destinationName = $recipientAccount->user->name;
            } else {
                $senderAccount = BankAccount::query()
                    ->lockForUpdate()
                    ->findOrFail($senderAccount->id);
            }

            $amount = (int) $validated['amount'];

            if ($senderAccount->balance < $amount) {
                throw ValidationException::withMessages([
                    'amount' => 'Saldo tidak mencukupi untuk transfer ini.',
                ]);
            }

            $senderAccount->decrement('balance', $amount);

            $reference = Str::upper(Str::random(16));
            $description = trim($validated['description'] ?? '');
            $bankName = self::BANKS[$validated['destination_bank']];

            $transaction = BankTransaction::create([
                'bank_account_id' => $senderAccount->id,
                'related_account_id' => $recipientAccount?->id,
                'type' => 'debit',
                'amount' => $amount,
                'reference' => $reference,
                'description' => 'Transfer ke '.$destinationName.' ('.$bankName.')'
                    .($description !== '' ? ' - '.$description : ''),
                'metadata' => [
                    'transaction_type' => 'transfer',
                    'destination_bank' => $bankName,
                    'destination_account' => $validated['destination_account'],
                    'destination_name' => $destinationName,
                ],
            ]);

            if ($recipientAccount) {
                $recipientAccount->increment('balance', $amount);

                BankTransaction::create([
                    'bank_account_id' => $recipientAccount->id,
                    'related_account_id' => $senderAccount->id,
                    'type' => 'credit',
                    'amount' => $amount,
                    'reference' => $reference,
                    'description' => 'Transfer dari '.$senderAccount->user->name
                        .($description !== '' ? ' - '.$description : ''),
                    'metadata' => [
                        'transaction_type' => 'transfer',
                        'source_bank' => 'NusaBank',
                        'source_account' => $senderAccount->account_number,
                        'source_name' => $senderAccount->user->name,
                    ],
                ]);
            }

            return $transaction;
        }, 3);

        return redirect()
            ->route('transactions.receipt', $transaction)
            ->with('status', 'Transfer simulasi berhasil.');
    }
}
