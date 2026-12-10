# 15 - Laporan Sprint 4: Klik, Statistik, Import

| | |
|---|---|
| Periode | 21 - 27 Desember 2026 (dikerjakan 11 Desember 2026) |
| Branch | `feat/klik-statistik-import` (dari `feat/bandingkan-estimasi`) |
| Goal | Alur pengalihan tercatat, data lengkap |
| Status | **Selesai** untuk semua task kode. S4-7 (kurasi 40 gedung + import final) adalah pekerjaan tim |
| Test | 208 lulus (sebelum sprint: 181), stabil 3x berturut-turut setelah evaluasi |

## 1. Status task

| ID | Task | Status | Catatan |
|---|---|---|---|
| S4-1 | `POST /api/v1/klik` + throttle + validasi kanal | Selesai | 204 No Content. Throttle 30/menit per IP (limiter `klik`). Kanal harus dimiliki gedung, gedung harus publish |
| S4-2 | `kontak.js`: sendBeacon + flag `dengan_estimasi` | Selesai | Dimuat di semua halaman publik. Menangkap klik biasa dan klik tengah (buka di tab baru). Cadangan `fetch` keepalive jika sendBeacon tidak ada |
| S4-3 | `StatistikKlikService` + `GET /admin/statistik-klik` | Selesai | Semua agregasi di database (GROUP BY). Filter `dari`, `sampai`, `gedung_id` |
| S4-4 | Halaman statistik admin | Selesai | `/admin/statistik`: ringkasan, rincian per kanal, tabel per gedung, rentang cepat 7/30/90 hari, filter per gedung, filter tersimpan di URL |
| S4-5 | `GedungImportService` + halaman import + laporan baris gagal + template | Selesai | `/admin/import`. Service import Sprint 1 dipakai ulang dengan mode admin |
| S4-6 | `KlikKontakFactory` untuk data demo | Selesai | Plus `DemoKlikSeeder` (300 klik, 30 hari terakhir) |
| S4-7 | Kurasi sampai 40 gedung, import final | **Tim** | Pekerjaan data. Lihat bagian 7 |

## 2. Definition of Done

| Kriteria | Status |
|---|---|
| Klik tercatat tanpa menghambat pengalihan | Terpenuhi. `kontak.js` tidak memakai `preventDefault`; link `target="_blank"` tetap terbuka walau pencatatan gagal (dicek di browser) |
| Statistik sesuai data | Terpenuhi. TC-69 diuji dengan klik di batas awal/akhir rentang dan di luar rentang |
| Import 40 baris sukses | Terpenuhi untuk file uji 40 baris (TC-65). Import data asli menunggu S4-7 |
| Import ulang tidak membuat duplikat | Terpenuhi (TC-66) |
| Ada test dan test hijau | Terpenuhi (208 test) |
| Tampilan dicek di 360 px dan 1366 px | Terpenuhi: halaman statistik, halaman import + hasil, tombol kontak detail dan bandingkan |
| Tidak ada N+1 query | Terpenuhi. Statistik: 5 query tetap berapa pun jumlah gedungnya (ada test) |
| Teks UI Bahasa Indonesia, tanpa em dash | Terpenuhi |

## 3. Keputusan teknis

### 3.1 Pencatatan klik (BR-03)
- Yang disimpan hanya `gedung_id`, `kanal`, `dengan_estimasi`, `created_at`. Tidak ada IP atau user agent (TC-41 diuji dengan daftar kolom tabel).
- Klik ke kanal yang **tidak dimiliki** gedung ditolak 422, supaya statistik tidak bisa diisi klik palsu. Daftar kanal yang dimiliki gedung ada di `KanalKontakService::tersedia()`.
- `dengan_estimasi` = 1 jika pengguna sudah menghitung estimasi di halaman detail (`window.sudahEstimasi`). Di halaman bandingkan selalu 0.
- Token CSRF dikirim di field `_token` FormData (Sanctum stateful memeriksa CSRF untuk request dari domain sendiri).

### 3.2 Statistik
- Default 30 hari terakhir. Rentang inklusif di kedua ujung, maksimal 366 hari, zona waktu Asia/Jakarta.
- Klik gedung yang sudah dihapus tetap dihitung dan diberi label "Dihapus". Gedung draft diberi label "Draft".
- `harian` diisi lengkap (hari tanpa klik = 0), sudah siap untuk grafik Chart.js di S5-2.
- Export CSV statistik (FR-30, Could) tidak dikerjakan; ada di backlog setelah MVP.

### 3.3 Import CSV
- Gedung baru selalu **draft**; gedung yang diperbarui **mempertahankan status** (docs/03-ERD.md bagian 4). Pengecualian: gedung publish yang setelah diperbarui tidak lagi memenuhi BR-04 (misalnya semua kanal kontak dikosongkan) diturunkan ke draft dan dilaporkan di "Perlu dicek", supaya katalog tidak pernah berisi gedung yang melanggar BR-04.
- `KurasiGedungSeeder` (Sprint 1) tetap memakai aturan lamanya (publish otomatis jika lengkap). Perbedaan ini lewat opsi `status_otomatis` di `GedungImportService`.
- Tanpa `sumber_id`, gedung dicocokkan dengan nama yang sama persis (perilaku Sprint 1), supaya import ulang file tanpa `sumber_id` tidak menggandakan gedung. ERD hanya menyebut `sumber_id`; ini perluasan yang aman.
- Gedung yang sama muncul dua kali di satu file: baris kedua gagal dengan pesan "Gedung yang sama sudah ada di baris N file ini."
- File ditolak seluruhnya jika bukan CSV (ekstensi `.csv` **dan** isi berupa teks), kosong, lebih dari 1.000 baris, atau header tidak punya kolom wajib.
- CSV dari Excel berbahasa Indonesia (pemisah titik koma) dan file berkodekan Windows-1252 dibaca dengan benar.
- Kolom `foto` diabaikan; foto ditambahkan lewat form edit gedung.
- Setiap import dicatat di `import_logs` (admin, nama file, jumlah, detail error). Belum ada halaman riwayat.
- Template diunduh dari `GET /api/v1/admin/import/template` (BOM UTF-8 supaya Excel membaca huruf dengan benar). Contoh barisnya bernama fiktif dan lolos import (ada test).

### 3.4 Menu admin
Menu: Kelola gedung, Impor CSV, Statistik kontak, Master data. Dashboard ditambahkan di Sprint 5 (S5-1).

## 4. Pengujian

| Kelompok | Test |
|---|---|
| `Api/KlikTest` | TC-37 (bentuk FormData sendBeacon), TC-40, kanal yang tidak dimiliki gedung, gedung draft/terhapus/tidak ada, TC-39 (ke-31 = 429), TC-41 |
| `Admin/StatistikKlikTest` | 401 tanpa login, TC-69 (batas rentang, urutan, per kanal, persen estimasi, harian), filter gedung, default 30 hari, gedung terhapus, periode kosong, validasi tanggal, jumlah query tetap |
| `Admin/ImportTest` | 401, template bisa diunduh dan diimport, TC-65 (40 baris draft + import_logs), TC-66 (tanpa duplikat, status publish dipertahankan), turun ke draft, TC-67 (nomor baris + alasan), TC-68 (gambar, gambar yang diganti nama `.csv`, tanpa file), header salah/file kosong, CSV titik koma + gedung ganda, cocok nama + kolom foto diabaikan |
| `Unit/KanalKontakServiceTest` | `tersedia()` |
| `KlikStatistikImportPageTest` | Halaman statistik dan import hanya admin, menu, `kontak.js` dimuat dan tidak memakai `preventDefault`, `DemoKlikSeeder` hanya ke kanal yang dimiliki dan tidak menumpuk |

Test import memakai file sementara asli, bukan `UploadedFile::fake()`, karena `fake()` menebak MIME dari nama file sehingga gambar yang diganti nama `.csv` akan lolos di test padahal ditolak di server sungguhan.

**CSRF pada `POST /klik`** tidak bisa diuji di PHPUnit (Laravel mematikan `VerifyCsrfToken` saat test). Dicek dengan curl ke server lokal: dari domain sendiri tanpa `_token` = 419, dengan `_token` = 204.

Pengecekan manual di browser (1366 px dan 360 px):
- Detail: klik "Booking di situs resmi" sebelum estimasi tercatat `dengan_estimasi = 0`; hitung estimasi lalu klik WhatsApp tercatat `1` dan tab WA berisi total estimasi; klik tengah Instagram tercatat. Semua tab tujuan tetap terbuka.
- Bandingkan: klik tombol kontak gedung kedua tercatat dengan `gedung_id` yang benar.
- Statistik: 300 klik demo, rentang cepat, filter per gedung (URL ikut berubah), tanggal terbalik menampilkan pesan, tidak ada scroll horizontal di 360 px.
- Import: tanpa file, file 3 baris (2 valid, 1 salah dengan 2 alasan, 1 peringatan durasi minimal), unduh template.

Koleksi Postman: folder baru "Klik kontak" (2 request) dan 5 request admin (statistik, template, import). Variabel baru `gedung_id_klik`.

## 5. Cara mencoba

```powershell
git checkout feat/klik-statistik-import
npm run build
php artisan db:seed --class=DemoKlikSeeder   # opsional: 300 klik demo, butuh gedung publish
php artisan serve
```
- Detail gedung: klik tombol kontak, lalu lihat `/admin/statistik`.
- Admin: menu "Impor CSV", unduh template, ubah, lalu unggah.
- Test: `php artisan test`.

Tidak ada migration, paket, atau konfigurasi `.env` baru (tabel `klik_kontak` dan `import_logs` sudah dibuat di Sprint 0).

## 6. Skenario demo yang sudah bisa dijalankan
Semua langkah 1 s.d. 8 di `06-SPRINT-PLAN.md`. Langkah 7 (klik tadi muncul di statistik): pilih rentang "7 hari" lalu nama gedungnya. Langkah 8 (CSV dengan 1 baris salah + 1 baris update): siapkan file dari template, ubah harga satu gedung yang `sumber_id`-nya sudah ada, dan salah ketik nama kecamatan di baris lain.

## 7. Tindak lanjut

| Untuk | Hal | PIC |
|---|---|---|
| Git | Merge berurutan: `feat/katalog`, `feat/detail-admin`, `feat/bandingkan-estimasi`, lalu `feat/klik-statistik-import` ke `dev` | Faishal |
| S4-7 | Kurasi sampai 40 gedung, ekspor sheet ke CSV sesuai template, import lewat `/admin/import`. Gedung masuk sebagai draft: tambah foto di form edit, lalu publish | Semua |
| Data demo | **Hapus klik demo sebelum hosting publik**: `DELETE FROM klik_kontak;` atau `php artisan migrate:fresh --seed` | Faishal |
| Sprint 5 (S5-1) | Dashboard: klik 7 hari dan top 5 gedung bisa memanggil `StatistikKlikService::hitung()` | Ja'far |
| Sprint 5 (S5-2) | Grafik 30 hari: pakai `data.harian` dari `GET /admin/statistik-klik` | Ja'far |

## 8. Catatan dan risiko

- **Pengecekan CSRF** pada `POST /klik` membuat klik dari halaman yang terbuka sangat lama (token kedaluwarsa, 419) tidak tercatat. Pengalihan tetap jalan; hanya satu klik yang hilang. Ini sesuai BR-03.
- **Ad blocker** sebagian memblokir `sendBeacon`. Klik dari pengunjung seperti itu tidak tercatat; statistik adalah angka minimal, bukan angka pasti.
- **Ukuran unggahan**: batas 2 MB dari aplikasi. `upload_max_filesize` bawaan XAMPP (40 MB) lebih besar, jadi tidak perlu diubah.
- **Laravel 10** tetap dikunci. Tidak ada paket baru.

## 9. Evaluasi setelah sprint

Dilakukan setelah semua task selesai: uji di browser, uji CSRF dengan curl, dan peninjauan ulang diff.

| # | Temuan | Dampak | Status |
|---|---|---|---|
| 1 | Kolom "Setelah estimasi" per gedung selalu bernilai 1. Alias `SUM(dengan_estimasi) as dengan_estimasi` ikut di-cast boolean oleh model `KlikKontak` | Angka per gedung salah | **Diperbaiki**: alias diganti `jumlah_estimasi`. Ditangkap test TC-69 |
| 2 | Test TC-68 awalnya memakai `UploadedFile::fake()`, yang menebak MIME dari nama file | Test bisa lulus walau validasi isi file rusak | **Diperbaiki**: test memakai file sementara asli. Gambar yang diganti nama `.csv` terbukti ditolak |
| 3 | Di 1366 px nama gedung di tabel statistik patah 3 baris karena tabel berbagi lebar dengan kartu kanal | Tabel sulit dibaca | **Diperbaiki**: rincian kanal jadi satu baris penuh di atas, tabel lebar penuh, kolom nama punya lebar minimum |
| 4 | Tombol "Unduh template CSV" dan "Lihat daftar gedung" melebar selebar kartu | Tampilan tidak rapi | **Diperbaiki** |
| 5 | Di HP kartu aturan import tampil sebelum form unggah | Aksi utama tertutup di bawah | **Diperbaiki**: form unggah selalu pertama |
| 6 | Tanggal terbalik di halaman statistik baru ditolak setelah request ke server | Request 422 yang tidak perlu | **Diperbaiki**: dicek dulu di browser (server tetap memvalidasi) |

Data uji di database dev (3 gedung import, 1 akun admin sementara, klik uji) sudah dihapus. Database dev kembali ke 20 gedung (17 publish) dan 1 admin, ditambah 300 klik demo dari `DemoKlikSeeder`.
