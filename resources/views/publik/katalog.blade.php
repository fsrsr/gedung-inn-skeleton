@extends('layouts.app')

@section('title', 'Katalog Gedung')
@section('meta_description', 'Cari gedung serbaguna di Kota Bandung berdasarkan kecamatan, kapasitas, harga, jenis acara, dan fasilitas.')

@section('content')
    <section class="container py-4 py-lg-5">
        <p class="text-uppercase small fw-semibold text-body-secondary mb-1 ls-lebar">Gedung serbaguna Kota Bandung</p>
        <h1 class="h3 fw-bold mb-1">Gedung pilihan untuk acara Anda</h1>
        <p class="text-body-secondary mb-4">Bandingkan kapasitas dan harga, lalu hubungi pengelola lewat kanal resminya.</p>

        <div class="row g-4">
            <aside class="col-lg-3">
                <x-filter-sidebar />
            </aside>

            <div class="col-lg-9">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <button class="btn btn-outline-primary d-lg-none" type="button"
                            data-bs-toggle="offcanvas" data-bs-target="#filterKatalog" aria-controls="filterKatalog">
                        Filter <span class="badge text-bg-primary d-none" id="jumlah-filter-aktif"></span>
                    </button>

                    <p class="mb-0 small me-auto" id="ringkasan-hasil" aria-live="polite">&nbsp;</p>

                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <label for="f-sort" class="small text-body-secondary mb-0 text-nowrap">Urutkan:</label>
                        <select class="form-select form-select-sm w-auto" id="f-sort" name="sort" form="form-filter">
                            <option value="terbaru">Terbaru</option>
                            <option value="harga_asc">Harga termurah</option>
                            <option value="harga_desc">Harga termahal</option>
                            <option value="kapasitas_desc">Kapasitas terbesar</option>
                        </select>
                    </div>
                </div>

                <p class="small text-body-secondary d-none" id="catatan-sort">
                    Harga diurutkan per satuan (jam, sesi, hari, lalu paket). Pilih satuan harga di filter untuk perbandingan yang setara.
                </p>

                <div id="daftar-gedung" class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3" aria-busy="true"
                     data-api="{{ url('/api/v1/gedung') }}" data-master="{{ url('/api/v1/master') }}"></div>

                <div id="status-kosong" class="card text-center p-4 p-md-5 d-none" role="status">
                    <h2 class="h5 mb-2">Gedung tidak ditemukan</h2>
                    <p class="text-body-secondary mb-3">Coba kurangi filter atau ubah kata kunci pencarian.</p>
                    <div><button type="button" class="btn btn-primary js-reset-filter">Reset filter</button></div>
                </div>

                <div id="status-gagal" class="card text-center p-4 p-md-5 d-none" role="alert">
                    <h2 class="h5 mb-2">Daftar gedung gagal dimuat</h2>
                    <p class="text-body-secondary mb-3" id="pesan-gagal">Terjadi kesalahan. Coba lagi.</p>
                    <div><button type="button" class="btn btn-primary" id="btn-coba-lagi">Coba lagi</button></div>
                </div>

                <nav class="mt-4" aria-label="Halaman katalog">
                    <ul class="pagination pagination-gi justify-content-center flex-wrap" id="paginasi"></ul>
                </nav>
            </div>
        </div>
    </section>

    <x-card-gedung />
@endsection

@push('scripts')
    <script src="{{ asset('js/kartu.js') }}" defer></script>
    <script src="{{ asset('js/katalog.js') }}" defer></script>
@endpush
