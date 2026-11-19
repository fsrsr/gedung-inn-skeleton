# 06 - Roadmap dan Sprint Plan Gedung Inn

Asumsi [Nebak, sesuaikan]: deadline sekitar 7 minggu dari 23 November 2026, tim 3 orang, sprint 1 minggu, sprint review tiap Minggu malam (30 menit), check-in singkat di grup chat.

Pembagian peran (usulan, boleh ditukar):
| Anggota | Peran utama | Peran cadangan |
|---|---|---|
| Faishal | Backend & database (migration, model, API publik, EstimasiService, KanalKontakService) | Review PR backend |
| Rendra | Frontend publik (Blade, Bootstrap, jQuery: katalog, filter, detail, compare, estimasi, tombol kontak) | Uji responsif |
| Ja'far | Admin panel + data (auth, CRUD, foto, import CSV, statistik) + **koordinator pengumpulan data** | Laporan & dokumentasi |

Kurasi data dikerjakan **semua anggota**, dibagi per kecamatan.

## Ringkasan roadmap
| Sprint | Tanggal | Tema | Hasil yang bisa didemokan |
|---|---|---|---|
| 0 | 23 - 29 Nov | Setup, desain, revisi proposal, skrip data | Repo jalan di 3 laptop, proposal revisi, kandidat OSM di Google Sheets |
| 1 | 30 Nov - 6 Des | Katalog & data | Katalog + filter AJAX dengan 15 gedung terverifikasi |
| 2 | 7 - 13 Des | Detail & admin dasar | Halaman detail + tombol kontak, login admin, CRUD gedung + foto |
| 3 | 14 - 20 Des | Compare & estimasi | Bandingkan 3 gedung, estimasi biaya, WA berisi estimasi |
| 4 | 21 - 27 Des | Klik, statistik, import | Pencatatan klik, statistik admin, import CSV upsert, 40 gedung |
| 5 | 28 Des - 3 Jan | Polish & testing | Dashboard, black box testing, perbaikan bug, responsif |
| 6 | 4 - 10 Jan | Rilis & laporan | Demo stabil, laporan akhir, slide demo |

Sprint 4 dan 5 bertabrakan dengan libur akhir tahun. Kalau ada anggota yang pulang kampung, majukan pekerjaan Sprint 4 ke Sprint 3.

---

## Sprint 0: Setup, desain, data (23 - 29 Nov)
**Goal:** semua orang bisa menjalankan proyek yang sama, proposal revisi siap, data kandidat sudah ada.

| ID | Task | PIC | Estimasi |
|---|---|---|---|
| S0-1 | Repo GitHub, branch `main` & `dev`, proteksi `main` | Faishal | 1 jam |
| S0-2 | Install Laravel, Bootstrap 5, jQuery; `.env.example`; README cara menjalankan | Faishal | 3 jam |
| S0-3 | Semua anggota clone & jalankan di laptop masing-masing | Semua | 1 jam |
| S0-4 | ERD final di draw.io (dokumen 03) | Faishal | 2 jam |
| S0-5 | Migration semua tabel + seeder master + admin | Faishal | 4 jam |
| S0-6 | Wireframe Figma: home, katalog, detail (tombol kontak + widget estimasi), bandingkan, dashboard, statistik, form gedung | Rendra | 6 jam |
| S0-7 | Uji kueri di overpass-turbo, jalankan `collect_osm.py`, upload hasil ke Google Sheets | Ja'far | 3 jam |
| S0-8 | Revisi proposal sesuai `08-REVISI-PROPOSAL.md` + gambar ulang use case & flowchart | Ja'far + Rendra | 4 jam |
| S0-9 | Bagi kandidat gedung per kecamatan ke 3 anggota | Ja'far | 0,5 jam |

**Definition of Done:** `php artisan migrate --seed` sukses di 3 laptop, proposal revisi dikirim, sheet kandidat siap dikurasi.

## Sprint 1: Katalog & data (30 Nov - 6 Des)
**Goal:** pengunjung bisa mencari dan memfilter gedung nyata.

| ID | Task | PIC | Estimasi |
|---|---|---|---|
| S1-1 | Model + relasi Eloquent + scope `filter()` | Faishal | 4 jam |
| S1-2 | `GET /api/v1/gedung` + `GET /api/v1/master` + Resource + pagination | Faishal | 4 jam |
| S1-3 | Layout publik (navbar, footer + atribusi OSM + disclaimer harga), komponen card gedung | Rendra | 4 jam |
| S1-4 | Katalog: sidebar filter, AJAX load, pagination AJAX, sync URL, loading & empty state | Rendra | 8 jam |
| S1-5 | Seeder sementara dari sheet (sebelum import CSV jadi) | Ja'far | 3 jam |
| S1-6 | Kurasi 15 gedung pertama (checklist di dokumen 09) + foto | Semua | 6 jam |
| S1-7 | Koleksi Postman endpoint publik | Faishal | 1 jam |

**DoD:** filter kombinasi (kecamatan + kapasitas + harga) berjalan tanpa reload, URL bisa dibagikan.

## Sprint 2: Detail & admin dasar (7 - 13 Des)
**Goal:** halaman detail lengkap dengan tombol kontak, admin bisa login dan mengelola gedung.

| ID | Task | PIC | Estimasi |
|---|---|---|---|
| S2-1 | `GET /api/v1/gedung/{slug}` + `KanalKontakService` + unit test prioritas kanal | Faishal | 5 jam |
| S2-2 | Halaman detail: galeri, fasilitas, jenis acara, peta (embed OSM/Leaflet), tombol kontak utama & sekunder, tanggal verifikasi, sumber data | Rendra | 7 jam |
| S2-3 | Login/logout admin + rate limit + Sanctum stateful | Ja'far | 4 jam |
| S2-4 | Layout admin + CRUD gedung (termasuk kanal kontak, validasi URL & nomor, aturan publish BR-04) | Ja'far | 10 jam |
| S2-5 | Upload multi foto, set cover, urutan, hapus | Ja'far | 5 jam |
| S2-6 | Form Request + pesan validasi Bahasa Indonesia | Faishal | 3 jam |

**DoD:** admin menambah gedung + foto + kanal kontak, gedung tampil di katalog setelah `publish`, tombol utama sesuai prioritas.

## Sprint 3: Compare & estimasi (14 - 20 Des)
**Goal:** fitur pembeda utama jalan.

| ID | Task | PIC | Estimasi |
|---|---|---|---|
| S3-1 | `GET /api/v1/bandingkan` | Faishal | 2 jam |
| S3-2 | Tombol "Bandingkan" + floating bar compare (localStorage, maks 3) | Rendra | 4 jam |
| S3-3 | Halaman bandingkan (tabel berdampingan + tombol kontak per gedung, scroll horizontal di HP) | Rendra | 5 jam |
| S3-4 | `EstimasiService` + `WhatsappMessageService` + `POST /api/v1/estimasi` + unit test rumus | Faishal | 6 jam |
| S3-5 | Widget estimasi di detail; setelah dihitung, tombol WA diganti `whatsapp_url` berisi estimasi | Rendra | 5 jam |
| S3-6 | CRUD layanan tambahan per gedung (validasi satuan per_jam, BR-01) | Ja'far | 4 jam |
| S3-7 | CRUD master (kategori, jenis acara, fasilitas) | Ja'far | 4 jam |
| S3-8 | Kurasi sampai 30 gedung | Semua | 4 jam |

**DoD:** estimasi untuk satuan jam, sesi, hari, paket sesuai BR-01 dan lolos unit test; pesan WA berisi total estimasi.

## Sprint 4: Klik, statistik, import (21 - 27 Des)
**Goal:** alur pengalihan tercatat, data lengkap.

| ID | Task | PIC | Estimasi |
|---|---|---|---|
| S4-1 | `POST /api/v1/klik` + throttle + validasi kanal | Faishal | 3 jam |
| S4-2 | `kontak.js`: sendBeacon + flag `dengan_estimasi` di semua tombol kontak (detail & bandingkan) | Rendra | 3 jam |
| S4-3 | `StatistikKlikService` + `GET /admin/statistik-klik` | Faishal | 4 jam |
| S4-4 | Halaman statistik admin: tabel per gedung, rincian per kanal, filter tanggal | Ja'far | 5 jam |
| S4-5 | `GedungImportService` (upsert `sumber_id`) + halaman import + laporan baris gagal + template | Ja'far | 6 jam |
| S4-6 | KlikKontakFactory untuk data demo | Faishal | 1 jam |
| S4-7 | Kurasi sampai 40 gedung, import final | Semua | 5 jam |

**DoD:** klik tercatat tanpa menghambat pengalihan; statistik sesuai data; import 40 baris sukses dan import ulang tidak membuat duplikat.

## Sprint 5: Polish & testing (28 Des - 3 Jan)
| ID | Task | PIC | Estimasi |
|---|---|---|---|
| S5-1 | Dashboard admin (ringkasan, top 5 gedung, badge belum diverifikasi > 90 hari, tombol verifikasi) | Ja'far | 4 jam |
| S5-2 | Grafik klik 30 hari (Chart.js) (Could) | Ja'far | 2 jam |
| S5-3 | Halaman home (hero search, gedung terbaru, kategori populer) | Rendra | 4 jam |
| S5-4 | Eksekusi black box test (`07-TEST-PLAN.md`) | Semua (silang) | 6 jam |
| S5-5 | Uji responsif 360/768/1366 px di Chrome, Firefox, Edge | Rendra | 3 jam |
| S5-6 | Cek N+1 query (Debugbar), tambah index | Faishal | 2 jam |
| S5-7 | Cek ulang semua link booking/website/WA masih aktif | Semua | 2 jam |
| S5-8 | Perbaikan bug | Semua | 6 jam |

**DoD:** semua test case Must lulus, tidak ada bug kritis terbuka.

## Sprint 6: Rilis & laporan (4 - 10 Jan)
| ID | Task | PIC | Estimasi |
|---|---|---|---|
| S6-1 | Deploy ke hosting atau siapkan demo lokal + dump SQL cadangan | Faishal | 4 jam |
| S6-2 | Laporan akhir: implementasi, screenshot, hasil pengujian | Ja'far | 8 jam |
| S6-3 | Slide presentasi + skenario demo 5 menit | Rendra | 4 jam |
| S6-4 | Gladi demo 2x, catat pertanyaan yang mungkin muncul (legalitas data, akurasi harga) | Semua | 2 jam |
| S6-5 | Tag rilis `v1.0` | Faishal | 0,5 jam |

## Skenario demo (5 menit)
1. Filter "pernikahan, 300 orang, di bawah 20 juta, Kecamatan X".
2. Buka detail: tunjukkan sumber data dan tanggal verifikasi.
3. Hitung estimasi dengan 2 layanan tambahan.
4. Klik "Hubungi via WhatsApp": pesan sudah berisi estimasi.
5. Buka gedung lain yang punya situs booking: tombol utama berubah jadi "Booking di situs resmi".
6. Bandingkan 3 gedung.
7. Login admin: klik tadi muncul di statistik.
8. Import CSV berisi 1 baris salah + 1 baris update: tunjukkan laporan dibuat/diperbarui/gagal.
9. (Pertanyaan dosen) Tunjukkan skrip OSM dan sheet kurasi sebagai bukti asal data.

## Backlog setelah MVP (jangan dikerjakan sebelum Sprint 5 selesai)
- Peta sebaran gedung di katalog (Leaflet)
- Export statistik klik CSV
- Akun pengelola gedung untuk update data sendiri
- Form permintaan sewa terintegrasi
- Ulasan pengguna
- Kalender ketersediaan
