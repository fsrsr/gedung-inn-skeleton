@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    {{-- Halaman sementara Sprint 0. Hero + pencarian dibuat di Sprint 5 (S5-3). --}}
    <section class="container py-5">
        <div class="card p-4 p-md-5">
            <h1 class="h3 text-primary mb-3">Gedung Inn</h1>
            <p class="mb-4">
                Cari, bandingkan, dan perkirakan biaya sewa gedung serbaguna di Kota Bandung
                sebelum menghubungi pengelola.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ url('/gedung') }}" class="btn btn-primary">Lihat katalog</a>
                <button type="button" class="btn btn-bandingkan">Bandingkan</button>
            </div>
        </div>
    </section>
@endsection
