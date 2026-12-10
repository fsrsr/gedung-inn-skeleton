# 16 - Laporan Sprint 5: Polish & Testing

| | |
|---|---|
| Periode | 28 Desember 2026 - 3 Januari 2027 (dikerjakan 11 Desember 2026) |
| Branch | `feat/dashboard-home` (dari `dev`) |
| Goal | Dashboard admin, beranda, dan aplikasi siap diuji silang |
| Status | **Selesai** untuk semua task kode (S5-1, S5-2, S5-3, S5-6) dan putaran uji pertama (S5-4, S5-5 di Chrome). Uji silang oleh anggota lain, Firefox/Edge, dan S5-7 adalah pekerjaan tim |
| Test | 222 lulus (sebelum sprint: 208), stabil 3x berturut-turut |

## 1. Status task

| ID | Task | Status | Catatan |
|---|---|---|---|
| S5-1 | Dashboard admin | Selesai | `/admin` (sebelumnya redirect ke kelola gedung). 4 kartu ringkasan, top 5 gedung 30 hari, daftar "Perlu diverifikasi ulang" (> 90 hari atau belum pernah) dengan tombol verifikasi. API `GET /api/v1/admin/dashboard` |
| S5-2 | Grafik klik 30 hari (Could) | Selesai | Chart.js 4 lewat npm, entry Vite terpisah `resources/js/grafik.js` (hanya dimuat di dashboard, hanya komponen grafik batang) |
| S5-3 | Halaman home | Selesai | Hero + pencarian ke `/gedung?q=`, strip keunggulan, kategori populer, 6 gedung terbaru |
| S5-4 | Eksekusi black box test | Putaran 1 selesai | Lihat bagian 4. Uji silang oleh anggota yang bukan pembuat fitur tetap perlu (tim) |
| S5-5 | Uji responsif 360/768/1366 px | Chrome selesai | 12 halaman dicek tanpa overflow horizontal. Firefox dan Edge: tim |
| S5-6 | Cek N+1 + index | Selesai | Test jumlah query untuk semua endpoint daftar; `EXPLAIN` query utama. Tidak perlu migration baru (bagian 3.4) |
| S5-7 | Cek link booking/website/WA | **Tim** | Butuh data gedung asli dari S4-7 |
| S5-8 | Perbaikan bug | Selesai | Bug yang ditemukan sprint ini sudah diperbaiki (bagian 6) |

## 2. Definition of Done

| Kriteria | Status |
|---|---|
| Sesuai FR-33 dan TC-70 | Terpenuhi: total publish, klik 7 hari, top 5, belum diverifikasi > 90 hari, tombol verifikasi menghilangkan gedung dari daftar |
| Ada test dan test hijau | Terpenuhi (222 test) |
| Tampilan dicek di 360 px dan 1366 px | Terpenuhi (ditambah 768 px untuk semua halaman) |
| Tidak ada N+1 query | Terpenuhi. Dashboard 8 query tetap; master publik dan master admin tetap untuk 3 maupun 15 gedung (ada test) |
| Teks UI Bahasa Indonesia, tanpa em dash | Terpenuhi |
| Tidak memakai "Harga transparan" dari prototype | Terpenuhi (ada test). Diganti "Estimasi biaya sebelum menghubungi" sesuai `10-GAP-PROTOTYPE.md` |

## 3. Keputusan teknis

### 3.1 Dashboard (S5-1)
- `DashboardService` memanggil `StatistikKlikService::hitung()` **sekali** untuk 30 hari. Klik 7 hari dijumlah dari 7 entri terakhir `harian`, jadi angka dashboard selalu sama dengan halaman statistik dan tidak ada query tambahan.
- Kartu keempat menampilkan klik 30 hari + persen klik setelah estimasi (indikator apakah fitur estimasi dipakai sebelum menghubungi).
- Daftar verifikasi mencakup gedung **publish dan draft** (draft hasil import juga perlu dicek sebelum dipublish). Gedung terhapus tidak ikut. Maksimal 10 tampil, yang belum pernah diverifikasi paling atas, lalu yang paling lama. Setelah tombol diklik, daftar dimuat ulang jika masih ada gedung yang belum tampil.
- Batas 90 hari ada di konstanta `DashboardService::BATAS_VERIFIKASI_HARI` dan dipakai juga oleh teks di halaman.
- Nama gedung di "Paling banyak dihubungi" menuju halaman statistik yang sudah difilter gedung itu (`/admin/statistik?gedung_id=`).

### 3.2 Grafik (S5-2)
- Chart.js dipasang lewat npm (`chart.js` ^4.6) dan didaftarkan hanya `BarController`, `BarElement`, skala, dan tooltip. Bundel `grafik-*.js` 54 kB gzip dan **hanya** dimuat di dashboard.
- Warna grafik diambil dari CSS variable `--gi-hijau` saat runtime (tidak hardcode).
- Grafik punya `aria-label` dan kalimat ringkasan teks di bawahnya (total + hari tersibuk) untuk pembaca layar. Animasi dimatikan jika pengguna memilih `prefers-reduced-motion`.

### 3.3 Beranda (S5-3)
- Form pencarian adalah `GET /gedung?q=...` biasa, jadi tetap jalan tanpa JavaScript.
- Pembuat kartu gedung dipindah dari `katalog.js` ke `public/js/kartu.js` (`GiKartu.buat`) dan dipakai katalog maupun beranda. Tidak ada duplikasi kode kartu.
- `GET /api/v1/master` sekarang menyertakan `jumlah_gedung` (hanya publish) per kategori. Beranda menampilkan maksimal 6 kategori yang punya gedung, urut terbanyak, masing-masing link ke `/gedung?kategori=<slug>`.
- Panel foto di hero memakai foto gedung terbaru yang punya foto. Tanpa foto tetap tampil sebagai panel hijau.
- Jika daftar gedung gagal dimuat, tampil pesan + tombol "Coba lagi". Kategori yang gagal dimuat cukup disembunyikan.

### 3.4 Audit N+1 dan index (S5-6)
- Endpoint daftar yang sudah punya test jumlah query: katalog, detail, bandingkan, admin gedung, statistik, dashboard. Sprint ini menambah `AuditQueryTest` untuk master publik dan master admin (kategori, jenis acara, fasilitas).
- `EXPLAIN` di database dev: katalog memakai index `gedung(status, kapasitas_max)`, statistik memakai `klik_kontak(created_at)` dan `klik_kontak(gedung_id, created_at)`.
- Query "belum diverifikasi" memindai seluruh tabel `gedung`. Dengan target 40 gedung ini lebih cepat daripada menambah index, jadi **tidak ada migration baru**. Tambahkan index `terakhir_diverifikasi` hanya jika data gedung tumbuh ke ribuan.

## 4. Pengujian

### 4.1 Test otomatis baru
| File | Isi |
|---|---|
| `Admin/DashboardTest` | 401 tanpa login, ringkasan publish/draft (terhapus tidak dihitung), klik 7 dan 30 hari dengan klik di batas rentang, top 5, daftar > 90 hari (tepat 90 hari belum masuk), TC-70, batas 10 + jumlah query tetap, halaman |
| `HomePageTest` | Kerangka beranda, form pencarian, tidak ada "Harga transparan", `home.js` aman XSS |
| `AuditQueryTest` | Jumlah query master publik dan 3 master admin tidak bertambah dengan jumlah gedung |
| `Api/MasterTest` (tambahan) | `jumlah_gedung` hanya menghitung gedung publish |
| `Admin/AuthTest`, `KatalogPageTest` (ubah) | `/admin` sekarang dashboard; kartu dibuat di `kartu.js` |

### 4.2 Black box (`07-TEST-PLAN.md`), putaran 1 di Chrome
Test otomatis sudah mencakup TC-01 s.d. 06, 08, 10 s.d. 12, 17 s.d. 22, 30 s.d. 35, 37, 39 s.d. 41, 50 s.d. 70. TC berikut diuji manual di browser (Playwright, Chrome) atau curl:

| ID | Hasil | Catatan |
|---|---|---|
| TC-07 | Lulus | `/gedung?satuan=paket&kapasitas=300&sort=harga_asc` mengisi form dan hasil sama |
| TC-08 | Lulus | `harga_max=abc` dibuang dari URL, halaman tetap jalan; API 422 |
| TC-08a | Lulus | Kotak harga nonaktif + "Pilih satuan harga dulu"; `?harga_max=5000000` tanpa satuan dibuang |
| TC-08b | Lulus | Urutan jam, sesi, hari; keterangan pengelompokan tampil |
| TC-13, TC-14 | Lulus | 3 gedung di floating bar; gedung ke-4 ditolak dengan pesan maksimal 3 |
| TC-15 | Lulus | Daftar tetap ada setelah pindah halaman (localStorage `gi-bandingkan`) |
| TC-16 | Lulus | 360 px: tabel bisa digeser, halaman tidak overflow, tombol kontak ada |
| TC-36 | Lulus | 6 link eksternal di detail, semua `target="_blank"` + `rel="noopener noreferrer"` |
| TC-38 | Lulus | `sendBeacon` dan `fetch` dibuat gagal: link tetap terbuka, tidak ada pesan error |
| TC-61 s.d. 63 | Lulus | Sudah tercakup `GambarTest` dan `GedungCrudTest` |
| TC-70 | Lulus | Di browser: gedung hilang dari daftar, toast sukses, fokus pindah ke tombol berikutnya |
| TC-71 | Lulus | curl tanpa token: login 419, PATCH verifikasi 419 |
| TC-80 | Lulus | `GET /api/v1/gedung` 0,30 - 0,38 detik di `php artisan serve` lokal |
| TC-81 | Lulus | Lihat bagian 3.4 |
| TC-82 | Lulus (Chrome) | 360, 768, 1366 px: beranda, katalog, detail, bandingkan, 404, login, dashboard, kelola gedung, form gedung, statistik, import, master |
| TC-83 | **Tim** | Firefox dan Edge belum diuji |
| TC-84 | Lulus | Atribusi OSM dan disclaimer harga di footer (ada test) |

Kolom "Hasil" di `07-TEST-PLAN.md` sengaja belum diisi: test plan meminta penguji bukan pembuat fitur. Tabel di atas bisa dipakai sebagai acuan saat uji silang.

## 5. Cara mencoba

```powershell
npm install          # memasang chart.js
npm run build
php artisan serve
```
- Beranda: `http://127.0.0.1:8000/`
- Dashboard: login admin, otomatis masuk `http://127.0.0.1:8000/admin`. Grafik dan top 5 terisi jika ada data klik (`php artisan db:seed --class=DemoKlikSeeder` untuk data demo).
- Postman: request baru **Admin > Dashboard**.

## 6. Evaluasi setelah sprint

| # | Temuan | Dampak | Status |
|---|---|---|---|
| 1 | Di 360 px hero beranda melebar 12 px (gutter `g-5` lebih besar dari padding container) | Halaman bisa digeser ke samping di HP | **Diperbaiki**: `g-4 g-lg-5` |
| 2 | Kode pembuat kartu gedung akan terduplikasi di beranda | Perubahan kartu harus dilakukan dua kali | **Dicegah**: dipindah ke `kartu.js` |
| 3 | Klik 7 hari bisa berbeda dari halaman statistik jika dihitung dengan query sendiri | Angka tidak konsisten | **Dicegah**: diambil dari data harian `StatistikKlikService` |

Data uji di database dev (1 akun admin sementara, perubahan tanggal verifikasi saat uji TC-70) sudah dikembalikan. Database dev tetap 20 gedung (17 publish), 1 admin, 300 klik demo.

## 7. Tindak lanjut

| Untuk | Hal | PIC |
|---|---|---|
| Git | Push `feat/dashboard-home`, PR ke `dev` | Faishal |
| Setelah pull | Jalankan `npm install` (ada dependency baru `chart.js`) lalu `npm run build` | Semua |
| S5-4 | Uji silang `07-TEST-PLAN.md` oleh anggota yang bukan pembuat fitur, isi kolom "Hasil" | Semua |
| S5-5 | Ulangi cek responsif di Firefox dan Edge (TC-83) | Rendra |
| S5-7 | Cek link booking/website/WA setelah data asli S4-7 masuk | Semua |
| Data demo | **Hapus klik demo sebelum hosting publik** (lihat laporan Sprint 4) | Faishal |

## 8. Catatan dan risiko

- **Dependency baru**: `chart.js` (npm, MIT). Tidak ada paket Composer baru; Laravel 10 tetap dikunci.
- Angka dashboard dihitung dengan zona waktu aplikasi (`config/app.php`), sama dengan halaman statistik.
- Gambar hero di beranda bergantung pada foto gedung. Setelah data asli masuk, pastikan gedung terbaru punya foto yang layak tampil besar.
