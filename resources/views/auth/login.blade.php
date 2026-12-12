@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <section class="auth-wrap">
        <div class="auth-intro">
            <span class="eyebrow">SELAMAT DATANG KEMBALI</span>
            <h1>Semua kebutuhan finansial, dalam satu tempat.</h1>
            <p>Masuk untuk melihat ringkasan rekening dan mencoba transfer internal.</p>
        </div>
        <div class="panel auth-panel">
            <h2>Masuk ke akun</h2>
            <p class="muted">Gunakan email dan kata sandi yang terdaftar.</p>
            <form method="POST" action="{{ route('login.store') }}" class="form-stack">
                @csrf
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
                <label for="password">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
                <button class="button button-primary button-wide" type="submit">Masuk</button>
            </form>
            <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a></p>
            @unless (app()->isProduction())
                <div class="demo-hint">Akun demo: <strong>demo@mbanking.test</strong> · kata sandi <strong>password</strong>. Jalankan seeder lebih dahulu.</div>
            @endunless
        </div>
    </section>
@endsection
