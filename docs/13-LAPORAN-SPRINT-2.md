# 13 - Laporan Sprint 2: Detail & Admin Dasar

| | |
|---|---|
| Periode | 7 - 13 Desember 2026 (diselesaikan 10 Desember 2026) |
| Branch | `feat/detail-admin` (dari `feat/katalog`, karena Sprint 1 belum di-merge ke `dev`) |
| Goal | Halaman detail lengkap dengan tombol kontak, admin bisa login dan mengelola gedung |
| Status | **Selesai** |
| Test | 132 lulus (sebelum sprint: 62) |

## 1. Status task

| ID | Task | Status | Catatan |
|---|---|---|---|
| S2-1 | `GET /api/v1/gedung/{slug}` + `KanalKontakService` + unit test | Selesai | Plus `WhatsappMessageService` versi tanpa estimasi (TC-34). Versi dengan estimasi di S3-4 |
| S2-2 | Halaman detail | Selesai | Galeri + modal, peta embed OSM (tanpa paket baru), halaman 404. Slot estimasi `#slot-estimasi` disiapkan untuk S3-5 |
| S2-3 | Login/logout admin + rate limit + Sanctum stateful | Selesai | Route `/login`, `/logout`. `/admin` sementara diarahkan ke `/admin/gedung` sampai dashboard (S5-1) |
| S2-4 | Layout admin + CRUD gedung | Selesai | Layout mengikuti prototype (sidebar putih). Termasuk tandai terverifikasi (FR-26) |
| S2-5 | Upload multi foto, cover, urutan, hapus | Selesai | Lihat aturan foto di bagian 3 |
| S2-6 | Form Request + pesan Bahasa Indonesia | Selesai | Ditambah `lang/id/validation.php` dan `lang/id/auth.php` sebagai cadangan global |

## 2. Definition of Done

| Kriteria | Status |
|---|---|
| Admin menambah gedung + foto + kanal kontak | Terpenuhi (diuji di browser dan feature test) |
| Gedung tampil di katalog setelah `publish` | Terpenuhi. Publish ditolak jika belum ada foto, jenis acara, atau kanal kontak (BR-04, TC-57) |
| Tombol utama sesuai prioritas | Terpenuhi. Disusun server, frontend hanya menampilkan (TC-30 s.d. TC-33) |
| Ada test dan test hijau | Terpenuhi (132 test) |
| Tampilan dicek di 360 px dan 1366 px | Terpenuhi: detail, login, tabel admin, form admin. Tidak ada scroll horizontal |
| Tidak ada N+1 query di halaman daftar | Terpenuhi. Test jumlah query tetap untuk tabel admin dan detail (maks 7 query) |
| Teks UI Bahasa Indonesia, tanpa em dash | Terpenuhi |

## 3. Keputusan teknis

### 3.1 Endpoint dan halaman
| Endpoint | Keterangan |
|---|---|
| `GET /api/v1/gedung/{slug}` | Hanya gedung `publish`. Draft, terhapus, atau slug tidak ada: 404 JSON |
| `GET/POST /api/v1/admin/gedung`, `GET/PUT/DELETE /api/v1/admin/gedung/{id}` | Daftar (termasuk draft, `q`, `status`, `kategori_id`) dan CRUD. Hapus = soft delete |
| `PATCH /api/v1/admin/gedung/{id}/verifikasi` | `terakhir_diverifikasi` = hari ini |
| `POST /api/v1/admin/gedung/{id}/gambar` | Multipart `gambar[]`, maks 10 per unggah, 20 per gedung |
| `PATCH /api/v1/admin/gambar/{id}` | `{ urutan }` (posisi baru, mulai 0) dan/atau `{ is_cover: true }` |
| `DELETE /api/v1/admin/gambar/{id}` | Hapus foto + file |

Halaman: `/gedung/{slug}`, `/login`, `/admin/gedung`, `/admin/gedung/tambah`, `/admin/gedung/{id}/edit`.

### 3.2 Aturan foto
- JPG, PNG, WEBP, maks 2 MB. Isi file diperiksa dengan `finfo` (file teks berekstensi `.jpg` ditolak). Nama file acak.
- Satu kali unggah bersifat atomik: jika satu file ditolak, tidak ada yang tersimpan. Pesan error menyebut nama file.
- Foto pertama gedung otomatis menjadi cover. Jika cover dihapus, foto terdepan berikutnya menjadi cover.
- Menghapus foto terakhir gedung `publish` mengembalikan gedung ke `draft` (menjaga BR-04). Admin diberi peringatan sebelum dan sesudah.

### 3.3 Form gedung
- Gedung baru selalu disimpan sebagai draft dulu (foto baru bisa diunggah setelah gedung ada), lalu halaman pindah ke mode edit.
- Harga kosong = "by request": satuan, durasi sesi, dan durasi minimal dikosongkan/di-set 1. Satuan `paket` selalu durasi minimal 1.
- Nama diganti: slug ikut berganti (tetap unik).
- Satuan tidak bisa diganti ke `hari`/`paket` jika gedung punya layanan `per_jam` (BR-01).
- Normalisasi nomor (`0812-...` menjadi `62812...`) dan Instagram dipindah ke `App\Support\Normalisasi`, dipakai bersama `GedungImportService`. Cek BR-04 pindah ke `Gedung::alasanBelumPublish()`.

### 3.4 Login
- Gagal 5 kali dalam 1 menit untuk email + IP yang sama: percobaan berikutnya ditolak 429 selama sisa menit itu. IP hanya dipakai di cache.
- Sesi habis saat memakai halaman admin (401/419): muncul pesan lalu diarahkan ke `/login`.

## 4. Pengujian

| Kelompok | Test |
|---|---|
| `Unit/KanalKontakServiceTest` | TC-30 s.d. TC-33, Instagram selalu sekunder, hanya Instagram, tanpa kanal, link WA pengganti, semua URL aman |
| `Unit/WhatsappMessageServiceTest` | TC-34, encode karakter khusus, tanpa nomor WA |
| `Unit/NormalisasiTest` | TC-59, Instagram, angka rupiah |
| `Api/GedungShowTest` | TC-10, TC-11, TC-12, draft/terhapus 404, kontak sesuai prioritas, jumlah query |
| `DetailPageTest` | Kerangka halaman, escape nama, 404 rapi, `detail.js` aman XSS dan tidak menghitung prioritas sendiri |
| `Admin/AuthTest` | TC-50 s.d. TC-54, pesan validasi, reset hitungan gagal, session web berlaku di API admin, logout |
| `Admin/GedungCrudTest` | TC-55 s.d. TC-59, publish BR-04, by request, paket, master tidak ada, `sumber_id` unik, slug, layanan per jam, soft delete, verifikasi, filter, N+1 |
| `Admin/GambarTest` | Unggah, urutan, cover, tipe & ukuran, maks per gedung, hapus cover, foto terakhir jadi draft, file bersama tidak terhapus |

Koleksi Postman (`docs/postman/gedung-inn.postman_collection.json`) ditambah folder "Admin (login dulu)" (17 request, sukses dan gagal) dan detail gedung publik. Script folder otomatis mengirim `X-XSRF-TOKEN` dan `Referer`. Alurnya (cookie CSRF, login, CRUD, foto, logout) sudah dicoba dari luar browser dengan curl: semua kode status sesuai.

Pengecekan manual di browser (1366 dan 360 px): detail gedung (booking dan by request), galeri modal, peta, `target`/`rel` link (TC-36), login, tabel admin, alur tambah gedung salah lalu benar, unggah foto (termasuk file palsu), ganti cover, publish, gedung muncul di katalog.

## 5. Cara mencoba

```powershell
git checkout feat/detail-admin
npm run build
php artisan storage:link                         # jika belum
php artisan db:seed --class=DemoGedungSeeder     # jika belum ada gedung demo
php artisan serve
```
- Detail: buka katalog `http://127.0.0.1:8000/gedung` lalu "Lihat Detail".
- Admin: `http://127.0.0.1:8000/login` dengan akun dari `ADMIN_EMAIL`/`ADMIN_PASSWORD` di `.env` (`php artisan db:seed --class=AdminSeeder` jika belum ada).
- Test: `php artisan test`.

## 6. Tindak lanjut

| Untuk | Hal | PIC |
|---|---|---|
| Git | Merge `feat/katalog` ke `dev` dulu, baru `feat/detail-admin` | Faishal |
| Sprint 3 (S3-4) | Tambah pesan WA berisi estimasi di `WhatsappMessageService`; `KanalKontakService::susun()` sudah menerima `$waUrl` pengganti | Faishal |
| Sprint 3 (S3-5) | Widget estimasi diisi ke `#slot-estimasi`. Data gedung tersedia di `window.GiDetail.gedung` dan event `gi:detail-dimuat`. Jangan pasang widget jika `harga_mulai` null | Rendra |
| Sprint 3 (S3-6) | CRUD layanan tambahan: tambahkan bagian di form edit gedung. Validasi `per_jam` hanya untuk satuan jam/sesi | Ja'far |
| Sprint 3 (S3-2) | Tombol "+ Bandingkan" juga di halaman detail (FR-07) | Rendra |
| Sprint 4 (S4-2) | `kontak.js`: semua tombol kontak sudah punya class `.btn-kontak`, `data-kanal`, `data-gedung` | Rendra |
| Sprint 5 (S5-1) | Ganti redirect `/admin` ke dashboard, tambah menu di `$menu` pada `layouts/admin.blade.php` | Ja'far |

## 7. Catatan dan risiko

- **Ekstensi GD** tidak wajib. Test foto memakai byte gambar asli, bukan `UploadedFile::fake()->image()` yang butuh GD.
- **Batas upload PHP**: di laptop Faishal `upload_max_filesize` dan `post_max_size` 40M, `max_file_uploads` 20 (cukup untuk 10 foto x 2 MB). Cek dengan `php -r "echo ini_get('post_max_size');"`. Jika lebih kecil, unggah banyak foto sekaligus bisa gagal 413; UI sudah menampilkan pesannya.
- **Halaman 404** memakai layout publik, termasuk untuk URL admin yang tidak ada.
- **Peta** memakai iframe openstreetmap.org, butuh internet saat demo. Jika koordinat kosong, peta disembunyikan.
- **Laravel 10** tetap dikunci. Tidak ada paket baru.
