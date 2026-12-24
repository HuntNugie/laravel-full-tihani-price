@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <main class="tp-login-card" role="main">
        <div class="text-center mb-4">
            <img src="{{ asset('images/tihani-price-logo.svg') }}"
                 alt="TIHANI PRICE — Product Costing, Pricing & Tax Estimation"
                 class="tp-login-logo">
        </div>

        <div class="text-center mb-4">
            <h1 class="h4 fw-bold mb-1" style="color: var(--tp-navy);">Selamat Datang</h1>
            <p class="small text-muted mb-0">
                Masuk dengan akun Admin untuk mengelola perhitungan HPP dan harga jual CV. Tihani Mafaza.
            </p>
        </div>

        @if (session('status'))
            <div class="alert tp-alert mb-3" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert tp-alert tp-alert-danger mb-3" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" novalidate>
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    class="form-control @error('email') is-invalid @enderror"
                    placeholder="Masukkan email Admin"
                    autocomplete="email"
                    required
                    autofocus
                >
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Kata Sandi</label>
                <div class="input-group">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        class="form-control @error('password') is-invalid @enderror"
                        placeholder="Masukkan kata sandi"
                        autocomplete="current-password"
                        required
                    >
                    <button
                        type="button"
                        class="btn tp-password-toggle"
                        data-password-toggle="#password"
                        aria-label="Tampilkan kata sandi"
                        aria-pressed="false"
                    >
                        <svg data-eye-show width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/>
                        </svg>
                        <svg data-eye-hide class="d-none" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.5 0-10-7-10-7a21.8 21.8 0 0 1 5.06-5.94M9.9 4.24A10.6 10.6 0 0 1 12 4c6.5 0 10 7 10 7a21.8 21.8 0 0 1-3.16 4.19M1 1l22 22" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </div>
                @error('password')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn tp-btn-mustard w-100 py-2">
                Masuk
            </button>
        </form>

        <footer class="text-center mt-4 pt-3 border-top">
            <p class="small text-muted mb-0">
                &copy; {{ date('Y') }} TIHANI PRICE · CV. Tihani Mafaza Bandung
            </p>
        </footer>
    </main>
@endsection
