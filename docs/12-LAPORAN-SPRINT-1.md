# 12 - Laporan Sprint 1: Katalog & Data

| | |
|---|---|
| Periode | 30 November - 6 Desember 2026 (diselesaikan 10 Desember 2026) |
| Branch | `feat/katalog` (dari `dev`) |
| Goal | Pengunjung bisa mencari dan memfilter gedung |
| Status | **Selesai**, kecuali S1-6 (kurasi data asli) yang digeser |
| Test | 62 lulus (sebelum sprint: 29) |

## 1. Status task

| ID | Task | Status | Catatan |
|---|---|---|---|
| S1-1 | Model + relasi + scope `filter()` | Selesai | Ditambah scope `urutkan()` |
| S1-2 | `GET /api/v1/gedung` + `GET /api/v1/master` + Resource + pagination | Selesai | Plus format error JSON seragam untuk `/api/*` |
| S1-3 | Layout publik + komponen card gedung | Selesai | Navbar menandai halaman aktif. Footer (atribusi OSM + disclaimer) sudah ada sejak Sprint 0 |
| S1-4 | Katalog: filter, AJAX, pagination, sync URL, loading & empty state | Selesai | Plus filter satuan harga (lihat bagian 3) |
| S1-5 | Seeder sementara dari sheet | Selesai | `KurasiGedungSeeder` + `GedungImportService` |
| S1-6 | Kurasi 15 gedung pertama + foto | **Digeser** | Disepakati memakai data dummy dulu. 0 dari 233 kandidat berstatus `lengkap` |
| S1-7 | Koleksi Postman endpoint publik | Selesai | `docs/postman/gedung-inn.postman_collection.json` |

## 2. Definition of Done

| Kriteria | Status |
|---|---|
| Filter kombinasi (kecamatan + kapasitas + harga) berjalan tanpa reload | Terpenuhi. Harga sekarang dipilih bersama satuannya |
| URL bisa dibagikan | Terpenuhi. Filter, sort, dan halaman tersimpan di URL. Back/forward browser ikut berfungsi |
| 15 gedung terverifikasi tampil di katalog | **Belum**. Katalog diuji dengan 20 gedung demo bernama fiktif (`DemoGedungSeeder`) |
| Ada test dan test hijau | Terpenuhi (62 test) |
| Tampilan dicek di 360 px dan 1366 px | Terpenuhi, ditambah 768 px. Tidak ada scroll horizontal |
| Tidak ada N+1 query di halaman daftar | Terpenuhi. Ada test yang memastikan jumlah query tetap walau jumlah gedung bertambah |
| Teks UI Bahasa Indonesia, tanpa em dash | Terpenuhi |

## 3. Perubahan spesifikasi

Disetujui saat sprint berlangsung. Dokumen terkait sudah diperbarui.

### 3.1 Harga difilter per satuan
**Masalah:** harga gedung punya satuan berbeda (jam, sesi, hari, paket). Membandingkan Rp800.000/jam dengan Rp130.000.000/paket menyesatkan, dan filter "harga maks 15 juta" meloloskan gedung Rp2 juta/jam yang sewa 8 jamnya Rp16 juta.

**Keputusan:**
- Param baru `satuan` (`jam`, `sesi`, `hari`, `paket`).
- `harga_min`/`harga_max` wajib bersama `satuan`. Tanpa satuan, API mengembalikan 422 "Pilih satuan harga terlebih dahulu."
- Sort harga tanpa filter satuan dikelompokkan per satuan (jam, sesi, hari, paket), lalu harga di dalam tiap kelompok. Gedung "by request" tetap paling akhir.
- UI: kotak harga nonaktif sampai satuan dipilih, labelnya mengikuti satuan ("Harga per jam (Rp)"), dan ada keterangan saat sort harga tanpa satuan.

**Dokumen yang diubah:** `02-SRS.md` (FR-03, FR-05), `04-API-SPEC.md`, `05-ARSITEKTUR.md`, `07-TEST-PLAN.md` (TC-05 diperbarui, TC-08a dan TC-08b baru).

### 3.2 Kolom `durasi_minimal` di data kurasi
**Masalah:** template import (`03-ERD.md`) punya kolom `durasi_minimal`, tapi `collect_osm.py` dan sheet kurasi tidak. Tanpa kolom ini semua gedung asli tercatat minimal sewa 1, sehingga estimasi (BR-01) dan "harga minimal sewa" di halaman bandingkan (FR-08) keliru.

**Keputusan:**
- Kolom ditambahkan ke `collect_osm.py` dan `09-PENGUMPULAN-DATA.md` (panduan pengisian + checklist).
- Rentang 1 s.d. 30 (batas durasi estimasi BR-01). Satuan `paket` dan gedung tanpa harga selalu 1.
- Kosong dianggap 1. Untuk gedung per jam, seeder memberi peringatan `[cek]`.

**Dokumen yang diubah:** `03-ERD.md`, `09-PENGUMPULAN-DATA.md`.

## 4. Hasil teknis

### API
| Endpoint | Keterangan |
|---|---|
| `GET /api/v1/gedung` | Hanya gedung `publish`. Param: `q`, `kategori` (slug), `kecamatan` (id), `jenis_acara` (slug), `satuan`, `harga_min`, `harga_max`, `kapasitas`, `fasilitas[]` (AND), `sort` (`terbaru`, `harga_asc`, `harga_desc`, `kapasitas_desc`), `page`, `per_page` (maks 24, default 12) |
| `GET /api/v1/master` | Kategori, kecamatan, jenis acara, fasilitas untuk dropdown |

Format error seragam `{success: false, message, errors?}` untuk 401, 404, 405, 422, 429 di `/api/*`.

### Halaman `/gedung`
- Sidebar filter (di layar < 992 px menjadi panel geser dengan tombol "Filter" + jumlah filter aktif).
- Kartu: foto cover, kategori, jumlah foto, kecamatan, kapasitas, keterangan sewa ("Minimal 4 jam", "1 sesi = 6 jam"), harga + satuan atau "By request".
- Pencarian dengan jeda 400 ms (tidak mengirim request per huruf). Request lama dibatalkan saat filter berubah.
- Parameter URL yang tidak valid dibuang. Jika server tetap menolak (422), filter itu diabaikan dan muncul toast peringatan (TC-08).

### Data
- `GedungImportService`: membaca CSV template, mencocokkan master berdasarkan nama, menormalisasi nomor (`0812...` menjadi `62812...`), harga (`Rp 15.000.000` menjadi `15000000`), dan username Instagram. Upsert berdasarkan `sumber_id`. Status `publish` hanya jika memenuhi BR-04, selain itu `draft` beserta alasannya.
- `KurasiGedungSeeder`: memakai service di atas untuk baris `status_kurasi` = `lengkap` / `tanpa_harga`. Foto opsional dari `scripts/data-collector/foto/`. Aman dijalankan ulang (tanggal verifikasi dan foto tidak tertimpa atau digandakan).
- S4-5 (import CSV di admin) tinggal menambahkan halaman upload, `ImportLog`, dan template unduhan di atas `GedungImportService`.

### Performa (NFR-01)
Diukur dengan 100 gedung publish (masing-masing 4 foto dan 5 fasilitas), rata-rata 10 request:

| Request | Waktu |
|---|---|
| Tanpa filter | 8,5 ms |
| `q` + `kapasitas` + sort harga | 9,1 ms |
| 2 fasilitas + jenis acara + harga | 13,5 ms |

Target NFR-01: < 500 ms.

## 5. Pengujian

| Kelompok | Test |
|---|---|
| `Api/GedungIndexTest` | TC-01 s.d. TC-08 di level API, filter satuan, sort berkelompok, wildcard pencarian, validasi, jumlah query tetap |
| `Api/MasterTest` | Isi master, 404 JSON untuk endpoint tidak dikenal |
| `KatalogPageTest` | Kerangka halaman, isi kartu lewat `.text()` (aman XSS), pushState/popstate |
| `Database/KurasiGedungSeederTest` | Filter status kurasi, normalisasi, draft tanpa foto, jalan ulang tanpa duplikat, tanggal verifikasi tidak tertimpa, aturan `durasi_minimal`, laporan baris gagal |

Pengecekan manual di browser: TC-01 s.d. TC-08, TC-08a, TC-08b di lebar 360, 768, dan 1366 px.

## 6. Cara mencoba

```powershell
git checkout feat/katalog
npm run build
php artisan migrate --seed                       # hanya jika database belum disiapkan
php artisan db:seed --class=DemoGedungSeeder     # hanya jika belum ada gedung demo
php artisan serve
```
Buka `http://127.0.0.1:8000/gedung`. Test: `php artisan test`.

Memasukkan data asli (setelah kurasi):
```powershell
php artisan migrate:fresh --seed                 # menghapus data demo
php artisan db:seed --class=KurasiGedungSeeder
```

## 7. Tindak lanjut

| Untuk | Hal | PIC |
|---|---|---|
| Kurasi | Tambahkan kolom `durasi_minimal` di Google Sheets (setelah `durasi_sesi_jam`) | Ja'far |
| Kurasi | Kerjakan S1-6 (15 gedung). Disarankan digabung dengan target S3-8 (30 gedung) | Semua |
| Sprint 2 (S2-2) | Tombol "Lihat Detail" sudah mengarah ke `/gedung/{slug}`, saat ini masih 404 | Rendra |
| Sprint 2 (S2-5) | Foto pertama yang diunggah otomatis menjadi cover. Katalog hanya menampilkan foto bertanda `is_cover` | Ja'far |
| Sprint 3 (S3-2) | Tombol "+ Bandingkan" di kartu belum dipasang. Template kartu ada di `resources/views/components/card-gedung.blade.php` | Rendra |

## 8. Catatan dan risiko

- **Seeder kurasi vs admin:** menjalankan ulang `KurasiGedungSeeder` bisa mengembalikan gedung yang sengaja di-draft admin menjadi `publish` (jika BR-04 terpenuhi). Gunakan seeder hanya sebelum admin mulai mengelola data. Setelah itu, pakai import CSV admin (S4-5).
- **Rate limit 60/menit** per IP untuk API publik. Pemakaian normal aman karena pencarian diberi jeda, tapi mengganti filter sangat cepat saat demo bisa memunculkan "Terlalu banyak permintaan".
- **Laravel 10** tetap dikunci. Tidak ada paket baru yang ditambahkan di sprint ini.
