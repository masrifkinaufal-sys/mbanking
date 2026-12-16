@extends('layouts.app')

@section('title', 'Beli produk')

@section('content')
    <section class="transfer-wrap">
        <div class="page-heading">
            <span class="eyebrow">PEMBELIAN SIMULASI</span>
            <h1>Beli pulsa & produk digital</h1>
            <p class="muted">Pilih produk dan nomor tujuan. Pembelian ini hanya simulasi, bukan transaksi sungguhan.</p>
        </div>

        <div class="panel transfer-panel">
            <div class="transfer-balance">
                <span>Saldo tersedia</span>
                <strong>Rp{{ number_format($account->balance, 0, ',', '.') }}</strong>
                <small>Rekening {{ $account->account_number }}</small>
            </div>
            <form method="POST" action="{{ route('purchase.store') }}" class="form-stack">
                @csrf
                <label for="category">Kategori</label>
                <select id="category" name="category" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($catalog as $value => $category)
                        <option value="{{ $value }}" @selected(old('category') === $value)>{{ $category['label'] }}</option>
                    @endforeach
                </select>
                @error('category')<p class="field-error">{{ $message }}</p>@enderror

                <label for="provider">Penyedia</label>
                <select id="provider" name="provider" required>
                    <option value="">Pilih penyedia</option>
                </select>
                @error('provider')<p class="field-error">{{ $message }}</p>@enderror

                <label for="product_code">Produk</label>
                <select id="product_code" name="product_code" required>
                    <option value="">Pilih produk</option>
                </select>
                @error('product_code')<p class="field-error">{{ $message }}</p>@enderror

                <label for="destination_number">Nomor tujuan</label>
                <input id="destination_number" name="destination_number" type="text" inputmode="numeric" maxlength="20" value="{{ old('destination_number') }}" placeholder="Nomor HP atau ID tujuan" required>
                <p class="field-hint">Gunakan nomor yang terdiri dari 8 sampai 20 angka.</p>
                @error('destination_number')<p class="field-error">{{ $message }}</p>@enderror

                <label for="recipient_name">Nama penerima <span class="optional">(opsional)</span></label>
                <input id="recipient_name" name="recipient_name" type="text" maxlength="100" value="{{ old('recipient_name') }}" placeholder="Nama pemilik nomor">
                @error('recipient_name')<p class="field-error">{{ $message }}</p>@enderror

                <button class="button button-primary button-wide" type="submit">Konfirmasi pembelian</button>
            </form>
        </div>
        <a class="back-link" href="{{ route('dashboard') }}">← Kembali ke ringkasan</a>
    </section>

    <script>
        const catalog = @json($catalog);
        const categorySelect = document.getElementById('category');
        const providerSelect = document.getElementById('provider');
        const productSelect = document.getElementById('product_code');
        const oldProvider = @json(old('provider'));
        const oldProduct = @json(old('product_code'));

        function updateProviders() {
            const category = catalog[categorySelect.value];
            providerSelect.innerHTML = '<option value="">Pilih penyedia</option>';
            productSelect.innerHTML = '<option value="">Pilih produk</option>';
            if (!category) return;
            Object.entries(category.providers).forEach(([value, provider]) => {
                const option = new Option(provider.label, value, false, value === oldProvider);
                providerSelect.add(option);
            });
            updateProducts();
        }

        function updateProducts() {
            const category = catalog[categorySelect.value];
            const provider = category?.providers[providerSelect.value];
            productSelect.innerHTML = '<option value="">Pilih produk</option>';
            if (!provider) return;
            Object.entries(provider.products).forEach(([value, product]) => {
                const label = `${product.label} — Rp${product.amount.toLocaleString('id-ID')}`;
                const option = new Option(label, value, false, value === oldProduct);
                productSelect.add(option);
            });
        }

        categorySelect.addEventListener('change', () => {
            updateProviders();
        });
        providerSelect.addEventListener('change', updateProducts);
        updateProviders();
    </script>
@endsection
