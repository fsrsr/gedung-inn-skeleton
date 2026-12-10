@extends('layouts.app')

@section('title', 'Halaman tidak ditemukan')

@section('content')
    <section class="container py-5">
        <div class="card text-center p-4 p-md-5 mx-auto" style="max-width: 560px;">
            <p class="display-5 fw-bold text-primary mb-2">404</p>
            <h1 class="h4 mb-2">Halaman tidak ditemukan</h1>
            <p class="text-body-secondary mb-4">
                Gedung yang Anda cari mungkin sudah tidak ditampilkan atau alamatnya salah.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="{{ url('/gedung') }}" class="btn btn-primary">Lihat katalog gedung</a>
                <a href="{{ url('/') }}" class="btn btn-outline-primary">Ke beranda</a>
            </div>
        </div>
    </section>
@endsection
