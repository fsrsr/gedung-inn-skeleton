# Gedung Inn

Platform pencarian, perbandingan, dan estimasi biaya sewa gedung serbaguna di Kota Bandung.
Tugas Besar Web Programming, Kelompok 1 / IT-48-03, Telkom University.

Tim: Faishal Subkhan Ramadhan, Rendra Ilham Saputra, Ja'far Anafa Pulungan.

## Teknologi
Laravel 12 (PHP 8.2+), MySQL/MariaDB (XAMPP), Blade, Bootstrap 5, jQuery, AJAX, REST API, Vite, Chart.js.

> Setelah pull, jalankan `composer install` (dari `composer.lock`), `npm install`, dan `npm run build`.
> **Jangan `composer update` atau `composer require`** tanpa diskusi tim, karena mengubah versi paket semua anggota.
> Proyek di-upgrade dari Laravel 10 ke Laravel 12 setelah Sprint 5 (tag cadangan `v0.5-laravel10`).

## Kebutuhan
- XAMPP dengan PHP **8.2.12 atau lebih baru** dan MySQL/MariaDB (Apache tidak wajib, MySQL wajib)
- Ekstensi PHP `zip` aktif: buka `C:\xampp\php\php.ini`, ubah `;extension=zip` menjadi `extension=zip`
- Composer 2.x
- Node.js 20+ dan npm

## Menjalankan di lokal (Windows PowerShell)
1. Nyalakan **MySQL** di XAMPP Control Panel. Di phpMyAdmin buat dua database dengan collation `utf8mb4_unicode_ci`:
   - `gedung_inn` (dipakai aplikasi)
   - `gedung_inn_test` (dipakai `php artisan test`, isinya dikosongkan setiap test)
2. Install dan siapkan konfigurasi:
   ```powershell
   composer install
   npm install
   copy .env.example .env
   php artisan key:generate
   ```
3. Buka `.env`, isi `ADMIN_PASSWORD` (dan `ADMIN_EMAIL` bila perlu). Password ini hanya ada di `.env` lokal, jangan di-commit.
4. Buat tabel dan data master (admin, 30 kecamatan, kategori, jenis acara, fasilitas):
   ```powershell
   php artisan migrate --seed
   php artisan storage:link
   ```
5. (Opsional) isi 20 gedung **demo** bernama fiktif untuk pengembangan:
   ```powershell
   php artisan db:seed --class=DemoGedungSeeder
   ```
6. Jalankan aplikasi (dua terminal):
   ```powershell
   npm run dev
   php artisan serve
   ```
   Buka http://127.0.0.1:8000. Tanpa `npm run dev`, jalankan sekali `npm run build`.

### Perintah lain
| Perintah | Fungsi |
|---|---|
| `php artisan test` | Menjalankan semua test (database `gedung_inn_test`) |
| `php artisan migrate:fresh --seed` | Mengosongkan database lalu mengisi ulang admin + data master (data demo ikut hilang) |
| `php artisan db:seed --class=AdminSeeder` | Membuat/memperbarui akun admin setelah `ADMIN_PASSWORD` di `.env` diubah |

### Data demo vs data asli
- Gedung demo punya `sumber_id` `demo:1` s.d. `demo:20`, nama "... Contoh ...", nomor WA `62800...`, dan URL `*.example.com`. Semuanya fiktif.
- Saat data asli siap: `php artisan migrate:fresh --seed` (data demo hilang), lalu masukkan data kurasi:
  - **Sebelum import CSV admin jadi (Sprint 1 s.d. 3):** `php artisan db:seed --class=KurasiGedungSeeder`. Seeder membaca `scripts/data-collector/kandidat_kurasi.csv` (atau `KURASI_CSV` di `.env`) dan hanya mengambil baris `status_kurasi` = `lengkap` / `tanpa_harga`. Foto opsional: taruh di `scripts/data-collector/foto/`, isi kolom `foto` dengan nama file dipisah titik koma (contoh `aula-a-1.jpg;aula-a-2.jpg`) dan kolom `sumber_foto` untuk caption. Gedung tanpa foto, jenis acara, atau kanal kontak masuk sebagai draft (BR-04). Aman dijalankan ulang (upsert lewat `sumber_id`).
  - **Mulai Sprint 4:** import CSV dari menu admin.
- CSV dan foto kurasi tidak di-commit.
- Koleksi Postman endpoint publik: `docs/postman/gedung-inn.postman_collection.json`.

### Kendala yang pernah muncul
- **`The zip extension and unzip/7z commands are both missing`** saat `composer install`: aktifkan `extension=zip` di `C:\xampp\php\php.ini` (lihat Kebutuhan).
- **MySQL di XAMPP tidak mau start / `Port 3306 in use`**, atau login gagal dengan `caching_sha2_password`: ada server MySQL lain (misalnya layanan MySQL 8) yang memakai port 3306. Hentikan lewat `services.msc` lalu start MySQL dari XAMPP.
- **Error setelah pull upgrade Laravel 12** (misalnya `Class ... not found` atau versi PHP tidak cocok): pastikan PHP 8.2+, jalankan `composer install`, lalu `php artisan optimize:clear`. Kalau masih gagal, hapus folder `vendor` lalu `composer install` ulang. Jangan `composer create-project` ulang.
- **`An Application Control policy has blocked this file ... rollup`** saat `npm run build`: Windows memblokir binary native Rollup. Repo ini sudah memakai `@rollup/wasm-node` lewat `overrides` di `package.json`; hapus `node_modules` dan `package-lock.json` lalu `npm install` ulang.
- **Tanda `^` hilang** saat menjalankan `composer require paket:^1.0` di PowerShell: pakai tanda kutip, misalnya `"paket:^1.0"`.

## Struktur penting
| Folder | Isi |
|---|---|
| `docs/` | PRD, SRS, ERD, API spec, arsitektur, sprint plan, test plan, diagram |
| `docs/prototype/` | Export kode dan screenshot prototype Figma Make (acuan visual) |
| `scripts/data-collector/` | Skrip Python pengambil data awal dari OpenStreetMap |

## Alur Git
- `main`: stabil, siap demo. `dev`: integrasi.
- Kerjakan fitur di `feat/<nama-fitur>`, merge ke `dev` lewat Pull Request yang di-review anggota lain.
- Proteksi `main` (S0-1, dilakukan pemilik repo di GitHub): **Settings > Branches > Add branch ruleset** (atau *Add rule*), target `main`, centang *Require a pull request before merging* dengan *Required approvals: 1*, dan *Block force pushes*. Ulangi untuk `dev` kalau ingin semua merge lewat PR.

## Atribusi data
Data lokasi awal: © OpenStreetMap contributors, lisensi ODbL.
