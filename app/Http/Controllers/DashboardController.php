<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $account = $request->user()
            ->bankAccount()
            ->with(['transactions' => function ($query) {
                $query->with('relatedAccount.user')->latest()->limit(8);
            }])
            ->firstOrFail();

        return view('dashboard', compact('account'));
    }
}
