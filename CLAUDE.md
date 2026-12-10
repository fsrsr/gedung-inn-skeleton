# CLAUDE.md - Gedung Inn

## Lingkungan
| Komponen | Versi |
|---|---|
| PHP | Minimal **8.2.12** (versi Rendra dan Ja'far). Faishal memakai 8.3.37. XAMPP, Windows |
| Ekstensi PHP wajib | `zip`, `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`. Di XAMPP baru, `;extension=zip` di `php.ini` harus diaktifkan (hapus `;`) |
| Composer | 2.11.2 |
| Node.js | 24.12.0 |
| MySQL / MariaDB (XAMPP) | MariaDB 10.11.x (XAMPP terbaru). Pastikan tidak ada MySQL lain (misalnya layanan MySQL 8) yang memakai port 3306 |
| OS | Windows (PowerShell) |

## Konfigurasi `.env` lokal
```
APP_NAME="Gedung Inn"
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=gedung_inn
DB_USERNAME=root
DB_PASSWORD=
SANCTUM_STATEFUL_DOMAINS=localhost:8000,127.0.0.1:8000
SESSION_DOMAIN=null
ADMIN_NAME="Admin Gedung Inn"
ADMIN_EMAIL=admin@gedunginn.test
ADMIN_PASSWORD=
```
- Database `gedung_inn` dibuat manual di phpMyAdmin (collation `utf8mb4_unicode_ci`) sebelum `migrate`.
- `ADMIN_PASSWORD` diisi sendiri oleh tim di `.env`, jangan ditulis di kode, seeder, README, atau `.env.example`. Seeder gagal dengan pesan jelas kalau `ADMIN_PASSWORD` kosong.
- Test memakai database terpisah `gedung_inn_test` (diatur di `phpunit.xml`), dibuat juga di phpMyAdmin.
- Kolom `json()` di migration boleh dipakai (MariaDB 10.11 mendukung).

## Versi framework: Laravel 10 (dikunci sampai proyek jadi)
- Tim memutuskan **tetap Laravel 10** supaya jadwal terkejar. Upgrade ke Laravel 12 (butuh PHP 8.2+) baru dipertimbangkan setelah aplikasi selesai. Jangan upgrade framework tanpa diminta.
- `composer.json` mengunci `"config": { "platform": { "php": "8.2.12" } }` (PHP terendah di tim) supaya semua anggota mendapat versi paket yang sama.
- Laravel 10 sudah tidak menerima update keamanan. Beberapa advisory diabaikan per ID di `config.policy.advisories.ignore-id`, dan advisory yang muncul setelahnya membuat `composer update` diblokir. `composer install` dari `composer.lock` tetap jalan. Jadi **jangan `composer update`/`composer require`** tanpa diskusi, dan **jangan di-deploy publik** sebelum di-upgrade.
- Perintah shell untuk Windows PowerShell (misalnya `copy`, bukan `cp`).

### Perbedaan Laravel 10 dari docs/ (docs ditulis dengan asumsi Laravel 11+)
| Di docs | Di Laravel 10 |
|---|---|
| `php artisan install:api` | Tidak ada. `routes/api.php` dan Sanctum sudah terpasang bawaan |
| `$middleware->statefulApi()` di `bootstrap/app.php` | Aktifkan `\Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class` di grup `api` pada `app/Http/Kernel.php` |
| Daftar middleware di `bootstrap/app.php` | Daftar di `app/Http/Kernel.php` |
| Rate limiter | Didefinisikan di `App\Providers\RouteServiceProvider::configureRateLimiting()` (atau `boot()`) |
| Penanganan exception JSON | `app/Exceptions/Handler.php` |
| Pest | Boleh PHPUnit bawaan; kalau Pest, pakai versi yang mendukung PHP 8.1 |

## Aturan Git (penting)
- **Jangan pernah `git push`**, jangan ubah remote, jangan buat repo/PR via `gh`. Push dilakukan manual oleh tim.
- Boleh `git add` dan `git commit` lokal di branch `feat/<fitur>` atau `fix/<bug>`. Jangan commit langsung ke `main`.
- Pesan commit: `feat: ...`, `fix: ...`, `docs: ...`, `test: ...`.
- Jangan commit `.env`, `vendor/`, `node_modules/`, file CSV hasil skrip data.

## Proyek
Gedung Inn: web pencarian, perbandingan, dan estimasi biaya sewa gedung serbaguna di Kota Bandung. **Tidak ada booking dan tidak ada form inquiry.** Pengguna diarahkan ke kanal resmi pengelola (booking > website > WhatsApp > telepon). Tugas besar mata kuliah Web Programming.

## Sumber kebenaran (urutan prioritas kalau bertentangan)
1. `docs/02-SRS.md` (aturan bisnis BR-01 s.d. BR-05, FR, NFR)
2. `docs/03-ERD.md` (skema + template CSV)
3. `docs/04-API-SPEC.md` (endpoint + format JSON)
4. `docs/05-ARSITEKTUR.md` (struktur folder, auth, snippet)
5. `docs/10-GAP-PROTOTYPE.md` (apa yang harus berbeda dari prototype)
6. `docs/06-SPRINT-PLAN.md` (urutan kerja) dan `docs/07-TEST-PLAN.md` (kasus uji)
7. `docs/prototype/` (acuan **visual** saja)

## Batasan teknis (tidak boleh dilanggar)
- Backend: **Laravel + MySQL**. Frontend: **Blade + Bootstrap 5 + jQuery + AJAX**.
- **Dilarang** React, Vue, Inertia, Livewire, Alpine, Tailwind. Prototype Figma Make berbentuk React: jangan port kodenya, tulis ulang tampilannya pakai Blade + Bootstrap.
- Data publik dimuat lewat REST API `/api/v1/*` (JSON) dengan AJAX jQuery.
- Validasi di Form Request, pesan Bahasa Indonesia.
- Logika estimasi hanya di `EstimasiService`; prioritas kanal hanya di `KanalKontakService`; pesan WA di `WhatsappMessageService`. Frontend tidak menghitung ulang total.
- Uang disimpan integer rupiah.
- Kredensial admin dari `.env` lewat seeder, tidak pernah ditampilkan di UI.
- Tidak ada scraping di dalam aplikasi. Skrip data ada di `scripts/data-collector/` (Python), terpisah dari Laravel.

## Catatan Sprint 0 (setup)
Folder ini sudah berisi `docs/`, `scripts/`, `CLAUDE.md`, sehingga `composer create-project` tidak bisa langsung ke `.`. Buat project Laravel 10 di folder sementara, lalu pindahkan isinya ke root repo tanpa menimpa `docs/`, `scripts/`, `CLAUDE.md`, `README.md`. Gabungkan `.gitignore` Laravel dengan `.gitignore` yang sudah ada. Setelah itu tambahkan `config.platform.php` di `composer.json` dan jalankan `composer update --lock`.

## Data master untuk seeder
- **Kecamatan (30, Kota Bandung):** Andir, Antapani, Arcamanik, Astanaanyar, Babakan Ciparay, Bandung Kidul, Bandung Kulon, Bandung Wetan, Batununggal, Bojongloa Kaler, Bojongloa Kidul, Buahbatu, Cibeunying Kaler, Cibeunying Kidul, Cibiru, Cicendo, Cidadap, Cinambo, Coblong, Gedebage, Kiaracondong, Lengkong, Mandalajati, Panyileukan, Rancasari, Regol, Sukajadi, Sukasari, Sumur Bandung, Ujungberung.
- Kategori, jenis acara, fasilitas: pakai daftar di `docs/03-ERD.md` bagian Seeder awal.
- Data gedung dummy (factory/seeder demo): **nama fiktif**, misalnya "Gedung Contoh Melati", "Aula Contoh Harmoni". Bukan nama gedung asli.

## Acuan visual dari prototype
- Screenshot prototype ada di `docs/prototype/screens/` (daftar halaman di `docs/prototype/README.md`). Halaman yang belum ada screenshot-nya (detail, estimasi, form gedung): pakai deskripsi di bawah dan `docs/10-GAP-PROTOTYPE.md`.
- Gaya hangat dan elegan: latar krem terang, hijau tua sebagai warna utama, kuning amber untuk aksi "Bandingkan", kartu putih rounded dengan bayangan tipis.
- Warna pasti dari screenshot prototype: hijau tua `#1F4D3A`, latar `#F7F6F2`, amber `#E8B04B`, teks `#1A1A1A`. Palet lengkap (hijau muda, amber muda, sorotan, teks redup) ada di `docs/prototype/README.md` dan `resources/scss/app.scss`.
- Simpan sebagai CSS variable dan override variabel Bootstrap; jangan hardcode warna di Blade.
- Komponen: hero + search, sidebar filter, card gedung, floating bar bandingkan, tabel bandingkan dengan sorotan nilai terbaik, galeri 1 besar + 3 kecil, kartu estimasi sticky di kanan, login dua kolom.

## Cara kerja
- Kerjakan **satu sprint per sesi** sesuai `docs/06-SPRINT-PLAN.md`. Mulai dengan rencana, tunggu persetujuan sebelum menulis kode.
- Akhir sprint: jalankan test, cek Definition of Done di sprint plan, commit lokal, lalu laporkan ringkas apa yang selesai dan yang belum.

## Test minimal yang wajib ditulis (PHPUnit / Pest)
- `EstimasiService`: satuan jam, sesi, hari, paket; layanan per_acara, per_jam, per_orang, per_unit; durasi di bawah minimal ditolak; harga NULL ditolak.
- `KanalKontakService`: 4 kombinasi prioritas (TC-30 s.d. TC-33).
- `WhatsappMessageService`: pesan tanpa estimasi dan dengan estimasi.
- Feature test: filter `GET /api/v1/gedung`, `POST /api/v1/klik` (valid, kanal salah, throttle), endpoint admin tanpa login = 401, import CSV (buat, update, baris gagal).

## Definition of Done per fitur
- Sesuai FR dan BR yang dirujuk, termasuk kasus gagalnya.
- Ada test, dan test hijau.
- Tampilan dicek di 360 px dan 1366 px.
- Tidak ada N+1 query di halaman daftar.
- Teks UI Bahasa Indonesia, tanpa em dash.

## Jangan dilakukan
- Menambah fitur di luar SRS (booking, form inquiry, akun pengelola, ulasan) tanpa diminta.
- Mengisi seeder dengan nama gedung asli + harga/kontak karangan. Data dummy pakai nama fiktif.
- Menampilkan akun demo di halaman login.
- Menghapus data master yang masih dipakai gedung.
- `git push` dalam bentuk apa pun.
