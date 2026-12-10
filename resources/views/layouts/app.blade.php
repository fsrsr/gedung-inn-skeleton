<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') | @endif{{ config('app.name') }}</title>
    <meta name="description" content="@yield('meta_description', 'Cari, bandingkan, dan perkirakan biaya sewa gedung serbaguna di Kota Bandung.')">

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100" data-halaman="@yield('halaman')">
    <nav class="navbar navbar-expand-lg navbar-dark navbar-gi">
        <div class="container">
            <a class="navbar-brand fw-semibold" href="{{ url('/') }}">{{ config('app.name') }}</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navUtama"
                    aria-controls="navUtama" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navUtama">
                <ul class="navbar-nav ms-auto">
                    @foreach ([
                        ['Beranda', url('/'), request()->routeIs('home')],
                        ['Katalog', url('/gedung'), request()->is('gedung*')],
                        ['Bandingkan', url('/bandingkan'), request()->is('bandingkan*')],
                    ] as [$label, $href, $aktif])
                        <li class="nav-item">
                            <a @class(['nav-link d-flex align-items-center gap-1', 'active' => $aktif]) href="{{ $href }}" @if ($aktif) aria-current="page" @endif>
                                {{ $label }}
                                @if ($label === 'Bandingkan')
                                    {{-- Jumlah diisi compare.js --}}
                                    <span class="badge rounded-pill badge-bandingkan-gi d-none" id="jumlah-bandingkan"></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1">
        @yield('content')
    </main>

    <footer class="footer-gi py-4 mt-5">
        <div class="container small">
            <div class="row gy-2">
                <div class="col-md-6">
                    <strong>{{ config('app.name') }}</strong>: pencarian, perbandingan, dan estimasi biaya sewa gedung serbaguna Kota Bandung.
                </div>
                <div class="col-md-6 text-md-end">
                    Data lokasi &copy;
                    <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap contributors</a>
                </div>
            </div>
            <p class="mb-0 mt-2 opacity-75">
                Harga dan estimasi bersifat perkiraan. Harga akhir dan pemesanan mengikuti pengelola gedung.
            </p>
        </div>
    </footer>

    {{-- Floating bar bandingkan (S3-2). Isi dan tampil/sembunyi diatur compare.js --}}
    <aside class="bar-bandingkan-gi d-none" id="bar-bandingkan" aria-label="Daftar bandingkan">
        <div class="container d-flex align-items-center gap-2 gap-md-3">
            <div class="me-auto me-md-0 min-w-0 lh-sm">
                <p class="fw-semibold mb-0 small d-none d-sm-block">Bandingkan gedung</p>
                <p class="mb-0 small text-body-secondary" id="bar-bandingkan-jumlah" aria-live="polite"></p>
            </div>
            {{-- Slot hanya di layar md ke atas; di HP bar dibuat ringkas --}}
            <ul class="list-unstyled d-none d-md-flex gap-2 mb-0 flex-grow-1 slot-wadah-gi" id="bar-bandingkan-slot"></ul>
            <button type="button" class="btn btn-link btn-sm text-body text-nowrap px-1" id="btn-hapus-semua-bandingkan">Hapus semua</button>
            <a href="{{ url('/bandingkan') }}" class="btn btn-bandingkan text-nowrap" id="btn-bandingkan-sekarang">
                Bandingkan<span class="d-none d-sm-inline"> sekarang</span> <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
        <p class="container small text-body-secondary mb-0 mt-1 d-none" id="bar-bandingkan-saran">Pilih minimal 2 gedung untuk dibandingkan.</p>
    </aside>

    <script src="{{ asset('js/app.js') }}" defer></script>
    <script src="{{ asset('js/compare.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
