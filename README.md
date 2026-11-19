# Gedung Inn

Platform pencarian, perbandingan, dan estimasi biaya sewa gedung serbaguna di Kota Bandung.
Tugas Besar Web Programming, Kelompok 1 / IT-48-03, Telkom University.

Tim: Faishal Subkhan Ramadhan, Rendra Ilham Saputra, Ja'far Anafa Pulungan.

## Teknologi
Laravel 10 (PHP 8.1), MySQL/MariaDB (XAMPP), Blade, Bootstrap 5, jQuery, AJAX, REST API, Vite.

> Laravel 10 dan PHP 8.1 sudah tidak menerima update keamanan. Proyek ini **hanya untuk dijalankan lokal**,
> jangan di-deploy publik sebelum di-upgrade. Beberapa advisory Laravel 10 yang tidak relevan untuk proyek ini
> sengaja diabaikan di `composer.json` (`config.policy.advisories.ignore-id`); advisory baru tetap akan memblokir install.

## Kebutuhan
- XAMPP dengan PHP 8.1.x dan MySQL/MariaDB (jalankan Apache tidak wajib, MySQL wajib)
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
- Saat data asli siap (Sprint 4, import CSV): `php artisan migrate:fresh --seed`, lalu import CSV hasil kurasi dari menu admin.

### Kendala yang pernah muncul
- **`Your requirements could not be resolved ... affected by security advisories`**: pastikan memakai `composer.json` dari repo (berisi daftar advisory yang diabaikan), jangan `composer create-project` ulang.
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
