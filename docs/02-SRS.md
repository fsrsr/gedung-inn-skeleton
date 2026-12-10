# 02 - SRS (Software Requirements Specification) Gedung Inn

## 1. Pendahuluan
Dokumen ini merinci kebutuhan fungsional, non-fungsional, dan aturan bisnis Gedung Inn versi redirect (tanpa booking dan tanpa form inquiry). Rujukan: `01-PRD.md`, use case di `08-REVISI-PROPOSAL.md`.

## 2. Aktor
| Aktor | Autentikasi | Keterangan |
|---|---|---|
| Calon Penyewa | Tidak | Mengakses semua halaman publik |
| Admin | Ya (email + password) | Mengelola data dan melihat statistik |
| Pengelola Gedung | Tidak (eksternal) | Dihubungi lewat kanal miliknya sendiri |

## 3. Daftar use case
| Kode | Use case | Aktor |
|---|---|---|
| UC-01 | Melihat katalog gedung | Calon Penyewa |
| UC-02 | Mencari dan memfilter gedung | Calon Penyewa |
| UC-03 | Melihat detail gedung | Calon Penyewa |
| UC-04 | Membandingkan gedung | Calon Penyewa |
| UC-05 | Menghitung estimasi biaya sewa | Calon Penyewa |
| UC-06 | Menghubungi pengelola melalui kanal resmi | Calon Penyewa |
| UC-07 | Login admin | Admin |
| UC-08 | Mengelola data gedung (CRUD) | Admin |
| UC-09 | Import data gedung (CSV) | Admin |
| UC-10 | Melihat statistik kontak gedung | Admin |
| UC-11 | Mengelola kategori, jenis acara, dan fasilitas | Admin |
| UC-12 | Mengelola foto gedung | Admin |

UC-08 s.d. UC-12 berprasyarat admin sudah login.

## 4. Kebutuhan fungsional

### 4.1 Publik
| ID | Kebutuhan | UC |
|---|---|---|
| FR-01 | Sistem menampilkan daftar gedung berstatus `publish`, 12 per halaman, berisi foto cover, nama, kategori, kecamatan, kapasitas maks, harga mulai | UC-01 |
| FR-02 | Sistem menyediakan pencarian kata kunci pada nama dan alamat gedung | UC-02 |
| FR-03 | Sistem menyediakan filter: kategori, kecamatan, jenis acara, satuan harga, harga min/max (berlaku dalam satuan yang dipilih), kapasitas minimal, fasilitas (bisa lebih dari satu) | UC-02 |
| FR-04 | Perubahan filter memuat ulang daftar via AJAX tanpa reload, dan parameter filter tercermin di URL agar bisa dibagikan | UC-02 |
| FR-05 | Sistem menyediakan sorting: harga termurah, harga termahal, kapasitas terbesar, terbaru. Sort harga dikelompokkan per satuan jika satuan belum dipilih | UC-02 |
| FR-06 | Halaman detail menampilkan galeri foto, deskripsi, kapasitas, harga & satuan, fasilitas, jenis acara, layanan tambahan, alamat + peta, kanal kontak, `terakhir_diverifikasi`, sumber data | UC-03 |
| FR-07 | Pengguna dapat menambah gedung ke daftar bandingkan dari katalog atau detail; maksimal 3, disimpan di localStorage | UC-04 |
| FR-08 | Halaman bandingkan menampilkan tabel berdampingan: harga, satuan, durasi minimal, **harga minimal sewa** (harga x durasi minimal), kapasitas, kategori, kecamatan, fasilitas (centang/silang), jenis acara, layanan tambahan, kanal kontak yang tersedia, plus tombol kontak utama tiap gedung. Nilai terbaik per baris disorot (lihat BR-05) | UC-04 |
| FR-09 | Pengguna dapat menghitung estimasi biaya di halaman detail dengan input durasi, jumlah tamu, layanan tambahan (dan qty untuk satuan per unit) | UC-05 |
| FR-10 | Estimasi dihitung di server, hasil menampilkan rincian per komponen dan total | UC-05 |
| FR-11 | Jika jumlah tamu melebihi kapasitas maks, sistem menampilkan peringatan | UC-05 |
| FR-12 | Halaman detail menampilkan satu **tombol kontak utama** sesuai prioritas BR-02, dan kanal lain yang tersedia sebagai tombol sekunder (termasuk Instagram) | UC-06 |
| FR-13 | Tombol WhatsApp membuka `wa.me` dengan pesan terisi (nama gedung, sumber "Gedung Inn"); jika estimasi sudah dihitung, pesan menyertakan tanggal rencana (opsional diisi pengguna), jumlah tamu, durasi, layanan, dan total estimasi | UC-06 |
| FR-14 | Setiap klik tombol kontak dicatat: gedung, jenis kanal, apakah membawa estimasi, waktu. Tidak menyimpan IP atau data pribadi pengunjung | UC-06 |
| FR-15 | Semua tautan eksternal dibuka di tab baru dengan `rel="noopener noreferrer"` | UC-06 |
| FR-16 | Footer menampilkan atribusi "© OpenStreetMap contributors" dan disclaimer bahwa harga bersifat perkiraan | - |

### 4.2 Admin
| ID | Kebutuhan | UC |
|---|---|---|
| FR-20 | Admin login dengan email & password; gagal 5x dalam 1 menit diblokir sementara | UC-07 |
| FR-21 | Semua halaman dan endpoint admin hanya bisa diakses admin yang login | UC-07 |
| FR-22 | Admin dapat membuat, melihat, mengubah, menghapus (soft delete) gedung | UC-08 |
| FR-23 | Admin dapat mengatur status gedung `draft` / `publish` | UC-08 |
| FR-24 | Admin dapat mengisi kanal kontak: URL booking, URL website, nomor WhatsApp, nomor telepon, akun Instagram | UC-08 |
| FR-25 | Admin dapat mengelola layanan tambahan per gedung (nama, harga, satuan) | UC-08 |
| FR-26 | Admin dapat menandai gedung "sudah diverifikasi hari ini" | UC-08 |
| FR-27 | Admin dapat mengunggah CSV sesuai template; sistem memvalidasi per baris, melakukan upsert berdasarkan `sumber_id`, dan menampilkan baris gagal beserta alasannya | UC-09 |
| FR-28 | Admin dapat mengunduh template CSV | UC-09 |
| FR-29 | Admin dapat melihat statistik klik: total per gedung (urut terbanyak), rincian per kanal, filter rentang tanggal | UC-10 |
| FR-30 | Admin dapat mengekspor statistik klik ke CSV (Could) | UC-10 |
| FR-31 | Admin dapat CRUD kategori, jenis acara, dan fasilitas; data yang masih dipakai gedung tidak bisa dihapus | UC-11 |
| FR-32 | Admin dapat mengunggah banyak foto (jpg/png/webp, maks 2 MB), mengurutkan, memilih cover, menghapus | UC-12 |
| FR-33 | Dashboard menampilkan: total gedung publish, klik 7 hari terakhir, top 5 gedung paling banyak diklik, daftar gedung belum diverifikasi > 90 hari | - |

## 5. Aturan bisnis

### BR-01 Rumus estimasi biaya
Input: `durasi` (dalam satuan harga gedung), `jumlah_tamu`, `layanan[] {id, qty}`.

```
biaya_sewa = harga_mulai x durasi
  - satuan "jam"   : durasi = jumlah jam
  - satuan "sesi"  : durasi = jumlah sesi
  - satuan "hari"  : durasi = jumlah hari
  - satuan "paket" : durasi selalu 1

biaya_layanan (per item):
  - per_acara : harga
  - per_jam   : harga x durasi_jam
                  satuan gedung "jam"  -> durasi_jam = durasi
                  satuan gedung "sesi" -> durasi_jam = durasi x durasi_sesi_jam
                  satuan "hari"/"paket" -> layanan per_jam tidak boleh dibuat
                  (divalidasi di form admin)
  - per_orang : harga x jumlah_tamu
  - per_unit  : harga x qty

total = biaya_sewa + sum(biaya_layanan)
```
- Jika `harga_mulai` NULL, estimasi tidak tersedia (422, pesan "Harga gedung ini by request").
- Hasil selalu diberi label "Perkiraan, harga akhir mengikuti pengelola".
- Batas input: durasi `durasi_minimal` s.d. 30, jumlah tamu 1 s.d. 10.000, qty 1 s.d. 1.000.
- Durasi di bawah `durasi_minimal` gedung ditolak server (422, pesan "Minimal sewa {n} {satuan}"). Di UI, nilai awal durasi = `durasi_minimal` dan tombol minus nonaktif di batas itu.

### BR-02 Prioritas kanal kontak
| Urutan | Kanal | Syarat tampil sebagai tombol utama | Label tombol |
|---|---|---|---|
| 1 | `url_booking` | Terisi | "Booking di situs resmi" |
| 2 | `url_website` | Terisi dan booking kosong | "Kunjungi situs resmi" |
| 3 | `kontak_wa` | Terisi dan dua di atas kosong | "Hubungi via WhatsApp" |
| 4 | `kontak_telepon` | Hanya ini yang ada | "Telepon pengelola" (`tel:` link) |

- Kanal selain tombol utama tetap ditampilkan sebagai tombol sekunder. Instagram selalu sekunder.
- WhatsApp tetap ditampilkan sebagai tombol sekunder walaupun ada link booking, karena calon penyewa sering ingin bertanya dulu.
- Gedung `publish` wajib punya minimal 1 dari: `url_booking`, `url_website`, `kontak_wa`, `kontak_telepon`.

### BR-03 Pencatatan klik
- Dicatat: `gedung_id`, `kanal` (booking, website, whatsapp, telepon, instagram), `dengan_estimasi` (boolean), `created_at`.
- Tidak dicatat: IP, user agent, data pengunjung.
- Rate limit 30 request/menit per IP (IP hanya dipakai untuk throttle di memori/cache, tidak disimpan).
- Pencatatan tidak boleh menghambat pengalihan: link tetap terbuka walau pencatatan gagal.

### BR-04 Data gedung
- Slug unik dari nama gedung.
- `kapasitas_min` <= `kapasitas_max`.
- Gedung `publish` wajib punya minimal 1 foto, 1 jenis acara, dan 1 kanal kontak.
- No. WhatsApp dan telepon disimpan format `62xxx` tanpa `+`.
- URL harus diawali `http://` atau `https://` (mencegah `javascript:` dan sejenisnya).
- `sumber_id` unik jika terisi (dipakai upsert import).

### BR-05 Perbandingan
- Maksimal 3 gedung. Menambah gedung ke-4 menampilkan pesan, bukan mengganti otomatis.
- Gedung yang sudah tidak `publish` otomatis hilang dari daftar bandingkan saat dimuat.
- Sorotan nilai terbaik: harga minimal sewa terendah, kapasitas terbesar, jumlah fasilitas terbanyak. Harga hanya dibandingkan antar gedung dengan satuan yang sama; gedung "by request" tidak ikut disorot.

## 6. Kebutuhan non-fungsional
| ID | Kategori | Kebutuhan |
|---|---|---|
| NFR-01 | Performa | Respons API daftar gedung < 500 ms di lingkungan lokal dengan 100 data |
| NFR-02 | Performa | Query daftar memakai eager loading (tanpa N+1) dan index pada kolom filter |
| NFR-03 | Keamanan | Password di-hash bcrypt (default Laravel) |
| NFR-04 | Keamanan | Semua request POST/PUT/PATCH/DELETE memakai CSRF token |
| NFR-05 | Keamanan | Validasi server-side di semua input (Form Request), output di-escape Blade `{{ }}` |
| NFR-06 | Keamanan | Upload file dibatasi tipe MIME & ukuran; disimpan dengan nama acak |
| NFR-07 | Keamanan | Rate limit login (5/menit) dan pencatatan klik (30/menit) |
| NFR-08 | Privasi | Pencatatan klik tidak menyimpan data pribadi pengunjung |
| NFR-09 | Usability | Responsif pada lebar 360 px, 768 px, 1366 px |
| NFR-10 | Usability | Indikator loading saat AJAX, pesan error Bahasa Indonesia |
| NFR-11 | Kompatibilitas | Chrome, Firefox, Edge versi terbaru |
| NFR-12 | Maintainability | Logika estimasi dan prioritas kanal masing-masing di satu Service class |
| NFR-13 | Lisensi | Atribusi OpenStreetMap ditampilkan di footer (syarat ODbL) |

## 7. Batasan desain
- Backend: Laravel (versi yang didukung PHP di XAMPP kalian), MySQL.
- Frontend: Blade + Bootstrap 5 + jQuery + AJAX.
- Pengumpulan data: skrip Python terpisah, tidak dijalankan dari aplikasi.
