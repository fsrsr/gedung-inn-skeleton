# Gedung Inn

Platform pencarian, perbandingan, dan estimasi biaya sewa gedung serbaguna di Kota Bandung.
Tugas Besar Web Programming, Kelompok 1 / IT-48-03, Telkom University.

Tim: Faishal Subkhan Ramadhan, Rendra Ilham Saputra, Ja'far Anafa Pulungan.

## Teknologi
Laravel, MySQL, Blade, Bootstrap 5, jQuery, AJAX, REST API.

## Menjalankan di lokal
> Bagian ini dilengkapi setelah Sprint 0 selesai.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# atur DB_DATABASE, DB_USERNAME, DB_PASSWORD, ADMIN_EMAIL, ADMIN_PASSWORD di .env
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

## Struktur penting
| Folder | Isi |
|---|---|
| `docs/` | PRD, SRS, ERD, API spec, arsitektur, sprint plan, test plan, diagram |
| `docs/prototype/` | Export kode dan screenshot prototype Figma Make (acuan visual) |
| `scripts/data-collector/` | Skrip Python pengambil data awal dari OpenStreetMap |

## Alur Git
- `main`: stabil, siap demo. `dev`: integrasi.
- Kerjakan fitur di `feat/<nama-fitur>`, merge ke `dev` lewat Pull Request yang di-review anggota lain.

## Atribusi data
Data lokasi awal: © OpenStreetMap contributors, lisensi ODbL.
