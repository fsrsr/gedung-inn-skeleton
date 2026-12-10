@extends('layouts.admin')

@section('title', 'Statistik kontak')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Statistik kontak</li>
@endsection

@section('content')
    <h1 class="h3 fw-bold mb-1">Statistik kontak</h1>
    <p class="small text-body-secondary mb-4">
        Jumlah klik tombol kontak (booking, situs, WhatsApp, telepon, Instagram) dari halaman detail dan bandingkan.
        Tidak ada data pribadi pengunjung yang disimpan.
    </p>

    <div id="statistik" data-api="{{ url('/api/v1/admin/statistik-klik') }}" data-edit="{{ url('/admin/gedung/:id/edit') }}">
        <form class="card p-3 mb-4" id="form-statistik" novalidate>
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-auto">
                    <label for="stat-dari" class="form-label small mb-1">Dari tanggal</label>
                    <input type="date" class="form-control" id="stat-dari" name="dari" required>
                </div>
                <div class="col-6 col-md-auto">
                    <label for="stat-sampai" class="form-label small mb-1">Sampai tanggal</label>
                    <input type="date" class="form-control" id="stat-sampai" name="sampai" required>
                </div>
                <div class="col-12 col-md-auto">
                    <button type="submit" class="btn btn-primary w-100">Terapkan</button>
                </div>
                <div class="col-12 col-md-auto ms-md-auto">
                    <div class="btn-group btn-group-sm w-100" role="group" aria-label="Rentang cepat">
                        <button type="button" class="btn btn-outline-primary js-rentang" data-hari="7">7 hari</button>
                        <button type="button" class="btn btn-outline-primary js-rentang" data-hari="30">30 hari</button>
                        <button type="button" class="btn btn-outline-primary js-rentang" data-hari="90">90 hari</button>
                    </div>
                </div>
            </div>
            <div class="invalid-feedback d-none mt-2" id="error-statistik" role="alert"></div>
            <div class="mt-3 d-none" id="filter-gedung">
                <span class="badge rounded-pill text-bg-light border fw-normal py-2 px-3">
                    Hanya gedung: <strong id="filter-gedung-nama"></strong>
                    <button type="button" class="btn-close btn-close-sm ms-2 align-middle" id="hapus-filter-gedung"
                            aria-label="Tampilkan semua gedung" style="font-size: .6rem;"></button>
                </span>
            </div>
        </form>

        <div id="isi-statistik" aria-live="polite">
            <p class="small text-body-secondary mb-3" id="keterangan-periode">&nbsp;</p>

            <div class="row g-3 mb-4">
                <div class="col-6 col-lg-3">
                    <div class="card stat-gi h-100">
                        <span class="stat-gi-label">Total klik</span>
                        <span class="stat-gi-angka" id="stat-total">-</span>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card stat-gi h-100">
                        <span class="stat-gi-label">Setelah hitung estimasi</span>
                        <span class="stat-gi-angka" id="stat-estimasi">-</span>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card stat-gi h-100">
                        <span class="stat-gi-label">Kanal terbanyak</span>
                        <span class="stat-gi-angka stat-gi-angka-teks" id="stat-kanal-teratas">-</span>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="card stat-gi h-100">
                        <span class="stat-gi-label">Rata-rata per hari</span>
                        <span class="stat-gi-angka" id="stat-rata">-</span>
                    </div>
                </div>
            </div>

            <section class="card p-3 p-md-4 mb-4" aria-labelledby="judul-per-kanal">
                <h2 class="h6 fw-bold mb-3" id="judul-per-kanal">Rincian per kanal</h2>
                <ul class="list-unstyled mb-0 row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-5 g-3" id="daftar-kanal"></ul>
            </section>

            <section class="card overflow-hidden" aria-labelledby="judul-per-gedung">
                <div class="p-3 p-md-4 pb-md-3">
                    <h2 class="h6 fw-bold mb-0" id="judul-per-gedung">Klik per gedung</h2>
                    <p class="small text-body-secondary mb-0">Urut dari yang paling banyak dihubungi. Pilih nama gedung untuk melihat statistik gedung itu saja.</p>
                </div>
                <div class="table-responsive">
                    <table class="table table-gi align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="kolom-nama-gi">Gedung</th>
                                <th scope="col" class="text-end">Total</th>
                                <th scope="col" class="text-end d-none d-sm-table-cell">WhatsApp</th>
                                <th scope="col" class="text-end d-none d-md-table-cell">Booking</th>
                                <th scope="col" class="text-end d-none d-md-table-cell">Situs</th>
                                <th scope="col" class="text-end d-none d-xl-table-cell">Telepon</th>
                                <th scope="col" class="text-end d-none d-xl-table-cell">Instagram</th>
                                <th scope="col" class="text-end d-none d-lg-table-cell">Setelah estimasi</th>
                            </tr>
                        </thead>
                        <tbody id="baris-statistik"></tbody>
                    </table>
                </div>
                <div class="p-4 text-center d-none" id="statistik-kosong" role="status">
                    <p class="mb-1 fw-semibold">Belum ada klik pada periode ini</p>
                    <p class="small text-body-secondary mb-0">Klik tercatat saat pengunjung menekan tombol kontak di halaman detail atau bandingkan.</p>
                </div>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/statistik.js') }}" defer></script>
@endpush
