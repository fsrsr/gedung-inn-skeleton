@extends('layouts.admin')

@php
    $edit = $gedung !== null;
    $judul = $edit ? 'Edit gedung' : 'Tambah gedung';
@endphp

@section('title', $judul)

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('admin.gedung.index') }}">Kelola gedung</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ $judul }}</li>
@endsection

@section('content')
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-4">
        <div class="min-w-0">
            <a href="{{ route('admin.gedung.index') }}" class="small text-decoration-none">&larr; Kembali ke daftar</a>
            <h1 class="h3 fw-bold mb-0 mt-1 text-break" id="judul-form">{{ $edit ? $gedung->nama : $judul }}</h1>
        </div>
        @if ($edit)
            <a href="{{ url('/gedung/' . $gedung->slug) }}" class="btn btn-sm btn-outline-primary d-none" id="link-publik"
               target="_blank" rel="noopener noreferrer">Lihat di katalog <span aria-hidden="true">&nearr;</span></a>
        @endif
    </div>

    @if (request('dibuat'))
        <div class="alert alert-success small" role="status">
            Gedung tersimpan sebagai draft. Unggah minimal 1 foto di bagian Foto, lalu ubah status ke Publish.
        </div>
    @endif

    <div id="form-dimuat" class="text-center py-5 @unless ($edit) d-none @endunless" role="status">
        <div class="spinner-border text-primary" aria-hidden="true"></div>
        <p class="small text-body-secondary mt-2 mb-0">Memuat data gedung...</p>
    </div>

    <form id="form-gedung" novalidate @class(['d-none' => $edit])
          data-master="{{ url('/api/v1/master') }}"
          data-api="{{ $edit ? url('/api/v1/admin/gedung/' . $gedung->id) : url('/api/v1/admin/gedung') }}"
          data-method="{{ $edit ? 'PUT' : 'POST' }}"
          data-edit="{{ url('/admin/gedung/:id/edit') }}"
          data-daftar="{{ route('admin.gedung.index') }}">

        <div class="alert alert-danger small d-none" id="ringkasan-error" role="alert" tabindex="-1"></div>

        <div class="row g-4">
            <div class="col-xl-8">
                {{-- 1. Informasi dasar --}}
                <section class="card p-3 p-md-4 mb-4" aria-labelledby="h-dasar">
                    <h2 class="h5 fw-semibold mb-3" id="h-dasar">Informasi dasar</h2>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="nama" class="form-label">Nama gedung <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama" name="nama" maxlength="150" required>
                        </div>
                        <div class="col-md-6">
                            <label for="kategori_id" class="form-label">Kategori <span class="text-danger">*</span></label>
                            <select class="form-select" id="kategori_id" name="kategori_id" required>
                                <option value="">Pilih kategori</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="kecamatan_id" class="form-label">Kecamatan <span class="text-danger">*</span></label>
                            <select class="form-select" id="kecamatan_id" name="kecamatan_id" required>
                                <option value="">Pilih kecamatan</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="alamat" class="form-label">Alamat <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="2" maxlength="1000" required></textarea>
                        </div>
                        <div class="col-sm-6">
                            <label for="latitude" class="form-label">Latitude</label>
                            <input type="text" inputmode="decimal" class="form-control" id="latitude" name="latitude" placeholder="-6.9147">
                        </div>
                        <div class="col-sm-6">
                            <label for="longitude" class="form-label">Longitude</label>
                            <input type="text" inputmode="decimal" class="form-control" id="longitude" name="longitude" placeholder="107.6098">
                        </div>
                        <div class="col-12 form-text mt-1">Koordinat dipakai untuk peta di halaman detail. Salin dari OpenStreetMap (klik kanan, "Tampilkan alamat").</div>
                        <div class="col-12">
                            <label for="deskripsi" class="form-label">Deskripsi</label>
                            <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4" maxlength="5000"></textarea>
                        </div>
                    </div>
                </section>

                {{-- 2. Kapasitas & harga --}}
                <section class="card p-3 p-md-4 mb-4" aria-labelledby="h-harga">
                    <h2 class="h5 fw-semibold mb-3" id="h-harga">Kapasitas dan harga</h2>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="kapasitas_min" class="form-label">Kapasitas minimal</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="kapasitas_min" name="kapasitas_min" min="1" max="100000" inputmode="numeric">
                                <span class="input-group-text">orang</span>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label for="kapasitas_max" class="form-label">Kapasitas maksimal <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="kapasitas_max" name="kapasitas_max" min="1" max="100000" inputmode="numeric" required>
                                <span class="input-group-text">orang</span>
                            </div>
                        </div>

                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="by-request">
                                <label class="form-check-label" for="by-request">Harga by request (tidak dicantumkan)</label>
                            </div>
                        </div>

                        <div class="col-sm-6 js-harga">
                            <label for="harga_mulai" class="form-label">Harga mulai <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="harga_mulai" name="harga_mulai" min="0" step="1000" inputmode="numeric">
                            </div>
                        </div>
                        <div class="col-sm-6 js-harga">
                            <label for="satuan_harga" class="form-label">Satuan harga <span class="text-danger">*</span></label>
                            <select class="form-select" id="satuan_harga" name="satuan_harga">
                                <option value="">Pilih satuan</option>
                                <option value="jam">Per jam</option>
                                <option value="sesi">Per sesi</option>
                                <option value="hari">Per hari</option>
                                <option value="paket">Paket</option>
                            </select>
                        </div>
                        <div class="col-sm-6 js-harga js-sesi d-none">
                            <label for="durasi_sesi_jam" class="form-label">Durasi satu sesi <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="durasi_sesi_jam" name="durasi_sesi_jam" min="1" max="24" inputmode="numeric">
                                <span class="input-group-text">jam</span>
                            </div>
                        </div>
                        <div class="col-sm-6 js-harga js-durasi-minimal">
                            <label for="durasi_minimal" class="form-label">Minimal sewa</label>
                            <div class="input-group">
                                <input type="number" class="form-control" id="durasi_minimal" name="durasi_minimal" min="1" max="30" value="1" inputmode="numeric">
                                <span class="input-group-text" id="satuan-durasi-minimal">satuan</span>
                            </div>
                            <div class="form-text">Dipakai sebagai batas bawah durasi di estimasi biaya.</div>
                        </div>
                    </div>
                </section>

                {{-- 2b. Layanan tambahan (S3-6, FR-25). Tersimpan langsung lewat API, terpisah dari tombol Simpan. --}}
                <section class="card p-3 p-md-4 mb-4" id="layanan" aria-labelledby="h-layanan">
                    <h2 class="h5 fw-semibold mb-1" id="h-layanan">Layanan tambahan</h2>
                    @if ($edit)
                        <p class="small text-body-secondary">
                            Dipakai di estimasi biaya. Perubahan layanan langsung tersimpan.
                            Layanan per jam hanya untuk gedung dengan harga per jam atau per sesi.
                        </p>
                        <div id="area-layanan" data-api-gedung="{{ url('/api/v1/admin/gedung/' . $gedung->id . '/layanan') }}"
                             data-api="{{ url('/api/v1/admin/layanan') }}">
                            <ul class="list-group list-group-flush mb-3" id="daftar-layanan"></ul>
                            <p class="small text-body-secondary d-none" id="layanan-kosong">Belum ada layanan tambahan.</p>

                            <div class="row g-2 align-items-end" id="form-layanan">
                                <div class="col-12 col-md-5">
                                    <label for="layanan-nama" class="form-label small">Nama layanan</label>
                                    <input type="text" class="form-control js-layanan-input" id="layanan-nama" maxlength="100" placeholder="Sound system">
                                </div>
                                <div class="col-6 col-md-3">
                                    <label for="layanan-harga" class="form-label small">Harga (Rp)</label>
                                    <input type="number" class="form-control js-layanan-input" id="layanan-harga" min="0" step="1000" inputmode="numeric">
                                </div>
                                <div class="col-6 col-md-4">
                                    <label for="layanan-satuan" class="form-label small">Satuan</label>
                                    <select class="form-select js-layanan-input" id="layanan-satuan">
                                        <option value="per_acara">Per acara</option>
                                        <option value="per_jam">Per jam</option>
                                        <option value="per_orang">Per orang</option>
                                        <option value="per_unit">Per unit</option>
                                    </select>
                                </div>
                                <div class="col-12 d-flex gap-2">
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="btn-simpan-layanan">+ Tambah layanan</button>
                                    <button type="button" class="btn btn-link btn-sm d-none" id="btn-batal-layanan">Batal edit</button>
                                </div>
                                <div class="col-12">
                                    <div class="invalid-feedback d-none" id="error-layanan" role="alert"></div>
                                </div>
                            </div>
                        </div>
                    @else
                        <p class="small text-body-secondary mb-0">Layanan tambahan bisa diisi setelah gedung tersimpan.</p>
                    @endif
                </section>

                {{-- 3. Jenis acara & fasilitas --}}
                <section class="card p-3 p-md-4 mb-4" aria-labelledby="h-acara">
                    <h2 class="h5 fw-semibold mb-1" id="h-acara">Jenis acara dan fasilitas</h2>
                    <fieldset class="mb-3">
                        <legend class="form-label fs-6 mt-2">Cocok untuk acara <span class="text-danger">*</span>
                            <span class="small text-body-secondary fw-normal">(wajib untuk publish)</span></legend>
                        <div class="d-flex flex-wrap gap-2" id="pilihan-jenis-acara"></div>
                        <div class="invalid-feedback d-none" data-error-untuk="jenis_acara"></div>
                    </fieldset>
                    <fieldset>
                        <legend class="form-label fs-6">Fasilitas</legend>
                        <div class="row row-cols-2 row-cols-md-3 g-2" id="pilihan-fasilitas"></div>
                        <div class="invalid-feedback d-none" data-error-untuk="fasilitas"></div>
                    </fieldset>
                </section>

                {{-- 4. Kanal kontak --}}
                <section class="card p-3 p-md-4 mb-4" aria-labelledby="h-kontak">
                    <h2 class="h5 fw-semibold mb-1" id="h-kontak">Kanal kontak</h2>
                    <p class="small text-body-secondary">
                        Tombol utama di halaman detail dipilih otomatis dengan urutan:
                        booking, website, WhatsApp, lalu telepon. Kanal lain tampil sebagai tombol sekunder.
                        Gedung publish wajib punya minimal satu dari empat kanal itu.
                    </p>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="url_booking" class="form-label">URL booking resmi</label>
                            <input type="url" class="form-control" id="url_booking" name="url_booking" maxlength="255" placeholder="https://">
                        </div>
                        <div class="col-md-6">
                            <label for="url_website" class="form-label">URL website resmi</label>
                            <input type="url" class="form-control" id="url_website" name="url_website" maxlength="255" placeholder="https://">
                        </div>
                        <div class="col-md-6">
                            <label for="kontak_wa" class="form-label">Nomor WhatsApp</label>
                            <input type="tel" class="form-control" id="kontak_wa" name="kontak_wa" maxlength="20" placeholder="0812-3456-7890">
                            <div class="form-text">Disimpan dengan format 62xxx.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="kontak_telepon" class="form-label">Nomor telepon</label>
                            <input type="tel" class="form-control" id="kontak_telepon" name="kontak_telepon" maxlength="20" placeholder="022-1234567">
                        </div>
                        <div class="col-md-6">
                            <label for="instagram" class="form-label">Instagram</label>
                            <div class="input-group">
                                <span class="input-group-text">@</span>
                                <input type="text" class="form-control" id="instagram" name="instagram" maxlength="60" placeholder="username">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label for="kontak_nama" class="form-label">Nama kontak pengelola</label>
                            <input type="text" class="form-control" id="kontak_nama" name="kontak_nama" maxlength="100">
                        </div>
                    </div>
                </section>

                {{-- 5. Foto --}}
                <section class="card p-3 p-md-4 mb-4" id="foto" aria-labelledby="h-foto">
                    <h2 class="h5 fw-semibold mb-1" id="h-foto">Foto</h2>
                    @if ($edit)
                        <p class="small text-body-secondary">
                            JPG, PNG, atau WEBP, maksimal 2 MB per foto. Foto cover tampil di kartu katalog.
                            Perubahan foto langsung tersimpan.
                        </p>
                        <div id="area-unggah" class="area-unggah-gi mb-3"
                             data-api="{{ url('/api/v1/admin/gedung/' . $gedung->id . '/gambar') }}"
                             data-api-gambar="{{ url('/api/v1/admin/gambar') }}">
                            <label for="input-gambar" class="btn btn-outline-primary mb-0">Pilih foto</label>
                            <input type="file" id="input-gambar" class="visually-hidden" multiple
                                   accept="image/jpeg,image/png,image/webp">
                            <span class="small text-body-secondary ms-2" id="status-unggah" aria-live="polite">atau seret foto ke sini</span>
                            <div class="progress mt-3 d-none" id="progres-unggah" role="progressbar" aria-label="Progres unggah foto">
                                <div class="progress-bar" style="width: 0%"></div>
                            </div>
                        </div>
                        <div class="invalid-feedback d-none" data-error-untuk="gambar"></div>
                        <ul class="list-unstyled row row-cols-2 row-cols-md-3 row-cols-xxl-4 g-3 mb-0" id="daftar-foto"></ul>
                        <p class="small text-body-secondary mb-0 d-none" id="foto-kosong">Belum ada foto.</p>
                    @else
                        <p class="small text-body-secondary mb-0">
                            Simpan gedung sebagai draft dulu. Setelah tersimpan, halaman ini berpindah ke mode edit dan foto bisa diunggah.
                        </p>
                    @endif
                </section>

                {{-- 6. Sumber data --}}
                <section class="card p-3 p-md-4 mb-4" aria-labelledby="h-sumber">
                    <h2 class="h5 fw-semibold mb-3" id="h-sumber">Sumber dan verifikasi data</h2>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="sumber_data" class="form-label">URL sumber data</label>
                            <input type="url" class="form-control" id="sumber_data" name="sumber_data" maxlength="255" placeholder="https://www.openstreetmap.org/way/...">
                        </div>
                        <div class="col-md-4">
                            <label for="sumber_id" class="form-label">ID sumber</label>
                            <input type="text" class="form-control" id="sumber_id" name="sumber_id" maxlength="50" placeholder="osm:way/123">
                        </div>
                        <div class="col-md-6">
                            <label for="terakhir_diverifikasi" class="form-label">Terakhir diverifikasi</label>
                            <div class="input-group">
                                <input type="date" class="form-control" id="terakhir_diverifikasi" name="terakhir_diverifikasi" max="{{ now()->toDateString() }}">
                                <button class="btn btn-outline-secondary" type="button" id="btn-hari-ini" data-hari-ini="{{ now()->toDateString() }}">Hari ini</button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            {{-- Status & simpan --}}
            <div class="col-xl-4">
                <div class="kolom-kontak-gi">
                    <section class="card p-3 p-md-4" aria-labelledby="h-status">
                        <h2 class="h5 fw-semibold mb-3" id="h-status">Status</h2>
                        <div class="d-flex gap-3 mb-2" role="radiogroup" aria-labelledby="h-status">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="status-draft" value="draft" checked>
                                <label class="form-check-label" for="status-draft">Draft</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="status" id="status-publish" value="publish" @unless ($edit) disabled @endunless>
                                <label class="form-check-label" for="status-publish">Publish</label>
                            </div>
                        </div>
                        <div class="invalid-feedback d-none" data-error-untuk="status"></div>

                        <p class="small text-body-secondary mb-2">Syarat publish:</p>
                        <ul class="list-unstyled small mb-3" id="syarat-publish">
                            <li data-syarat="foto">Minimal 1 foto</li>
                            <li data-syarat="jenis">Minimal 1 jenis acara</li>
                            <li data-syarat="kanal">Minimal 1 kanal kontak</li>
                        </ul>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary" id="btn-simpan">
                                <span class="spinner-border spinner-border-sm me-1 d-none" aria-hidden="true"></span>
                                {{ $edit ? 'Simpan perubahan' : 'Simpan gedung' }}
                            </button>
                            <a href="{{ route('admin.gedung.index') }}" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </form>

    @if ($edit)
        {{-- Konfirmasi hapus layanan --}}
        <div class="modal fade" id="modal-hapus-layanan" tabindex="-1" aria-labelledby="judul-hapus-layanan" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h6" id="judul-hapus-layanan">Hapus layanan?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body small"><strong id="nama-hapus-layanan"></strong> akan dihapus dari gedung ini.</div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-sm btn-danger" id="btn-hapus-layanan-ya">Hapus</button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Konfirmasi hapus foto --}}
        <div class="modal fade" id="modal-hapus-foto" tabindex="-1" aria-labelledby="judul-hapus-foto" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-sm">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h6" id="judul-hapus-foto">Hapus foto ini?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body small" id="isi-hapus-foto">Foto akan dihapus permanen.</div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-sm btn-danger" id="btn-hapus-foto-ya">Hapus</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/admin/gedung-form.js') }}" defer></script>
    @if ($edit)
        <script src="{{ asset('js/admin/layanan.js') }}" defer></script>
    @endif
@endpush
