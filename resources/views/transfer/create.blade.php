@extends('layouts.app')

@section('title', 'Transfer')

@section('content')
    <section class="transfer-wrap">
        <div class="page-heading">
            <span class="eyebrow">TRANSFER INTERNAL</span>
            <h1>Kirim dana simulasi</h1>
            <p class="muted">Transfer hanya antar rekening demo NusaBank dan tidak melibatkan uang sungguhan.</p>
        </div>

        <div class="panel transfer-panel">
            <div class="transfer-balance">
                <span>Saldo tersedia</span>
                <strong>Rp{{ number_format($account->balance, 0, ',', '.') }}</strong>
                <small>Rekening {{ $account->account_number }}</small>
            </div>
            <form method="POST" action="{{ route('transfer.store') }}" class="form-stack">
                @csrf
                <label for="destination_account">Nomor rekening tujuan</label>
                <input id="destination_account" name="destination_account" type="text" inputmode="numeric" pattern="[0-9]{12}" maxlength="12" value="{{ old('destination_account') }}" placeholder="12 digit nomor rekening" required>
                @error('destination_account')<p class="field-error">{{ $message }}</p>@enderror
                <label for="amount">Nominal (rupiah)</label>
                <div class="input-prefix"><span>Rp</span><input id="amount" name="amount" type="number" min="1000" max="999999999" step="1" value="{{ old('amount') }}" placeholder="Contoh: 50000" required></div>
                @error('amount')<p class="field-error">{{ $message }}</p>@enderror
                <label for="description">Catatan <span class="optional">(opsional)</span></label>
                <input id="description" name="description" type="text" maxlength="120" value="{{ old('description') }}" placeholder="Contoh: pembayaran makan siang">
                @error('description')<p class="field-error">{{ $message }}</p>@enderror
                <button class="button button-primary button-wide" type="submit">Konfirmasi transfer</button>
            </form>
        </div>
        <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke ringkasan</a>
    </section>
@endsection
