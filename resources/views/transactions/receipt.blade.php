@extends('layouts.app')

@section('title', 'Bukti transaksi')

@section('content')
    @php($metadata = $transaction->metadata ?? [])
    <section class="receipt-wrap">
        <div class="page-heading">
            <span class="eyebrow">BUKTI TRANSAKSI</span>
            <h1>Transaksi berhasil</h1>
            <p class="muted">Struk simulasi ini dapat dicetak atau disimpan sebagai PDF dari browser.</p>
        </div>

        <article class="panel receipt-panel">
            <div class="receipt-status">
                <span class="receipt-check" aria-hidden="true">✓</span>
                <strong>BERHASIL · SIMULASI</strong>
                <span>{{ $transaction->created_at->format('d M Y, H:i:s') }}</span>
            </div>
            <div class="receipt-total">
                <span>{{ $transaction->type === 'credit' ? 'Dana diterima' : 'Total transaksi' }}</span>
                <strong>{{ $transaction->type === 'credit' ? '+' : '−' }}Rp{{ number_format($transaction->amount, 0, ',', '.') }}</strong>
            </div>
            <dl class="receipt-details">
                <div><dt>Jenis transaksi</dt><dd>{{ $metadata['service_name'] ?? (($metadata['transaction_type'] ?? null) === 'transfer' ? 'Transfer' : 'Transaksi') }}</dd></div>
                @if (isset($metadata['channel']))
                    <div><dt>Metode</dt><dd>{{ $metadata['channel'] }}</dd></div>
                @endif
                @if (isset($metadata['destination_bank']))
                    <div><dt>Bank tujuan</dt><dd>{{ $metadata['destination_bank'] }}</dd></div>
                    <div><dt>Rekening tujuan</dt><dd>{{ $metadata['destination_account'] }}</dd></div>
                    <div><dt>Nama penerima</dt><dd>{{ $metadata['destination_name'] }}</dd></div>
                @elseif (isset($metadata['source_bank']))
                    <div><dt>Bank pengirim</dt><dd>{{ $metadata['source_bank'] }}</dd></div>
                    <div><dt>Rekening pengirim</dt><dd>{{ $metadata['source_account'] }}</dd></div>
                    <div><dt>Nama pengirim</dt><dd>{{ $metadata['source_name'] }}</dd></div>
                @endif
                @if (isset($metadata['customer_number']))
                    <div><dt>Nomor pelanggan / peserta</dt><dd>{{ $metadata['customer_number'] }}</dd></div>
                    @if (! empty($metadata['customer_name']))
                        <div><dt>Nama pelanggan</dt><dd>{{ $metadata['customer_name'] }}</dd></div>
                    @endif
                @endif
                @if (($metadata['transaction_type'] ?? null) === 'purchase')
                    <div><dt>Kategori</dt><dd>{{ $metadata['category_name'] }}</dd></div>
                    <div><dt>Penyedia</dt><dd>{{ $metadata['provider_name'] }}</dd></div>
                    <div><dt>Produk</dt><dd>{{ $metadata['product_name'] }}</dd></div>
                    <div><dt>Nomor tujuan</dt><dd>{{ $metadata['destination_number'] }}</dd></div>
                    @if (! empty($metadata['recipient_name']))
                        <div><dt>Nama penerima</dt><dd>{{ $metadata['recipient_name'] }}</dd></div>
                    @endif
                @endif
                <div><dt>Rekening sumber</dt><dd>{{ $account->account_number }}</dd></div>
                <div><dt>Catatan transaksi</dt><dd>{{ $transaction->description }}</dd></div>
                <div><dt>Nomor referensi</dt><dd>{{ $transaction->reference }}</dd></div>
            </dl>
            <div class="receipt-actions">
                <button class="button button-primary" type="button" onclick="window.print()">Cetak / Simpan struk</button>
                <a class="button button-quiet" href="{{ route('dashboard') }}">Kembali ke ringkasan</a>
            </div>
        </article>
    </section>
@endsection
