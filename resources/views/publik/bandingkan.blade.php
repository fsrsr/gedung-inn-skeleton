@extends('layouts.app')

@section('title', 'Bandingkan Gedung')
@section('halaman', 'bandingkan')
@section('meta_description', 'Bandingkan harga, kapasitas, fasilitas, dan kontak hingga 3 gedung serbaguna di Kota Bandung.')

@section('content')
    <section class="container py-4 py-lg-5" id="halaman-bandingkan" data-api="{{ url('/api/v1/bandingkan') }}">
        <a href="{{ url('/gedung') }}" class="btn btn-sm btn-light border mb-3">&larr; Kembali ke katalog</a>
        <p class="text-uppercase small fw-semibold text-body-secondary mb-1 ls-lebar">Pilih dengan lebih yakin</p>
        <h1 class="h3 fw-bold mb-1">Bandingkan gedung</h1>
        <p class="text-body-secondary mb-3">Semua informasi dalam satu tampilan. Temukan ruang yang paling sesuai untuk Anda.</p>

        <p class="small mb-3 d-none" id="legenda-sorotan">
            <span class="legenda-sorotan-gi" aria-hidden="true"></span>
            Nilai terbaik pada setiap kriteria. Harga hanya dibandingkan antar gedung dengan satuan yang sama.
        </p>

        <div id="bandingkan-memuat" class="card p-4 placeholder-glow" aria-busy="true">
            <span class="placeholder col-12 mb-2" style="height: 160px;"></span>
            <span class="placeholder col-8 mb-2"></span>
            <span class="placeholder col-6"></span>
        </div>

        {{-- Empty state (prototype BandingkanScreen-1) --}}
        <div id="bandingkan-kosong" class="card text-center p-4 p-md-5 d-none" role="status">
            <div class="ikon-kotak-gi mx-auto mb-3" aria-hidden="true">
                <svg class="ikon-gi" viewBox="0 0 16 16"><path d="M3 1h2v14H3V1Zm8 0h2v14h-2V1ZM1 4h6v2H1V4Zm8 5h6v2H9V9Z"/></svg>
            </div>
            <h2 class="h5 mb-2">Belum ada gedung untuk dibandingkan</h2>
            <p class="text-body-secondary mb-3">Tekan "+ Bandingkan" di kartu gedung atau halaman detail. Maksimal 3 gedung.</p>
            <div><a href="{{ url('/gedung') }}" class="btn btn-primary">Pilih gedung di katalog</a></div>
        </div>

        <div id="bandingkan-gagal" class="card text-center p-4 p-md-5 d-none" role="alert">
            <h2 class="h5 mb-2">Data perbandingan gagal dimuat</h2>
            <p class="text-body-secondary mb-3" id="bandingkan-pesan-gagal">Terjadi kesalahan. Coba lagi.</p>
            <div><button type="button" class="btn btn-primary" id="bandingkan-coba-lagi">Coba lagi</button></div>
        </div>

        <div id="bandingkan-satu" class="alert alert-info small d-none" role="status">
            Baru 1 gedung yang dipilih. Tambahkan minimal 1 gedung lagi supaya bisa dibandingkan.
            <a href="{{ url('/gedung') }}" class="alert-link">Pilih dari katalog</a>
        </div>

        <div class="card overflow-hidden d-none" id="bandingkan-wadah">
            <div class="table-responsive tabel-bandingkan-scroll" tabindex="0" aria-label="Tabel perbandingan gedung, geser ke samping di layar kecil">
                <table class="table tabel-bandingkan-gi mb-0 align-top" id="tabel-bandingkan">
                    <caption class="visually-hidden">Perbandingan gedung yang dipilih</caption>
                    <thead></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
        <p class="small text-body-secondary mt-2 d-md-none" id="petunjuk-geser">Geser tabel ke samping untuk melihat gedung lain.</p>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('js/bandingkan.js') }}" defer></script>
@endpush
