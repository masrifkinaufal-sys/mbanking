@extends('layouts.app')

@section('title', 'Pembayaran')

@section('content')
    <section class="transfer-wrap">
        <div class="page-heading">
            <span class="eyebrow">PEMBAYARAN SIMULASI</span>
            <h1>Bayar tagihan</h1>
            <p class="muted">Pilih layanan dan masukkan data tagihan. Tidak ada pembayaran ke penyedia layanan sungguhan.</p>
        </div>

        <div class="panel transfer-panel">
            <div class="transfer-balance">
                <span>Saldo tersedia</span>
                <strong>Rp{{ number_format($account->balance, 0, ',', '.') }}</strong>
                <small>Rekening {{ $account->account_number }}</small>
            </div>
            <form method="POST" action="{{ route('payments.store') }}" class="form-stack">
                @csrf
                <label for="service">Jenis pembayaran</label>
                <select id="service" name="service" required>
                    <option value="">Pilih layanan</option>
                    @foreach ($services as $value => $label)
                        <option value="{{ $value }}" @selected(old('service') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('service')<p class="field-error">{{ $message }}</p>@enderror
                <label for="customer_number">Nomor pelanggan / peserta</label>
                <input id="customer_number" name="customer_number" type="text" maxlength="40" value="{{ old('customer_number') }}" placeholder="Nomor pelanggan atau peserta" required>
                @error('customer_number')<p class="field-error">{{ $message }}</p>@enderror
                <label for="customer_name">Nama pelanggan <span class="optional">(opsional)</span></label>
                <input id="customer_name" name="customer_name" type="text" maxlength="100" value="{{ old('customer_name') }}" placeholder="Nama sesuai tagihan">
                @error('customer_name')<p class="field-error">{{ $message }}</p>@enderror
                <label for="amount">Nominal (rupiah)</label>
                <div class="input-prefix"><span>Rp</span><input id="amount" name="amount" type="number" min="1000" max="999999999" step="1" value="{{ old('amount') }}" placeholder="Contoh: 150000" required></div>
                @error('amount')<p class="field-error">{{ $message }}</p>@enderror
                <button class="button button-primary button-wide" type="submit">Bayar simulasi</button>
            </form>
        </div>
        <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke ringkasan</a>
    </section>
@endsection
