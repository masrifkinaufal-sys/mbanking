@extends('layouts.app')

@section('title', 'Buat akun')

@section('content')
    <section class="auth-wrap auth-wrap-single">
        <div class="panel auth-panel">
            <span class="eyebrow">MULAI DARI SINI</span>
            <h1>Buat akun NusaBank</h1>
            <p class="muted">Rekening demo dibuat otomatis setelah pendaftaran.</p>
            <form method="POST" action="{{ route('register.store') }}" class="form-stack">
                @csrf
                <label for="name">Nama lengkap</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="100" required autofocus>
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required>
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
                <label for="password_confirmation">Ulangi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                <button class="button button-primary button-wide" type="submit">Buat akun</button>
            </form>
            <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
        </div>
    </section>
@endsection
