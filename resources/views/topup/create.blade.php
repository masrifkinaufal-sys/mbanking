@extends('layouts.app')

@section('title', 'Top up saldo')

@section('content')
    <section class="transfer-wrap">
        <div class="page-heading">
            <span class="eyebrow">ISI SALDO SIMULASI</span>
            <h1>Top up saldo</h1>
            <p class="muted">Saldo akan langsung bertambah untuk keperluan demo. Tidak ada pembayaran uang sungguhan.</p>
        </div>

        <div class="panel transfer-panel">
            <div class="transfer-balance">
                <span>Saldo tersedia</span>
                <strong>Rp{{ number_format($account->balance, 0, ',', '.') }}</strong>
                <small>Rekening {{ $account->account_number }}</small>
            </div>
            <form method="POST" action="{{ route('topup.store') }}" class="form-stack">
                @csrf
                <label for="amount">Nominal top up (rupiah)</label>
                <div class="input-prefix"><span>Rp</span><input id="amount" name="amount" type="number" min="1000" max="999999999" step="1" value="{{ old('amount') }}" placeholder="Contoh: 100000" required></div>
                @error('amount')<p class="field-error">{{ $message }}</p>@enderror
                <p class="field-hint">Minimal Rp1.000. Saldo bertambah langsung sebagai transaksi simulasi.</p>
                <button class="button button-primary button-wide" type="submit">Top up sekarang</button>
            </form>
        </div>
        <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke ringkasan</a>
    </section>
@endsection
