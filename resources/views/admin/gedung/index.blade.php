@extends('layouts.admin')

@section('title', 'Kelola gedung')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Kelola gedung</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Kelola gedung</h1>
            <p class="small text-body-secondary mb-0" id="ringkasan-status" aria-live="polite">&nbsp;</p>
        </div>
        <a href="{{ route('admin.gedung.create') }}" class="btn btn-primary">+ Tambah gedung</a>
    </div>

    <div class="card" id="kelola-gedung" data-api="{{ url('/api/v1/admin/gedung') }}"
         data-master="{{ url('/api/v1/master') }}" data-edit="{{ url('/admin/gedung/:id/edit') }}">
        <form class="d-flex flex-wrap gap-2 p-3 border-bottom" id="form-cari" role="search">
            <div class="flex-grow-1" style="min-width: 200px; max-width: 360px;">
                <label for="cari-q" class="visually-hidden">Cari nama atau alamat gedung</label>
                <input type="search" class="form-control" id="cari-q" name="q" placeholder="Cari nama atau alamat gedung" maxlength="100">
            </div>
            <div class="ms-md-auto d-flex flex-wrap gap-2">
                <label for="cari-status" class="visually-hidden">Status</label>
                <select class="form-select w-auto" id="cari-status" name="status">
                    <option value="">Semua status</option>
                    <option value="publish">Publish</option>
                    <option value="draft">Draft</option>
                </select>
                <label for="cari-kategori" class="visually-hidden">Kategori</label>
                <select class="form-select w-auto" id="cari-kategori" name="kategori_id">
                    <option value="">Semua kategori</option>
                </select>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-gi align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Nama gedung</th>
                        <th scope="col" class="d-none d-md-table-cell">Kategori</th>
                        <th scope="col" class="d-none d-xl-table-cell">Kecamatan</th>
                        <th scope="col" class="d-none d-md-table-cell">Kapasitas</th>
                        <th scope="col" class="d-none d-lg-table-cell">Harga</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="d-none d-xxl-table-cell">Diverifikasi</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody id="baris-gedung" aria-live="polite"></tbody>
            </table>
        </div>

        <div class="p-4 text-center d-none" id="tabel-kosong" role="status">
            <p class="mb-2 fw-semibold">Gedung tidak ditemukan</p>
            <p class="small text-body-secondary mb-0">Ubah kata kunci atau filter, atau tambah gedung baru.</p>
        </div>

        <nav class="p-3 border-top d-none" aria-label="Halaman tabel gedung" id="wadah-paginasi">
            <ul class="pagination pagination-sm pagination-gi justify-content-center flex-wrap mb-0" id="paginasi"></ul>
        </nav>
    </div>

    {{-- Konfirmasi hapus (tanpa window.confirm) --}}
    <div class="modal fade" id="modal-hapus" tabindex="-1" aria-labelledby="judul-modal-hapus" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="judul-modal-hapus">Hapus gedung?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2"><strong id="nama-hapus"></strong> akan dihapus dari katalog dan panel admin.</p>
                    <p class="small text-body-secondary mb-0">Data tetap tersimpan di database (soft delete) sehingga bisa dipulihkan oleh pengembang.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="btn-hapus-ya">Ya, hapus</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/gedung-index.js') }}" defer></script>
@endpush
