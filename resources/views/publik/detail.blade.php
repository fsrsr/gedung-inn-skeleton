@extends('layouts.app')

@section('title', $gedung->nama)
@section('meta_description', \Illuminate\Support\Str::limit($gedung->deskripsi ?: $gedung->nama . ' di Kota Bandung. Lihat kapasitas, harga, fasilitas, dan kontak resmi pengelola.', 155))

@section('content')
    <section class="container py-4" id="detail-gedung"
             data-api="{{ url('/api/v1/gedung/' . $gedung->slug) }}" aria-busy="true">

        <nav aria-label="Jejak halaman" class="mb-3">
            <ol class="breadcrumb small mb-0">
                <li class="breadcrumb-item"><a href="{{ url('/gedung') }}">Katalog</a></li>
                <li class="breadcrumb-item active text-truncate" aria-current="page">{{ $gedung->nama }}</li>
            </ol>
        </nav>

        {{-- Judul dari server supaya langsung tampil; sisanya diisi detail.js --}}
        <header class="mb-3 d-flex flex-wrap align-items-end gap-2">
            <div class="me-auto min-w-0">
                <span class="badge badge-gi-kategori-detail mb-2 d-none" data-isi="kategori"></span>
                <h1 class="h3 fw-bold mb-1">{{ $gedung->nama }}</h1>
                <p class="text-body-secondary mb-0 d-flex align-items-start gap-1">
                    <svg class="ikon-gi mt-1" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 1a5 5 0 0 0-5 5c0 3.5 5 9 5 9s5-5.5 5-9a5 5 0 0 0-5-5Zm0 7a2 2 0 1 1 0-4 2 2 0 0 1 0 4Z"/></svg>
                    <span data-isi="lokasi"><span class="placeholder col-6"></span></span>
                </p>
            </div>
            {{-- FR-07: tambah ke daftar bandingkan dari halaman detail (diatur compare.js) --}}
            <button type="button" class="btn btn-bandingkan-muda js-bandingkan d-none" id="btn-bandingkan-detail"
                    aria-pressed="false">+ Bandingkan</button>
        </header>

        <div id="status-gagal" class="card text-center p-4 p-md-5 d-none" role="alert">
            <h2 class="h5 mb-2">Detail gedung gagal dimuat</h2>
            <p class="text-body-secondary mb-3" id="pesan-gagal">Terjadi kesalahan. Coba lagi.</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <button type="button" class="btn btn-primary" id="btn-coba-lagi">Coba lagi</button>
                <a href="{{ url('/gedung') }}" class="btn btn-outline-primary">Kembali ke katalog</a>
            </div>
        </div>

        <div id="isi-detail">
            {{-- Galeri: 1 besar + 3 kecil --}}
            <div class="galeri-gi mb-4" id="galeri" aria-label="Foto gedung">
                <div class="galeri-gi-item galeri-gi-utama placeholder-glow"><span class="placeholder w-100 h-100"></span></div>
                <div class="galeri-gi-item d-none d-md-block placeholder-glow"><span class="placeholder w-100 h-100"></span></div>
                <div class="galeri-gi-item d-none d-md-block placeholder-glow"><span class="placeholder w-100 h-100"></span></div>
                <div class="galeri-gi-item d-none d-md-block placeholder-glow"><span class="placeholder w-100 h-100"></span></div>
            </div>

            <div class="row g-4">
                {{-- Kolom kanan: harga + kontak (di HP tampil lebih dulu) --}}
                <aside class="col-lg-4 order-lg-last">
                    <div class="kolom-kontak-gi">
                        <div class="card p-3 p-md-4 mb-3" id="kartu-kontak">
                            <p class="small text-body-secondary mb-1" data-isi="label-harga">Harga sewa mulai dari</p>
                            <p class="mb-1">
                                <span class="harga-gi" data-isi="harga"><span class="placeholder col-8"></span></span>
                                <span class="small text-body-secondary" data-isi="satuan"></span>
                            </p>
                            <p class="small text-body-secondary mb-3" data-isi="keterangan-sewa"></p>

                            <div id="kontak-utama" class="d-grid mb-2"></div>
                            <div id="kontak-sekunder" class="d-flex flex-wrap gap-2"></div>
                            <p class="small text-body-secondary mb-0 mt-3 d-none" id="kontak-kosong">
                                Kontak pengelola belum tersedia.
                            </p>

                            <p class="small text-body-secondary border-top pt-3 mt-3 mb-0">
                                Gedung Inn tidak menerima pemesanan. Ketersediaan, harga akhir, dan pembayaran
                                diurus langsung dengan pengelola gedung.
                            </p>
                        </div>

                        {{-- Diisi widget estimasi di Sprint 3 (S3-5). Kosong untuk gedung "by request" (TC-12). --}}
                        <div id="slot-estimasi"></div>
                    </div>
                </aside>

                <div class="col-lg-8">
                    <div class="row row-cols-2 row-cols-md-3 g-2 mb-4" id="ringkasan">
                        <div class="col">
                            <div class="info-gi">
                                <span class="small text-body-secondary">Kapasitas</span>
                                <strong data-isi="kapasitas"><span class="placeholder col-6"></span></strong>
                            </div>
                        </div>
                        <div class="col">
                            <div class="info-gi">
                                <span class="small text-body-secondary">Satuan sewa</span>
                                <strong data-isi="satuan-sewa"><span class="placeholder col-6"></span></strong>
                            </div>
                        </div>
                        <div class="col">
                            <div class="info-gi">
                                <span class="small text-body-secondary">Minimal sewa</span>
                                <strong data-isi="minimal-sewa"><span class="placeholder col-6"></span></strong>
                            </div>
                        </div>
                    </div>

                    <section class="card p-3 p-md-4 mb-3 d-none" id="bagian-deskripsi" aria-labelledby="judul-deskripsi">
                        <h2 class="h5 fw-semibold" id="judul-deskripsi">Tentang gedung</h2>
                        <p class="mb-0 teks-paragraf" data-isi="deskripsi"></p>
                    </section>

                    <section class="card p-3 p-md-4 mb-3 d-none" id="bagian-jenis-acara" aria-labelledby="judul-jenis-acara">
                        <h2 class="h5 fw-semibold" id="judul-jenis-acara">Cocok untuk acara</h2>
                        <ul class="list-unstyled d-flex flex-wrap gap-2 mb-0" data-isi="jenis-acara"></ul>
                    </section>

                    <section class="card p-3 p-md-4 mb-3 d-none" id="bagian-fasilitas" aria-labelledby="judul-fasilitas">
                        <h2 class="h5 fw-semibold" id="judul-fasilitas">Fasilitas</h2>
                        <ul class="list-unstyled row row-cols-1 row-cols-sm-2 g-2 mb-0" data-isi="fasilitas"></ul>
                    </section>

                    <section class="card p-3 p-md-4 mb-3 d-none" id="bagian-layanan" aria-labelledby="judul-layanan">
                        <h2 class="h5 fw-semibold" id="judul-layanan">Layanan tambahan</h2>
                        <p class="small text-body-secondary">Disediakan pengelola dengan biaya terpisah.</p>
                        <ul class="list-group list-group-flush" data-isi="layanan"></ul>
                    </section>

                    <section class="card p-3 p-md-4 mb-3" id="bagian-lokasi" aria-labelledby="judul-lokasi">
                        <h2 class="h5 fw-semibold" id="judul-lokasi">Lokasi</h2>
                        <p class="mb-3" data-isi="alamat"><span class="placeholder col-10"></span></p>
                        <div class="peta-gi mb-2 d-none" id="peta"></div>
                        <a class="small d-none" id="link-peta" href="#" target="_blank" rel="noopener noreferrer">
                            Buka di OpenStreetMap
                        </a>
                    </section>

                    <p class="small text-body-secondary mb-0 d-flex flex-wrap gap-1" id="info-data">
                        <span data-isi="verifikasi"></span>
                        <span data-isi="sumber"></span>
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Modal galeri lengkap --}}
    <div class="modal fade" id="modal-galeri" tabindex="-1" aria-labelledby="judul-modal-galeri" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h6" id="judul-modal-galeri">Foto {{ $gedung->nama }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-0 bg-dark">
                    <div id="carousel-galeri" class="carousel slide">
                        <div class="carousel-inner"></div>
                        <button class="carousel-control-prev" type="button" data-bs-target="#carousel-galeri" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Sebelumnya</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#carousel-galeri" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Berikutnya</span>
                        </button>
                    </div>
                </div>
                <div class="modal-footer justify-content-center small text-body-secondary" id="nomor-foto" aria-live="polite"></div>
            </div>
        </div>
    </div>

    <x-widget-estimasi />
@endsection

@push('scripts')
    <script src="{{ asset('js/detail.js') }}" defer></script>
    <script src="{{ asset('js/estimasi.js') }}" defer></script>
@endpush
