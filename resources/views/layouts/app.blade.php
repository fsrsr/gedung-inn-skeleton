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
<body class="d-flex flex-column min-vh-100">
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
                            <a @class(['nav-link', 'active' => $aktif]) href="{{ $href }}" @if ($aktif) aria-current="page" @endif>{{ $label }}</a>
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

    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
