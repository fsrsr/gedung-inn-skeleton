{{--
    Template kartu gedung (FR-01). Diisi oleh JavaScript (katalog.js -> GiKartu.isi)
    dari item GET /api/v1/gedung. Semua teks diisi lewat .text() supaya aman dari XSS.
    Pemakaian: <x-card-gedung /> satu kali per halaman.
--}}
<template id="tpl-card-gedung">
    <div class="col">
        <article class="card card-gedung h-100">
            <div class="card-gedung-foto">
                <img data-isi="cover" src="" alt="" loading="lazy" decoding="async">
                <div class="card-gedung-tanpa-foto d-none" data-isi="tanpa-foto">Belum ada foto</div>
                <span class="badge badge-gi-kategori" data-isi="kategori"></span>
                <span class="badge badge-gi-foto d-none" data-isi="jumlah-foto"></span>
            </div>

            <div class="card-body d-flex flex-column">
                <h3 class="h6 fw-semibold mb-1">
                    <a class="link-gi-judul" data-isi="link-nama" href="#"></a>
                </h3>
                <p class="small text-body-secondary mb-3 d-flex align-items-center gap-1">
                    <svg class="ikon-gi" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 1a5 5 0 0 0-5 5c0 3.5 5 9 5 9s5-5.5 5-9a5 5 0 0 0-5-5Zm0 7a2 2 0 1 1 0-4 2 2 0 0 1 0 4Z"/></svg>
                    <span data-isi="kecamatan"></span>
                </p>

                <div class="d-flex justify-content-between align-items-center small pb-3 mb-3 border-bottom">
                    <span class="d-flex align-items-center gap-1">
                        <svg class="ikon-gi" viewBox="0 0 16 16" aria-hidden="true"><path d="M6 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm-5 6s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1H1Zm10.5-6a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Zm1.3 1.1c2.1.4 3.2 2 3.2 2.9 0 .7-.5 1-1 1h-2.3c.2-.3.3-.6.3-1 0-1.1-.5-2.1-1.4-2.9h1.2Z"/></svg>
                        <strong data-isi="kapasitas"></strong>&nbsp;orang
                    </span>
                    <span class="text-body-secondary" data-isi="keterangan-sewa"></span>
                </div>

                <p class="small text-body-secondary mb-1" data-isi="label-harga">Harga sewa mulai dari</p>
                <p class="mb-3">
                    <span class="harga-gi" data-isi="harga"></span>
                    <span class="small text-body-secondary" data-isi="satuan"></span>
                </p>

                {{-- Teks tombol tidak boleh patah; jika kartu sempit, tombol turun ke baris baru (lebar penuh) --}}
                <div class="mt-auto d-flex flex-wrap gap-2 aksi-kartu-gi">
                    <a class="btn btn-outline-primary flex-fill text-nowrap" data-isi="link-detail" href="#">
                        Lihat Detail <span aria-hidden="true">&rarr;</span>
                    </a>
                    {{-- Diatur compare.js (FR-07): teks & aria-pressed berubah saat gedung ada di daftar bandingkan --}}
                    <button type="button" class="btn btn-bandingkan-muda flex-fill text-nowrap js-bandingkan" data-isi="bandingkan" aria-pressed="false">
                        + Bandingkan
                    </button>
                </div>
            </div>
        </article>
    </div>
</template>
