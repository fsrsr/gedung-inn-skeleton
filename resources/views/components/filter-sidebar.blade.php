{{--
    Sidebar filter katalog (FR-02, FR-03). Opsi dropdown diisi katalog.js dari GET /api/v1/master.
    Di layar < lg tampil sebagai offcanvas, di layar lg ke atas sebagai kartu biasa.
--}}
<div class="offcanvas-lg offcanvas-start filter-gi" tabindex="-1" id="filterKatalog" aria-labelledby="filterKatalogJudul">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title h6 mb-0" id="filterKatalogJudul">Filter gedung</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filterKatalog" aria-label="Tutup filter"></button>
    </div>

    <div class="offcanvas-body p-0">
        <form id="form-filter" class="card w-100" role="search" aria-label="Filter gedung" novalidate>
            <div class="card-body">
                <div class="d-none d-lg-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
                    <h2 class="h6 mb-0">Filter gedung</h2>
                    <button type="button" class="btn btn-link btn-sm p-0 js-reset-filter">Reset filter</button>
                </div>

                <div class="mb-3">
                    <label for="f-q" class="form-label fw-semibold small">Cari gedung</label>
                    <input type="search" class="form-control" id="f-q" name="q" maxlength="100"
                           placeholder="Nama atau alamat" autocomplete="off">
                </div>

                <div class="mb-3">
                    <label for="f-kategori" class="form-label fw-semibold small">Kategori</label>
                    <select class="form-select" id="f-kategori" name="kategori" data-master="kategori" data-nilai="slug">
                        <option value="">Semua kategori</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="f-kecamatan" class="form-label fw-semibold small">Kecamatan</label>
                    <select class="form-select" id="f-kecamatan" name="kecamatan" data-master="kecamatan" data-nilai="id">
                        <option value="">Semua kecamatan</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="f-jenis-acara" class="form-label fw-semibold small">Jenis acara</label>
                    <select class="form-select" id="f-jenis-acara" name="jenis_acara" data-master="jenis_acara" data-nilai="slug">
                        <option value="">Semua jenis acara</option>
                    </select>
                </div>

                {{-- Harga hanya bisa dibandingkan dalam satuan yang sama, jadi satuan dipilih dulu. --}}
                <fieldset class="mb-3">
                    <legend class="form-label fw-semibold small mb-2">Satuan harga</legend>
                    <div class="d-flex flex-wrap gap-1" id="f-satuan">
                        @foreach (['' => 'Semua', 'jam' => 'Per jam', 'sesi' => 'Per sesi', 'hari' => 'Per hari', 'paket' => 'Paket'] as $nilai => $label)
                            <input type="radio" class="btn-check" name="satuan" id="f-satuan-{{ $nilai ?: 'semua' }}"
                                   value="{{ $nilai }}" autocomplete="off" @checked($nilai === '')>
                            <label class="btn btn-sm btn-outline-primary rounded-pill" for="f-satuan-{{ $nilai ?: 'semua' }}">{{ $label }}</label>
                        @endforeach
                    </div>
                </fieldset>

                <fieldset class="mb-3" id="f-harga" disabled aria-describedby="f-harga-bantuan">
                    <legend class="form-label fw-semibold small mb-2" id="f-harga-judul">Harga (Rp)</legend>
                    <div class="row g-2 align-items-center">
                        <div class="col">
                            <label for="f-harga-min" class="visually-hidden">Harga minimal</label>
                            <input type="number" class="form-control" id="f-harga-min" name="harga_min"
                                   min="0" step="1" inputmode="numeric" placeholder="Min">
                        </div>
                        <div class="col-auto text-body-secondary" aria-hidden="true">-</div>
                        <div class="col">
                            <label for="f-harga-max" class="visually-hidden">Harga maksimal</label>
                            <input type="number" class="form-control" id="f-harga-max" name="harga_max"
                                   min="0" step="1" inputmode="numeric" placeholder="Maks">
                        </div>
                    </div>
                    <div class="form-text" id="f-harga-bantuan">Pilih satuan harga dulu untuk memfilter harga.</div>
                </fieldset>

                <div class="mb-3">
                    <label for="f-kapasitas" class="form-label fw-semibold small">Kapasitas minimal</label>
                    <div class="input-group">
                        <input type="number" class="form-control" id="f-kapasitas" name="kapasitas"
                               min="1" step="1" inputmode="numeric" placeholder="Contoh: 300">
                        <span class="input-group-text">orang</span>
                    </div>
                </div>

                <fieldset class="mb-0">
                    <legend class="form-label fw-semibold small mb-2">Fasilitas</legend>
                    <div id="f-fasilitas" class="filter-gi-fasilitas">
                        <div class="placeholder-glow"><span class="placeholder col-8"></span></div>
                    </div>
                </fieldset>
            </div>

            <div class="card-footer bg-hijau-muda border-0 small text-body-secondary d-lg-none">
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-primary flex-fill js-reset-filter">Reset</button>
                    <button type="button" class="btn btn-primary flex-fill" data-bs-dismiss="offcanvas" data-bs-target="#filterKatalog">
                        Lihat hasil
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
