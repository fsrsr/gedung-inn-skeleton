@extends('layouts.admin')

@section('title', 'Master data')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Master data</li>
@endsection

@section('content')
    <h1 class="h3 fw-bold mb-1">Master data</h1>
    <p class="small text-body-secondary mb-4">Atur pilihan kategori, fasilitas, dan jenis acara untuk seluruh platform.</p>

    <div class="card master-gi" id="master" data-api="{{ url('/api/v1/admin') }}">
        <ul class="nav nav-underline px-3 pt-2 border-bottom" role="tablist">
            @foreach (['kategori' => 'Kategori', 'fasilitas' => 'Fasilitas', 'jenis-acara' => 'Jenis Acara'] as $jenis => $label)
                <li class="nav-item" role="presentation">
                    <button @class(['nav-link', 'active' => $loop->first]) type="button" role="tab"
                            id="tab-{{ $jenis }}" data-jenis="{{ $jenis }}" data-label="{{ $label }}"
                            aria-controls="panel-master" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>
                </li>
            @endforeach
        </ul>

        <div class="p-3 p-md-4" id="panel-master" role="tabpanel" aria-labelledby="tab-kategori">
            <form class="d-flex gap-2 mb-1" id="form-tambah-master" novalidate>
                <label for="master-nama-baru" class="visually-hidden" id="label-nama-baru">Nama kategori baru</label>
                <input type="text" class="form-control" id="master-nama-baru" maxlength="100" placeholder="Nama kategori baru">
                <button type="submit" class="btn btn-primary text-nowrap">+ Tambah</button>
            </form>
            <div class="invalid-feedback d-none" id="error-tambah-master" role="alert"></div>
            <p class="small text-body-secondary mt-2 mb-3">
                Item yang masih dipakai gedung tidak bisa dihapus. Kecamatan tetap (30 kecamatan Kota Bandung).
            </p>

            <ul class="list-group list-group-flush" id="daftar-master" aria-live="polite"></ul>
            <p class="small text-body-secondary text-center py-3 mb-0 d-none" id="master-kosong">Belum ada data.</p>
        </div>
    </div>

    <div class="modal fade" id="modal-hapus-master" tabindex="-1" aria-labelledby="judul-hapus-master" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h6" id="judul-hapus-master">Hapus item?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body small"><strong id="nama-hapus-master"></strong> akan dihapus permanen.</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-sm btn-danger" id="btn-hapus-master-ya">Hapus</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/master.js') }}" defer></script>
@endpush
