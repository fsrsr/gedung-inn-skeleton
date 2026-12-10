# 14 - Laporan Sprint 3: Compare & Estimasi

| | |
|---|---|
| Periode | 14 - 20 Desember 2026 (dikerjakan 10 Desember 2026) |
| Branch | `feat/bandingkan-estimasi` (dari `feat/detail-admin`) |
| Goal | Fitur pembeda utama jalan: bandingkan 3 gedung, estimasi biaya, WA berisi estimasi |
| Status | **Selesai** untuk semua task kode. S3-8 (kurasi data) adalah pekerjaan tim |
| Test | 181 lulus (sebelum sprint: 132), stabil 3x berturut-turut setelah evaluasi |

## 1. Status task

| ID | Task | Status | Catatan |
|---|---|---|---|
| S3-1 | `GET /api/v1/bandingkan` | Selesai | Sorotan nilai terbaik dihitung server (`BandingkanService`). Mengembalikan `tidak_tersedia` |
| S3-2 | Tombol "+ Bandingkan" + floating bar | Selesai | Di kartu katalog dan halaman detail. Badge jumlah di navbar. Sinkron antar tab |
| S3-3 | Halaman bandingkan | Selesai | Empty state, sorotan, centang/silang fasilitas, tombol kontak utama per gedung, geser horizontal di HP dengan kolom label tetap |
| S3-4 | `EstimasiService` + `WhatsappMessageService` + `POST /api/v1/estimasi` + unit test | Selesai | Semua test wajib `CLAUDE.md` untuk estimasi dan pesan WA |
| S3-5 | Widget estimasi di detail | Selesai | WA diganti `whatsapp_url` setelah estimasi; `window.sudahEstimasi` disiapkan untuk S4-2 |
| S3-6 | CRUD layanan tambahan per gedung | Selesai | Di form edit gedung. Per jam hanya untuk satuan jam/sesi (TC-60) |
| S3-7 | CRUD master (kategori, jenis acara, fasilitas) | Selesai | Halaman `/admin/master` dengan tab. Kecamatan tetap |
| S3-8 | Kurasi sampai 30 gedung | **Tim** | Pekerjaan data di Google Sheets, bukan kode. Lihat bagian 7 |

## 2. Definition of Done

| Kriteria | Status |
|---|---|
| Estimasi untuk satuan jam, sesi, hari, paket sesuai BR-01 dan lolos unit test | Terpenuhi (`Unit/EstimasiServiceTest`, 15 test) |
| Pesan WA berisi total estimasi | Terpenuhi. Pesan disusun server dari hasil yang sama dengan di layar (TC-35). Dicek di browser |
| Ada test dan test hijau | Terpenuhi (180 test) |
| Tampilan dicek di 360 px dan 1366 px | Terpenuhi: detail + widget, katalog + floating bar, halaman bandingkan, form layanan, master data |
| Tidak ada N+1 query | Terpenuhi. `GET /bandingkan` maks 7 query (ada test) |
| Teks UI Bahasa Indonesia, tanpa em dash | Terpenuhi |

## 3. Keputusan teknis

### 3.1 Estimasi
- Rumus hanya di `EstimasiService`. Frontend tidak menghitung apa pun; ada test yang memastikan `estimasi.js` tidak mengalikan harga.
- Hitungan pertama lewat tombol "Hitung estimasi". Setelah itu dihitung ulang otomatis saat input berubah (jeda 500 ms, request lama dibatalkan). Alasan: sebelum pengguna mengisi apa pun, tombol WA harus tetap berisi pesan awal (TC-34).
- Paket selalu durasi 1 (input durasi disembunyikan). Layanan `per_jam` pada satuan sesi = durasi x `durasi_sesi_jam`.
- Tamu melebihi kapasitas tidak ditolak, hanya diberi peringatan (FR-11).
- Ditolak 422: harga NULL, durasi di bawah `durasi_minimal` ("Minimal sewa 4 jam."), durasi > 30, tamu di luar 1 s.d. 10.000, qty di luar 1 s.d. 1.000, layanan bukan milik gedung, gedung draft, tanggal rencana sebelum hari ini.
- Throttle 30/menit per IP (limiter `estimasi`).
- Jika estimasi gagal setelah sebelumnya berhasil, link WA dikembalikan ke pesan awal supaya angka di WA tidak berbeda dengan di layar.

### 3.2 Bandingkan
- Daftar disimpan di localStorage (`gi-bandingkan`), maks 3. URL cover dari localStorage hanya dipakai jika http(s) atau path relatif.
- Sorotan (BR-05): harga minimal sewa terendah hanya antar gedung **dengan satuan yang sama** dan minimal 2 gedung; kapasitas terbesar; fasilitas terbanyak. Nilai seri disorot semua; jika semua sama tidak ada sorotan. Gedung "by request" tidak ikut sorotan harga.
- Baris fasilitas = gabungan fasilitas gedung yang dibandingkan (bukan seluruh master).
- Di HP (< 768 px) floating bar diringkas (jumlah + tombol), slot gedung hanya di layar lebar.

### 3.3 Admin
- Layanan tambahan dikelola di form edit gedung, langsung tersimpan (terpisah dari tombol "Simpan perubahan"). Pilihan per jam dinonaktifkan sesuai satuan harga yang **tersimpan**.
- Master: slug kategori/jenis acara ikut berganti saat nama diubah (link katalog lama dengan slug lama akan diabaikan dengan toast, perilaku Sprint 1). Nama unik. Pemakaian dihitung termasuk gedung yang sudah di-soft delete (relasi database RESTRICT).

### 3.4 Lain-lain
- Helper `App\Support\Format::rupiah()` dan `tanggalPendek()` ("14 Mar 2027").
- Kolom kontak + estimasi di detail tetap sticky, tapi dibatasi setinggi layar dengan scroll internal supaya total selalu bisa dilihat.
- `docs/04-API-SPEC.md` ditambah bentuk respons `GET /bandingkan` dan aturan `qty`/`tanggal_rencana`.

## 4. Pengujian

| Kelompok | Test |
|---|---|
| `Unit/EstimasiServiceTest` | Satuan jam, sesi (TC-17), hari, paket; layanan per_acara, per_jam (jam & sesi), per_orang (TC-18), per_unit; contoh API spec Rp32.700.000; per_jam di satuan hari ditolak; durasi < minimal (TC-21) dan > 30; harga NULL; tamu > kapasitas (TC-19); batas tamu & qty; layanan bukan milik gedung / ganda |
| `Unit/WhatsappMessageServiceTest` | Pesan dengan estimasi persis seperti contoh API spec (TC-35), tanpa tanggal & tanpa layanan |
| `Unit/BandingkanServiceTest` | TC-22, harga per satuan, nilai seri, satu gedung, harga minimal sewa |
| `Api/EstimasiTest` | TC-17 s.d. TC-21, TC-35 lewat endpoint, by request/draft/layanan gedung lain, tanggal lampau, throttle 30/menit |
| `Api/BandingkanTest` | TC-22, urutan, `tidak_tersedia`, validasi maks 3, jumlah query |
| `Admin/LayananTest` | CRUD, TC-60 (hari, paket, by request), ubah ke per jam, nama ganda, 401 |
| `Admin/MasterTest` | Daftar + jumlah gedung, slug ikut nama, unik, TC-64 (termasuk gedung soft delete), hapus yang tidak dipakai, kecamatan tidak bisa dikelola |
| `BandingkanEstimasiPageTest` | Kerangka halaman, floating bar, halaman master hanya admin, JS tidak menghitung total dan aman XSS |

**TC-71 (tanpa token CSRF = 419)** tidak bisa diuji di PHPUnit karena Laravel mematikan `VerifyCsrfToken` saat test. Dicek manual dengan curl ke server lokal: `POST /api/v1/estimasi` dari domain sendiri tanpa token = 419, dengan token = 200.

Pengecekan manual di browser:
- 1366 px: widget estimasi (sesi + 4 jenis layanan, tombol minus nonaktif di batas, hitung ulang otomatis, WA berisi total yang sama), tambah 3 gedung + gedung ke-4 ditolak (TC-13, TC-14), reload (TC-15), tabel bandingkan + sorotan (TC-22), gedung di-draft otomatis hilang dari daftar (BR-05), hapus kolom sampai empty state, CRUD layanan + TC-60, CRUD master + TC-64.
- 360 px: tabel bandingkan digeser dengan kolom label tetap (TC-16), floating bar ringkas, form layanan, tidak ada scroll horizontal halaman.

Koleksi Postman: folder baru "Bandingkan & Estimasi" (5 request) dan 9 request admin (layanan, master).

## 5. Cara mencoba

```powershell
git checkout feat/bandingkan-estimasi
npm run build
php artisan serve
```
- Katalog `http://127.0.0.1:8000/gedung`: tekan "+ Bandingkan" di 2 atau 3 kartu, lalu "Bandingkan sekarang".
- Detail gedung: isi widget "Estimasi biaya", tekan "Hitung estimasi", lalu periksa link tombol WhatsApp.
- Admin: `/admin/gedung/{id}/edit` bagian "Layanan tambahan", dan menu "Master data".
- Test: `php artisan test`.

Tidak ada migration, paket, atau konfigurasi `.env` baru.

## 6. Skenario demo yang sudah bisa dijalankan
Dari `06-SPRINT-PLAN.md`: langkah 1 (filter), 2 (detail + sumber + verifikasi), 3 (estimasi dengan 2 layanan), 4 (WA berisi estimasi), 5 (tombol utama booking), 6 (bandingkan 3 gedung). Langkah 7 dan 8 (statistik klik, import CSV) menunggu Sprint 4.

## 7. Tindak lanjut

| Untuk | Hal | PIC |
|---|---|---|
| Git | Merge berurutan: `feat/katalog`, `feat/detail-admin`, lalu `feat/bandingkan-estimasi` ke `dev` | Faishal |
| S3-8 | Kurasi sampai 30 gedung (termasuk kolom `durasi_minimal`), lalu `php artisan db:seed --class=KurasiGedungSeeder` sebelum admin mulai mengelola data. Layanan tambahan belum ada di template CSV, jadi diisi lewat form admin | Semua |
| Sprint 4 (S4-2) | `kontak.js`: semua tombol kontak (detail dan bandingkan) punya `.btn-kontak`, `data-kanal`, `data-gedung`. Pakai `window.sudahEstimasi` untuk `dengan_estimasi` | Rendra |
| Sprint 4 (S4-1) | Throttle klik 30/menit bisa meniru limiter `estimasi` di `RouteServiceProvider` | Faishal |
| Sprint 5 (S5-1) | Tambah menu Dashboard, Statistik, Impor CSV di `$menu` pada `layouts/admin.blade.php` | Ja'far |

## 8. Catatan dan risiko

- **Rate limit API publik 60/menit** tetap berlaku bersama limit estimasi 30/menit. Saat demo, mengubah input estimasi sangat cepat masih aman karena ada jeda 500 ms dan request lama dibatalkan.
- **Daftar bandingkan per browser** (localStorage). Tidak ikut pindah perangkat; ini sesuai FR-07.
- **Slug master berubah saat nama diubah**: link katalog yang sudah dibagikan dengan slug lama akan kehilangan filter itu (dengan toast peringatan).
- **Laravel 10** tetap dikunci. Tidak ada paket baru.

## 9. Evaluasi setelah sprint

Dilakukan setelah commit utama Sprint 3: cek ulang tampilan yang belum diuji dan peninjauan kode.

| # | Temuan | Dampak | Status |
|---|---|---|---|
| 1 | Tombol "Lihat Detail" dan "+ Bandingkan" di kartu katalog patah 2 baris pada grid 3 kolom (1366 px) | Tampilan kartu berantakan di layar laptop | **Diperbaiki**: teks tombol tidak patah; jika kartu sempit tombol turun ke baris baru. Dicek di 360, 768, 1366 px |
| 2 | Floating bar menambah baris saran saat baru 1 gedung dipilih | Bar lebih tinggi di HP, teks tertutup tepi layar | **Diperbaiki**: saran digabung ke teks jumlah ("1 gedung dipilih, pilih 1 lagi") |
| 3 | Login ulang di browser yang session-nya masih menyimpan data admin lain (akun dihapus atau password diganti lewat `ADMIN_PASSWORD` + seeder, tanpa logout) membuat request API admin pertama 401 dan admin terlempar ke halaman login | Admin harus login dua kali. Bug sejak Sprint 2 | **Diperbaiki** di `AuthController::login()`: hash password lama di session dibuang. Direproduksi dan diverifikasi dengan curl ke server lokal (sebelum: 401, sesudah: 200). Test regresi `test_login_membuang_hash_password_user_sebelumnya_di_session` (gagal tanpa perbaikan, lulus dengan perbaikan) |
| 4 | Tab master data tidak berpindah saat hanya hash URL yang berubah (`#jenis-acara`, tombol back) | Link langsung ke tab tidak jalan jika halaman sudah terbuka | **Diperbaiki**: listener `hashchange` |
| 5 | `DemoGedungSeederTest::jalankan_ulang...` gagal di suite penuh setelah jumlah test bertambah, lulus jika dijalankan sendiri | Test flaky; bisa membuat anggota tim mengira ada bug | **Diperbaiki** di `DemoGedungSeeder`. Penyebab (dibuktikan dengan instrumentasi): garbage collector PHP berjalan di tengah seeding pada titik yang bergantung pada riwayat memori proses, dan destructor yang dipanggil ikut memakai PRNG global sehingga urutan angka acak bergeser. Seeder kini mematikan GC selama seeding dan memakai instance Faker sendiri. Hasil seeder diverifikasi **identik** dengan data demo yang sudah ada di database dev (tidak ada data tim yang berubah) |

Hal yang dicek dan tidak bermasalah: widget estimasi gedung paket di 360 px, gedung "by request" tanpa widget (TC-12), halaman master di 360 px, tidak ada em dash di teks UI.

Catatan untuk tim: test yang hanya gagal di suite penuh hampir selalu berarti ada state yang terbawa antar test. Jalankan `php artisan test` (bukan hanya `--filter`) sebelum commit.
