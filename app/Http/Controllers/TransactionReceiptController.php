<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionReceiptController extends Controller
{
    public function show(Request $request, int $transaction): View
    {
        $account = $request->user()->bankAccount()->firstOrFail();
        $transaction = $account->transactions()
            ->whereKey($transaction)
            ->firstOrFail();

        return view('transactions.receipt', compact('account', 'transaction'));
    }
}
