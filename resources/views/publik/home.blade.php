@extends('layouts.app')

@section('title', 'Cari Gedung Acara di Bandung')
@section('halaman', 'home')

@section('content')
    {{-- Hero + pencarian (S5-3). Form tetap jalan tanpa JavaScript: GET /gedung?q=... --}}
    <section class="hero-gi" aria-labelledby="judul-hero">
        <div class="container py-5">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-lg-7">
                    <p class="eyebrow-gi mb-3"><span class="titik-gi" aria-hidden="true"></span>Ruang untuk setiap cerita</p>
                    <h1 class="judul-hero-gi mb-3" id="judul-hero">Temukan gedung acara di <span class="text-primary">Bandung</span>.</h1>
                    <p class="text-body-secondary mb-4 lead-gi">
                        Dari pertemuan kecil hingga perayaan besar. Cari, bandingkan, dan perkirakan biaya sewa gedung
                        sebelum menghubungi pengelolanya langsung.
                    </p>

                    <form class="cari-hero-gi" action="{{ url('/gedung') }}" method="GET" role="search">
                        <label for="cari-hero" class="visually-hidden">Cari nama atau alamat gedung</label>
                        <svg class="ikon-gi ikon-cari-gi" viewBox="0 0 16 16" aria-hidden="true"><path d="M11.7 10.3a6.5 6.5 0 1 0-1.4 1.4l3.6 3.6 1.4-1.4-3.6-3.6ZM6.5 11a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9Z"/></svg>
                        <input type="search" class="form-control" id="cari-hero" name="q" maxlength="100"
                               placeholder="Cari nama gedung atau alamat">
                        <button type="submit" class="btn btn-primary text-nowrap">Cari gedung <span aria-hidden="true">&rarr;</span></button>
                    </form>

                    <ul class="list-unstyled d-flex flex-wrap gap-3 small text-body-secondary mt-3 mb-0">
                        @foreach (['Estimasi biaya sebelum menghubungi', 'Bandingkan hingga 3 gedung', 'Langsung ke kontak resmi pengelola'] as $poin)
                            <li class="d-flex align-items-center gap-1">
                                <svg class="ikon-gi text-primary" viewBox="0 0 16 16" aria-hidden="true"><path d="M6 11.2 2.8 8l-1.4 1.4L6 14 15 5l-1.4-1.4L6 11.2Z"/></svg>
                                {{ $poin }}
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="col-lg-5 d-none d-lg-block">
                    {{-- Diisi home.js dengan foto gedung terbaru yang punya foto; tanpa foto tetap tampil sebagai panel hijau --}}
                    <figure class="visual-hero-gi mb-0" id="visual-hero">
                        <img src="" alt="" class="d-none" id="visual-hero-foto">
                        <figcaption class="visual-hero-teks">
                            <span class="small text-uppercase ls-lebar opacity-75">Setiap momen punya tempatnya</span>
                            <a class="d-block fs-5 fw-semibold text-white text-decoration-none mt-1" href="{{ url('/gedung') }}" id="visual-hero-nama">Mulai cerita Anda di sini.</a>
                        </figcaption>
                    </figure>
                </div>
            </div>
        </div>
    </section>

    {{-- Strip keunggulan --}}
    <section class="strip-gi border-bottom" aria-label="Keunggulan Gedung Inn">
        <div class="container">
            <ul class="list-unstyled row row-cols-1 row-cols-md-3 g-2 py-3 mb-0 small text-center">
                <li><strong id="strip-jumlah">Pilihan gedung</strong> <span class="text-body-secondary">di satu tempat</span></li>
                <li><strong>Lebih mudah</strong> <span class="text-body-secondary">dibandingkan berdampingan</span></li>
                <li><strong>Estimasi biaya</strong> <span class="text-body-secondary">langsung di halaman gedung</span></li>
            </ul>
        </div>
    </section>

    <div id="beranda" data-api="{{ url('/api/v1/gedung') }}" data-master="{{ url('/api/v1/master') }}" data-katalog="{{ url('/gedung') }}">
        {{-- Kategori populer --}}
        <section class="container pt-5" aria-labelledby="judul-kategori">
            <h2 class="h4 fw-bold mb-1" id="judul-kategori">Kategori populer</h2>
            <p class="text-body-secondary mb-3">Mulai dari jenis tempat yang Anda cari.</p>
            <div class="d-flex flex-wrap gap-2" id="daftar-kategori" aria-live="polite">
                @for ($i = 0; $i < 4; $i++)
                    <span class="placeholder-glow" aria-hidden="true"><span class="placeholder rounded-pill" style="width: 9rem; height: 2.5rem;"></span></span>
                @endfor
            </div>
        </section>

        {{-- Gedung terbaru --}}
        <section class="container pt-5" aria-labelledby="judul-terbaru">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                    <p class="eyebrow-gi mb-1">Pilihan ruang di Kota Kembang</p>
                    <h2 class="h4 fw-bold mb-0" id="judul-terbaru">Gedung terbaru</h2>
                </div>
                <a href="{{ url('/gedung') }}" class="btn btn-outline-primary btn-sm">Lihat semua gedung <span aria-hidden="true">&rarr;</span></a>
            </div>

            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4" id="daftar-terbaru" aria-live="polite" aria-busy="true"></div>

            <div class="card p-4 text-center d-none" id="terbaru-kosong" role="status">
                <p class="fw-semibold mb-1">Belum ada gedung yang ditampilkan</p>
                <p class="small text-body-secondary mb-0">Data gedung sedang dikurasi. Silakan kembali lagi nanti.</p>
            </div>
            <div class="card p-4 text-center d-none" id="terbaru-gagal" role="alert">
                <p class="fw-semibold mb-2">Gedung gagal dimuat</p>
                <button type="button" class="btn btn-sm btn-outline-primary mx-auto" id="terbaru-ulang">Coba lagi</button>
            </div>
        </section>
    </div>

    <x-card-gedung />
@endsection

@push('scripts')
    <script src="{{ asset('js/kartu.js') }}" defer></script>
    <script src="{{ asset('js/home.js') }}" defer></script>
@endpush
