# 17 - Upgrade Laravel 10 ke Laravel 12

| | |
|---|---|
| Dikerjakan | 11 Desember 2026, setelah Sprint 5 |
| Branch | `feat/upgrade-laravel-12` (dari `dev`) |
| Titik cadangan | Tag `v0.5-laravel10` (commit `dev` sebelum upgrade) |
| Alasan | Laravel 10 sudah tidak menerima patch keamanan, jadi aplikasi tidak boleh di-deploy publik. Upgrade sekarang, selagi kode masih kecil dan ada 222 test |
| Hasil | 222 test lulus, 1297 assertion (sama dengan sebelum upgrade), stabil di 12 kali jalan suite penuh |

## 1. Versi paket

| Paket | Sebelum | Sesudah |
|---|---|---|
| `laravel/framework` | 10.50.4 | 12.77.0 |
| `laravel/sanctum` | 3.3.3 | 4.5.0 |
| `nesbot/carbon` | 2.73.0 | 3.15.2 |
| `phpunit/phpunit` | 10.5.67 | 11.5.58 |
| `nunomaduro/collision` | 7.12.0 | 8.9.6 |
| `spatie/laravel-ignition` | 2.9.1 | Dihapus (Laravel 11+ punya halaman error bawaan) |

- `require.php` sekarang `^8.2`. Platform tetap dikunci `8.2.12` (PHP terendah di tim).
- Daftar advisory yang diabaikan (`config.policy.advisories.ignore-id`) dihapus. `composer update` selesai dengan "No security vulnerability advisories found".
- Tidak ada perubahan paket npm.

## 2. Perubahan kode

| File | Perubahan | Kenapa |
|---|---|---|
| `composer.json`, `composer.lock` | Versi paket di atas | Upgrade |
| `config/sanctum.php` | Kunci `verify_csrf_token` menjadi `validate_csrf_token` | Nama kunci Sanctum 4. Kunci lama masih dibaca sebagai cadangan, tapi diganti supaya tidak bergantung pada fallback |
| `database/seeders/DemoGedungSeeder.php` | `Collection::shuffle()` diganti `shuffle()` bawaan PHP | Di Laravel 11+ `Arr::shuffle()` memakai `Random\Randomizer` yang tidak bisa di-seed. Data demo jadi berubah-ubah dan test seeder gagal sekitar 1 dari 10 kali. `shuffle()` bawaan memakai `mt_rand` yang di-seed, sama dengan perilaku Laravel 10, jadi data demo tetap sama seperti sebelumnya |
| `tests/Feature/AuditQueryTest.php` | Anotasi `@dataProvider` diganti attribute `#[DataProvider]` | Anotasi docblock deprecated di PHPUnit 11 |

**Yang sengaja tidak diubah:** struktur aplikasi gaya Laravel 10 (`app/Http/Kernel.php`, `RouteServiceProvider`, `app/Exceptions/Handler.php`, semua file `config/`). Laravel 12 masih mendukung struktur ini secara resmi, jadi perubahannya tetap kecil dan aman.

## 3. Yang dicek di luar test otomatis

Test otomatis menonaktifkan CSRF, jadi alur berikut dicek langsung ke aplikasi (`php artisan serve` + curl dan browser):

| Cek | Hasil |
|---|---|
| Login admin lewat form | 302 ke `/admin` |
| API admin dengan cookie session (Sanctum stateful) | 200 |
| API admin tanpa login | 401 |
| POST/DELETE admin tanpa token CSRF | 419 |
| POST/DELETE admin dengan token CSRF | 201 / 200 |
| Estimasi (valid dan di bawah minimal sewa) | 200 / 422 |
| Upload foto PNG lalu hapus | 201 / 200 |
| Import CSV dengan header salah | 422 dengan pesan kolom wajib |
| Halaman publik dan admin (10 halaman), grafik dashboard | Tampil normal, tanpa error console |
| `php artisan migrate:status` di database dev | Semua migration tetap tercatat, tidak perlu migrate ulang |

Hal lain dari panduan upgrade yang diperiksa dan aman: `diffInDays` Carbon 3 (bertanda dan float) di `StatistikKlikRequest` dan `DashboardService`, rule upload foto (sudah membatasi jpg/png/webp sehingga perubahan SVG di rule `image` tidak berpengaruh), dan tidak ada migration yang memakai `->change()`.

## 4. Yang perlu dilakukan setiap anggota setelah pull

```powershell
git checkout dev
git pull
composer install
php artisan optimize:clear
npm install
npm run build
php artisan test
```
- PHP minimal **8.2**. Cek dengan `php -v`.
- Database tidak perlu di-migrate ulang.
- Kalau muncul `Class ... not found`, hapus folder `vendor` lalu `composer install` ulang.

## 5. Kembali ke Laravel 10 (jika diperlukan)

Tag `v0.5-laravel10` menunjuk commit `dev` sebelum upgrade. Untuk kembali, buat branch dari tag itu (`git checkout -b fix/kembali-laravel10 v0.5-laravel10`) lalu `composer install`. Tag ini dibuat lokal; push dengan `git push origin v0.5-laravel10` jika ingin disimpan di GitHub.

## 6. Dampak ke rencana

- **Deploy publik tidak lagi terhalang versi framework.** Tetap wajib `APP_ENV=production`, `APP_DEBUG=false`, password admin kuat, dan tanpa klik demo.
- Panduan deploy (VM atau VPS) bisa langsung ditulis untuk Laravel 12.
