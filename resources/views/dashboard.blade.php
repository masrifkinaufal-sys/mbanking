@extends('layouts.app')

@section('title', 'Ringkasan rekening')

@section('content')
    <section class="welcome-row">
        <div>
            <span class="eyebrow">RINGKASAN REKENING</span>
            <h1>Halo, {{ auth()->user()->name }}</h1>
            <p class="muted">Berikut informasi rekening demo Anda.</p>
        </div>
        <div class="quick-actions">
            <a class="button button-primary" href="{{ route('topup.create') }}">Top up saldo</a>
            <a class="button button-quiet" href="{{ route('transfer.create') }}">Transfer dana</a>
            <a class="button button-quiet" href="{{ route('payments.create') }}">Bayar tagihan</a>
            <a class="button button-quiet" href="{{ route('purchase.create') }}">Beli produk</a>
        </div>
    </section>

    <section class="balance-card">
        <div class="balance-card-top">
            <span>Saldo tersedia</span>
            <span class="account-chip">REKENING NUSABANK</span>
        </div>
        <p class="balance-amount">Rp{{ number_format($account->balance, 0, ',', '.') }}</p>
        <div class="balance-card-bottom">
            <span>{{ auth()->user()->name }}</span>
            <span>No. rekening <strong>{{ $account->account_number }}</strong></span>
        </div>
    </section>

    <section class="panel history-panel">
        <div class="section-heading">
            <div><h2>Transaksi terbaru</h2><p class="muted">Maksimal 8 transaksi terakhir.</p></div>
        </div>
        @if ($account->transactions->isEmpty())
            <div class="empty-state">
                <span class="empty-icon">↗</span>
                <h3>Belum ada transaksi</h3>
                <p>Riwayat transaksi dan bukti struk akan muncul di sini setelah transaksi pertama.</p>
            </div>
        @else
            <div class="transaction-list">
                @foreach ($account->transactions as $transaction)
                    <article class="transaction-row">
                        <div class="transaction-icon {{ $transaction->type === 'credit' ? 'icon-credit' : 'icon-debit' }}">
                            {{ $transaction->type === 'credit' ? '↓' : '↑' }}
                        </div>
                        <div class="transaction-info">
                            <strong>{{ $transaction->description }}</strong>
                            <span>{{ $transaction->created_at->format('d M Y, H:i') }} · Ref {{ $transaction->reference }}</span>
                        </div>
                        <strong class="transaction-amount {{ $transaction->type === 'credit' ? 'amount-credit' : '' }}">
                            {{ $transaction->type === 'credit' ? '+' : '−' }}Rp{{ number_format($transaction->amount, 0, ',', '.') }}
                        </strong>
                        <a class="receipt-link" href="{{ route('transactions.receipt', $transaction) }}">Struk</a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
