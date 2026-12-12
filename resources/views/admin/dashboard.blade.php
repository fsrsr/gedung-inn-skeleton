@extends('layouts.admin')

@section('title', 'Dashboard')

@section('breadcrumb')
    <li class="breadcrumb-item active" aria-current="page">Dashboard</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <p class="small text-uppercase fw-semibold text-body-secondary ls-lebar mb-1" style="font-size: .7rem;">Ringkasan aktivitas</p>
            <h1 class="h3 fw-bold mb-1">Dashboard</h1>
            <p class="small text-body-secondary mb-0">Pantau data gedung dan minat pengunjung dalam satu tempat.</p>
        </div>
        <a href="{{ route('admin.gedung.create') }}" class="btn btn-primary">+ Tambah gedung</a>
    </div>

    <div id="dashboard" data-api="{{ url('/api/v1/admin/dashboard') }}"
         data-verifikasi="{{ url('/api/v1/admin/gedung/:id/verifikasi') }}"
         data-edit="{{ url('/admin/gedung/:id/edit') }}" data-statistik="{{ url('/admin/statistik') }}"
         aria-busy="true">

        <div class="row g-3 mb-4">
            @foreach ([
                ['gedung-publish', 'Gedung publish', 'Tampil di katalog'],
                ['gedung-draft', 'Gedung draft', 'Belum tampil di katalog'],
                ['klik-7', 'Klik 7 hari terakhir', 'Tombol kontak'],
                ['klik-30', 'Klik 30 hari terakhir', '&nbsp;'],
            ] as [$id, $label, $ket])
                <div class="col-6 col-xl-3">
                    <div class="card stat-gi h-100">
                        <span class="stat-gi-label">{{ $label }}</span>
                        <span class="stat-gi-angka" id="dash-{{ $id }}">-</span>
                        <span class="small text-body-secondary" id="dash-{{ $id }}-ket">{!! $ket !!}</span>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row g-4 mb-4">
            <div class="col-xl-8">
                <section class="card p-3 p-md-4 h-100" aria-labelledby="judul-grafik">
                    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
                        <h2 class="h6 fw-bold mb-0" id="judul-grafik">Klik kontak 30 hari terakhir</h2>
                        <a class="small" href="{{ url('/admin/statistik') }}">Lihat statistik lengkap</a>
                    </div>
                    <div class="grafik-gi">
                        <canvas id="grafik-klik" role="img" aria-label="Grafik batang jumlah klik kontak per hari selama 30 hari terakhir"></canvas>
                    </div>
                    <p class="small text-body-secondary mb-0 mt-2" id="grafik-ringkas" aria-live="polite"></p>
                </section>
            </div>
            <div class="col-xl-4">
                <section class="card h-100" aria-labelledby="judul-top">
                    <div class="p-3 p-md-4 pb-2">
                        <h2 class="h6 fw-bold mb-0" id="judul-top">Paling banyak dihubungi</h2>
                        <p class="small text-body-secondary mb-0">5 gedung teratas, 30 hari terakhir</p>
                    </div>
                    <ol class="list-group list-group-flush list-group-numbered" id="daftar-top"></ol>
                    <p class="small text-body-secondary px-3 px-md-4 pb-3 mb-0 d-none" id="top-kosong">Belum ada klik dalam 30 hari terakhir.</p>
                </section>
            </div>
        </div>

        <section class="card" aria-labelledby="judul-verifikasi">
            <div class="p-3 p-md-4 pb-2">
                <h2 class="h6 fw-bold mb-0" id="judul-verifikasi">Perlu diverifikasi ulang</h2>
                <p class="small text-body-secondary mb-0" id="ket-verifikasi">
                    Gedung yang belum pernah diverifikasi atau terakhir diverifikasi lebih dari {{ \App\Services\DashboardService::BATAS_VERIFIKASI_HARI }} hari lalu.
                    Cek ulang harga dan kontaknya, lalu tandai terverifikasi.
                </p>
            </div>
            <ul class="list-group list-group-flush" id="daftar-verifikasi" aria-live="polite"></ul>
            <div class="p-4 text-center d-none" id="verifikasi-kosong" role="status">
                <p class="mb-1 fw-semibold">Semua data masih segar</p>
                <p class="small text-body-secondary mb-0">Semua gedung sudah diverifikasi dalam {{ \App\Services\DashboardService::BATAS_VERIFIKASI_HARI }} hari terakhir.</p>
            </div>
            <p class="small text-body-secondary px-3 px-md-4 py-2 mb-0 border-top d-none" id="verifikasi-lebih"></p>
        </section>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/grafik.js')
    <script src="{{ asset('js/admin/dashboard.js') }}" defer></script>
@endpush
