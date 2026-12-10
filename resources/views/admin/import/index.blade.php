@extends('layouts.admin')

@section('title', 'Impor CSV')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Impor CSV</li>
@endsection

@section('content')
    <h1 class="h3 fw-bold mb-1">Impor CSV</h1>
    <p class="small text-body-secondary mb-4">Tambah atau perbarui banyak gedung sekaligus dari file CSV hasil kurasi.</p>

    <div class="row g-4">
        <div class="col-lg-5 order-2">
            <section class="card p-3 p-md-4" aria-labelledby="judul-aturan-import">
                <h2 class="h6 fw-bold mb-2" id="judul-aturan-import">Aturan import</h2>
                <ul class="small text-body-secondary ps-3 mb-3 d-grid gap-1">
                    <li>Satu baris = satu gedung. Gunakan kolom sesuai template.</li>
                    <li>Kategori, kecamatan, jenis acara, dan fasilitas ditulis dengan <strong>nama</strong> yang sudah ada di master data. Beberapa nilai dipisah titik koma, contoh <code>AC;Parkir Mobil</code>.</li>
                    <li>Baris dengan <code>sumber_id</code> yang sudah ada akan <strong>memperbarui</strong> gedung itu. Tanpa <code>sumber_id</code>, gedung dengan nama yang sama diperbarui. Selain itu gedung baru dibuat.</li>
                    <li>Gedung baru berstatus <strong>draft</strong>. Gedung yang diperbarui tetap pada statusnya.</li>
                    <li>Foto ditambahkan lewat halaman edit gedung, tidak lewat CSV.</li>
                    <li>Baris yang salah dilewati; baris lain tetap masuk.</li>
                </ul>
                <a class="btn btn-outline-primary btn-sm align-self-start" href="{{ url('/api/v1/admin/import/template') }}" download>
                    Unduh template CSV
                </a>
            </section>
        </div>

        <div class="col-lg-7 order-1">
            <section class="card p-3 p-md-4 mb-4" aria-labelledby="judul-unggah">
                <h2 class="h6 fw-bold mb-3" id="judul-unggah">Unggah file</h2>
                <form id="form-import" action="{{ url('/api/v1/admin/import') }}" enctype="multipart/form-data" novalidate>
                    <label for="file-import" class="form-label small">File CSV (maks 2 MB, 1.000 baris)</label>
                    <input type="file" class="form-control" id="file-import" name="file" accept=".csv,text/csv" required>
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
                        <button type="submit" class="btn btn-primary" id="btn-import">
                            <span class="spinner-border spinner-border-sm me-1 d-none" aria-hidden="true"></span>
                            <span class="js-teks">Mulai import</span>
                        </button>
                        <span class="small text-body-secondary">Proses bisa memakan beberapa detik.</span>
                    </div>
                </form>
            </section>

            <section class="card p-3 p-md-4 d-none" id="hasil-import" aria-labelledby="judul-hasil" tabindex="-1">
                <h2 class="h6 fw-bold mb-3" id="judul-hasil">Hasil import</h2>
                <div class="row g-2 mb-3 text-center">
                    <div class="col-6 col-sm-3"><div class="stat-gi stat-gi-kecil"><span class="stat-gi-label">Total baris</span><span class="stat-gi-angka" id="hasil-total">0</span></div></div>
                    <div class="col-6 col-sm-3"><div class="stat-gi stat-gi-kecil"><span class="stat-gi-label">Dibuat</span><span class="stat-gi-angka" id="hasil-dibuat">0</span></div></div>
                    <div class="col-6 col-sm-3"><div class="stat-gi stat-gi-kecil"><span class="stat-gi-label">Diperbarui</span><span class="stat-gi-angka" id="hasil-diperbarui">0</span></div></div>
                    <div class="col-6 col-sm-3"><div class="stat-gi stat-gi-kecil"><span class="stat-gi-label">Gagal</span><span class="stat-gi-angka" id="hasil-gagal">0</span></div></div>
                </div>

                <div class="d-none" id="wadah-gagal">
                    <h3 class="small fw-bold text-danger mb-2">Baris gagal</h3>
                    <div class="table-responsive mb-3">
                        <table class="table table-gi table-sm align-top mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 4.5rem;">Baris</th>
                                    <th scope="col">Gedung</th>
                                    <th scope="col">Alasan</th>
                                </tr>
                            </thead>
                            <tbody id="baris-gagal"></tbody>
                        </table>
                    </div>
                </div>

                <div class="d-none" id="wadah-peringatan">
                    <h3 class="small fw-bold mb-2">Perlu dicek</h3>
                    <ul class="small mb-3 ps-3" id="daftar-peringatan"></ul>
                </div>

                <a href="{{ route('admin.gedung.index') }}" class="btn btn-sm btn-outline-primary align-self-start">Lihat daftar gedung</a>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/import.js') }}" defer></script>
@endpush
