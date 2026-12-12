<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@hasSection('title')@yield('title') | @endif Admin {{ config('app.name') }}</title>

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="admin-gi">
    @php
        $menu = [
            ['Dashboard', url('/admin'), request()->is('admin'),
             'M1 1h6v6H1V1Zm2 2v2h2V3H3Zm6-2h6v6H9V1Zm2 2v2h2V3h-2ZM1 9h6v6H1V9Zm2 2v2h2v-2H3Zm6-2h6v6H9V9Zm2 2v2h2v-2h-2Z'],
            ['Kelola gedung', url('/admin/gedung'), request()->is('admin/gedung*'),
             'M2 15V3l6-2 6 2v12h-4v-4H6v4H2Zm3-9h2V4H5v2Zm4 0h2V4H9v2ZM5 9h2V7H5v2Zm4 0h2V7H9v2Z'],
            ['Impor CSV', url('/admin/import'), request()->is('admin/import*'),
             'M7 11V4.4L4.7 6.7 3.3 5.3 8 .6l4.7 4.7-1.4 1.4L9 4.4V11H7Zm-6 4v-5h2v3h10v-3h2v5H1Z'],
            ['Statistik kontak', url('/admin/statistik'), request()->is('admin/statistik*'),
             'M1 15V1h2v12h12v2H1Zm4-3V7h2v5H5Zm4 0V4h2v8H9Zm4 0V8h2v4h-2Z'],
            ['Master data', url('/admin/master'), request()->is('admin/master*'),
             'M1 3h9v2H1V3Zm12 0h2v2h-2V3Zm-2-1h2v4h-2V2ZM1 11h3v2H1v-2Zm6 0h8v2H7v-2Zm-2-1h2v4H5v-4Z'],
        ];
    @endphp

    {{-- Bar atas untuk layar kecil --}}
    <nav class="navbar bg-white border-bottom d-lg-none">
        <div class="container-fluid">
            <a class="logo-gi logo-gi-kecil" href="{{ url('/admin') }}">
                <span class="logo-gi-ikon" aria-hidden="true"><svg viewBox="0 0 16 16"><path d="M2 15V3l6-2 6 2v12h-4v-4H6v4H2Zm3-9h2V4H5v2Zm4 0h2V4H9v2ZM5 9h2V7H5v2Zm4 0h2V7H9v2Z"/></svg></span>
                <span>gedung<span class="fw-normal">inn</span>.</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarAdmin"
                    aria-controls="sidebarAdmin" aria-label="Buka menu admin">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
    </nav>

    <div class="d-flex">
        <aside class="offcanvas-lg offcanvas-start sidebar-admin" tabindex="-1" id="sidebarAdmin" aria-labelledby="sidebarAdminLabel">
            <div class="offcanvas-header d-lg-none">
                <h2 class="offcanvas-title h6" id="sidebarAdminLabel">Menu admin</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#sidebarAdmin" aria-label="Tutup"></button>
            </div>
            <div class="offcanvas-body d-flex flex-column p-3 w-100">
                <a href="{{ url('/admin') }}" class="logo-gi d-none d-lg-flex mb-4">
                    <span class="logo-gi-ikon" aria-hidden="true"><svg viewBox="0 0 16 16"><path d="M2 15V3l6-2 6 2v12h-4v-4H6v4H2Zm3-9h2V4H5v2Zm4 0h2V4H9v2ZM5 9h2V7H5v2Zm4 0h2V7H9v2Z"/></svg></span>
                    <span>gedung<span class="fw-normal">inn</span>.</span>
                </a>

                <p class="small text-uppercase fw-semibold text-body-secondary ls-lebar mb-2" style="font-size: .7rem;">Area pengelola</p>
                <ul class="nav nav-pills flex-column gap-1">
                    @foreach ($menu as [$label, $href, $aktif, $ikon])
                        <li class="nav-item">
                            <a @class(['nav-link d-flex align-items-center gap-2', 'active' => $aktif]) href="{{ $href }}" @if ($aktif) aria-current="page" @endif>
                                <svg class="ikon-gi" viewBox="0 0 16 16" aria-hidden="true"><path d="{{ $ikon }}"/></svg>
                                {{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-auto pt-4 border-top">
                    <a class="nav-link px-2 py-2 small" href="{{ url('/gedung') }}" target="_blank" rel="noopener noreferrer">
                        Lihat katalog publik <span aria-hidden="true">&nearr;</span>
                    </a>
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-link nav-link px-2 py-2 small">Keluar</button>
                        </form>
                    @endauth
                </div>
            </div>
        </aside>

        <div class="flex-grow-1" style="min-width: 0;">
            <header class="bar-admin-gi d-none d-lg-flex">
                <nav aria-label="Jejak halaman">
                    <ol class="breadcrumb small mb-0">
                        <li class="breadcrumb-item">{{ config('app.name') }}</li>
                        @yield('breadcrumb')
                    </ol>
                </nav>
                @auth
                    <span class="avatar-gi" title="{{ auth()->user()->name }}" aria-label="Masuk sebagai {{ auth()->user()->name }}">
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr(auth()->user()->name, 0, 1)) }}
                    </span>
                @endauth
            </header>

            <main class="p-3 p-md-4 p-xl-5 konten-admin-gi">
                @if (session('sukses'))
                    <div class="alert alert-success alert-dismissible fade show small" role="status">
                        {{ session('sukses') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>

    <script src="{{ asset('js/app.js') }}" defer></script>
    <script src="{{ asset('js/admin/admin.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
