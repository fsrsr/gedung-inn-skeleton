<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk Admin | {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body class="halaman-login-gi">
    <main class="container py-5 min-vh-100 d-flex align-items-center">
        <div class="row g-5 align-items-center justify-content-center w-100 mx-0">
            <div class="col-lg-5 d-none d-lg-block">
                <a href="{{ url('/') }}" class="logo-gi mb-4">
                    <span class="logo-gi-ikon" aria-hidden="true">
                        <svg viewBox="0 0 16 16"><path d="M2 15V3l6-2 6 2v12h-4v-4H6v4H2Zm3-9h2V4H5v2Zm4 0h2V4H9v2ZM5 9h2V7H5v2Zm4 0h2V7H9v2Z"/></svg>
                    </span>
                    <span>gedung<span class="fw-normal">inn</span>.</span>
                </a>
                <h1 class="display-6 fw-bold text-primary mb-3">Ruang untuk cerita.<br>Kemudahan untuk Anda.</h1>
                <p class="text-body-secondary mb-4">Kelola informasi gedung dan kontak pengelola dalam satu tempat.</p>
                <a href="{{ url('/gedung') }}" class="btn btn-outline-dark">Kembali ke katalog <span aria-hidden="true">&rarr;</span></a>
            </div>

            <div class="col-sm-10 col-md-7 col-lg-5">
                <div class="card p-4 p-md-5">
                    <div class="ikon-kotak-gi mb-3" aria-hidden="true">
                        <svg class="ikon-gi" viewBox="0 0 16 16"><path d="M8 0 2 2.5v4.6C2 11 4.6 14.6 8 16c3.4-1.4 6-5 6-8.9V2.5L8 0Zm-1 11L4 8l1.1-1.1L7 8.8l3.9-3.9L12 6l-5 5Z"/></svg>
                    </div>
                    <h2 class="h4 fw-bold mb-1">Selamat datang kembali</h2>
                    <p class="small text-body-secondary mb-4">Masuk ke area admin {{ config('app.name') }}.</p>

                    @if (session('sukses'))
                        <div class="alert alert-success small" role="status">{{ session('sukses') }}</div>
                    @endif

                    @isset($pesanBlokir)
                        <div class="alert alert-danger small" role="alert">{{ $pesanBlokir }}</div>
                    @endisset

                    <form method="POST" action="{{ route('login.proses') }}" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}"
                                   @class(['form-control', 'is-invalid' => $errors->has('email')])
                                   autocomplete="username" required autofocus
                                   @error('email') aria-describedby="email-error" @enderror>
                            @error('email')
                                <div class="invalid-feedback" id="email-error">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label small fw-semibold">Kata sandi</label>
                            <input type="password" id="password" name="password"
                                   @class(['form-control', 'is-invalid' => $errors->has('password')])
                                   autocomplete="current-password" required placeholder="Masukkan kata sandi"
                                   @error('password') aria-describedby="password-error" @enderror>
                            @error('password')
                                <div class="invalid-feedback" id="password-error">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-2">Masuk <span aria-hidden="true">&rarr;</span></button>
                    </form>

                    <a href="{{ url('/gedung') }}" class="small d-lg-none d-block text-center mt-3">Kembali ke katalog</a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
