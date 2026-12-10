{{--
    Template widget estimasi biaya (FR-09 s.d. FR-11, BR-01). Dipasang estimasi.js ke #slot-estimasi
    setelah detail gedung dimuat. Tidak dipasang untuk gedung "by request" (TC-12).
    Total dihitung server (POST /api/v1/estimasi); widget hanya menampilkan.
--}}
<template id="tpl-estimasi">
    <section class="card p-3 p-md-4" id="kartu-estimasi" aria-labelledby="judul-estimasi">
        <h2 class="h5 fw-semibold mb-1" id="judul-estimasi">Estimasi biaya</h2>
        <p class="small text-body-secondary mb-3">Hitung perkiraan biaya sebelum menghubungi pengelola.</p>

        <form id="form-estimasi" novalidate>
            <div class="mb-3" data-isi="wadah-durasi">
                <label class="form-label small fw-semibold" for="est-durasi" data-isi="label-durasi">Durasi</label>
                <div class="input-group input-group-durasi-gi">
                    <button class="btn btn-outline-secondary" type="button" data-isi="kurang" aria-label="Kurangi durasi">&minus;</button>
                    <input type="number" class="form-control text-center" id="est-durasi" name="durasi" inputmode="numeric" min="1" max="30" required>
                    <span class="input-group-text" data-isi="satuan-durasi"></span>
                    <button class="btn btn-outline-secondary" type="button" data-isi="tambah" aria-label="Tambah durasi">+</button>
                </div>
                <div class="form-text" data-isi="info-durasi"></div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold" for="est-tamu">Jumlah tamu</label>
                <div class="input-group">
                    <input type="number" class="form-control" id="est-tamu" name="jumlah_tamu" inputmode="numeric" min="1" max="10000" required>
                    <span class="input-group-text">orang</span>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-semibold" for="est-tanggal">Tanggal rencana <span class="fw-normal text-body-secondary">(opsional)</span></label>
                <input type="date" class="form-control" id="est-tanggal" name="tanggal_rencana">
                <div class="form-text">Ikut dicantumkan di pesan WhatsApp.</div>
            </div>

            <fieldset class="mb-3 d-none" data-isi="wadah-layanan">
                <legend class="form-label small fw-semibold mb-2">Layanan tambahan</legend>
                <ul class="list-unstyled mb-0 d-grid gap-2" data-isi="layanan"></ul>
            </fieldset>

            <button type="submit" class="btn btn-outline-primary w-100" data-isi="btn-hitung">Hitung estimasi</button>
        </form>

        <div class="mt-3 d-none" data-isi="hasil" aria-live="polite" aria-atomic="true">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h6 fw-semibold mb-0">Rincian</h3>
                <span class="spinner-border spinner-border-sm text-primary d-none" data-isi="memuat" role="status">
                    <span class="visually-hidden">Menghitung...</span>
                </span>
            </div>
            <ul class="list-unstyled small mb-2 rincian-estimasi-gi" data-isi="rincian"></ul>
            <div class="d-flex justify-content-between align-items-baseline border-top pt-2">
                <span class="fw-semibold">Total estimasi</span>
                <span class="harga-gi" data-isi="total"></span>
            </div>
            <div class="alert alert-warning small py-2 mt-2 mb-0 d-none" role="alert" data-isi="peringatan"></div>
            <p class="small text-body-secondary mt-2 mb-0" data-isi="catatan"></p>
            <p class="small text-primary mt-1 mb-0 d-none" data-isi="info-wa">Tombol WhatsApp sekarang berisi rincian estimasi ini.</p>
        </div>

        <div class="alert alert-danger small py-2 mt-3 mb-0 d-none" role="alert" data-isi="error"></div>
    </section>
</template>
