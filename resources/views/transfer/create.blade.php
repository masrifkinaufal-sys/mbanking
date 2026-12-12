@extends('layouts.app')

@section('title', 'Transfer')

@section('content')
    <section class="transfer-wrap">
        <div class="page-heading">
            <span class="eyebrow">TRANSFER ANTARBANK</span>
            <h1>Kirim dana simulasi</h1>
            <p class="muted">Pilih bank tujuan. Transfer ini hanya simulasi dan tidak mengirim uang sungguhan.</p>
        </div>

        <div class="panel transfer-panel">
            <div class="transfer-balance">
                <span>Saldo tersedia</span>
                <strong>Rp{{ number_format($account->balance, 0, ',', '.') }}</strong>
                <small>Rekening {{ $account->account_number }}</small>
            </div>
            <form method="POST" action="{{ route('transfer.store') }}" class="form-stack">
                @csrf
                <label for="destination_bank">Bank tujuan</label>
                <select id="destination_bank" name="destination_bank" required>
                    @foreach ($banks as $value => $label)
                        <option value="{{ $value }}" @selected(old('destination_bank', 'nusabank') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('destination_bank')<p class="field-error">{{ $message }}</p>@enderror
                <label for="destination_account">Nomor rekening tujuan</label>
                <input id="destination_account" name="destination_account" type="text" inputmode="numeric" maxlength="20" value="{{ old('destination_account') }}" placeholder="Masukkan nomor rekening" aria-describedby="destination-account-help" required>
                <p id="destination-account-help" class="field-hint">Untuk rekening NusaBank, masukkan tepat 12 angka.</p>
                @error('destination_account')<p class="field-error">{{ $message }}</p>@enderror
                <div id="destination-name-field" @if (old('destination_bank', 'nusabank') === 'nusabank') hidden @endif>
                    <label for="destination_name">Nama pemilik rekening</label>
                    <input id="destination_name" name="destination_name" type="text" maxlength="100" value="{{ old('destination_name') }}" placeholder="Nama penerima" @required(old('destination_bank', 'nusabank') !== 'nusabank')>
                    @error('destination_name')<p class="field-error">{{ $message }}</p>@enderror
                </div>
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
    <script>
        const bankSelect = document.getElementById('destination_bank');
        const destinationNameField = document.getElementById('destination-name-field');
        const destinationNameInput = document.getElementById('destination_name');
        const destinationAccountHelp = document.getElementById('destination-account-help');

        function updateDestinationFields() {
            const isNusaBank = bankSelect.value === 'nusabank';
            destinationNameField.hidden = isNusaBank;
            destinationNameInput.required = !isNusaBank;
            destinationAccountHelp.textContent = isNusaBank
                ? 'Untuk rekening NusaBank, masukkan tepat 12 angka.'
                : 'Untuk bank lain, masukkan 8 sampai 20 angka.';
        }

        bankSelect.addEventListener('change', updateDestinationFields);
        updateDestinationFields();
    </script>
@endsection
