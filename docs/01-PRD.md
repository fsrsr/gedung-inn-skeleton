# 01 - PRD (Product Requirements Document) Gedung Inn

| Item | Isi |
|---|---|
| Produk | Gedung Inn: platform pencarian, perbandingan, dan estimasi biaya sewa gedung serbaguna Kota Bandung |
| Tim | Kelompok 1 / IT-48-03: Faishal Subkhan Ramadhan, Rendra Ilham Saputra, Ja'far Anafa Pulungan |
| Mata kuliah | Web Programming, dosen Gun Gun Maulana, S.Pd., M.T. |
| Status | Draft v1.1 (konsep redirect ke kanal resmi, tanpa form inquiry) |

## 1. Masalah
Calon penyewa gedung di Bandung harus mencari di banyak kanal, menghubungi pengelola satu per satu, dan membandingkan manual. Informasi harga dan kapasitas tersebar dan sering kedaluwarsa.

## 2. Tujuan produk
1. Satu tempat untuk menemukan gedung serbaguna di Bandung.
2. Membandingkan sampai 3 gedung berdampingan.
3. Memberi perkiraan biaya sebelum menghubungi pengelola.
4. Mengarahkan calon penyewa ke kanal resmi pengelola (booking resmi, website, WhatsApp) dengan membawa konteks estimasi.

Gedung Inn **tidak** menangani pemesanan. Transaksi sepenuhnya terjadi di kanal milik pengelola.

## 3. Pengguna
| Persona | Kebutuhan | Contoh |
|---|---|---|
| Calon penyewa (tamu, tanpa login) | Cari gedung sesuai kapasitas, budget, lokasi, lalu langsung hubungi pengelola | Panitia wisuda himpunan, pasangan yang mau nikah, EO kecil |
| Admin | Mengisi dan menjaga data tetap benar, melihat gedung mana yang paling diminati | Anggota tim / pengelola platform |
| Pengelola gedung (bukan pengguna sistem) | Menerima calon penyewa lewat kanal yang sudah mereka pakai | Website booking, WhatsApp admin gedung |

## 4. Ruang lingkup (MVP)

### Masuk lingkup
| Kode | Fitur | Prioritas |
|---|---|---|
| F-01 | Katalog gedung dengan pagination | Must |
| F-02 | Pencarian kata kunci + filter (kategori, kecamatan, jenis acara, rentang harga, kapasitas, fasilitas) via AJAX | Must |
| F-03 | Sorting (harga termurah, kapasitas terbesar, terbaru) | Should |
| F-04 | Halaman detail gedung (galeri foto, fasilitas, layanan tambahan, peta, sumber data, tanggal verifikasi) | Must |
| F-05 | Perbandingan maksimal 3 gedung (disimpan di localStorage) | Must |
| F-06 | Estimasi biaya (durasi + jumlah tamu + layanan tambahan) | Must |
| F-07 | Tombol kontak utama dengan prioritas: booking resmi > website > WhatsApp > telepon; kanal lain sebagai tombol sekunder | Must |
| F-08 | Pesan WhatsApp terisi otomatis, menyertakan rincian estimasi jika sudah dihitung | Must |
| F-09 | Pencatatan klik kanal kontak (tanpa data pribadi pengunjung) | Must |
| F-10 | Login / logout admin | Must |
| F-11 | CRUD gedung + upload foto + layanan tambahan + kanal kontak | Must |
| F-12 | CRUD master data (kategori, jenis acara, fasilitas) | Must |
| F-13 | Import CSV gedung (upsert berdasarkan `sumber_id`) + laporan baris gagal | Must |
| F-14 | Statistik kontak: klik per gedung, per kanal, per rentang tanggal | Must |
| F-15 | Dashboard admin (jumlah gedung, klik minggu ini, top 5 gedung, gedung belum diverifikasi > 90 hari) | Should |
| F-16 | Skrip Python pengumpulan data dari OpenStreetMap (di luar aplikasi) | Must |
| F-17 | Grafik klik 30 hari terakhir di dashboard | Could |
| F-18 | Export statistik klik ke CSV | Could |

### Di luar lingkup
Booking, pembayaran, form inquiry/permintaan sewa, cek ketersediaan real-time, akun pengelola, ulasan pengguna, kota selain Bandung, scraping dari dalam aplikasi.

## 5. User story utama
- Sebagai calon penyewa, aku mau memfilter gedung berkapasitas minimal 300 orang di bawah Rp15 juta, supaya tidak buang waktu ke gedung yang tidak cocok.
- Sebagai calon penyewa, aku mau membandingkan 3 gedung dalam satu tabel, supaya cepat memutuskan.
- Sebagai calon penyewa, aku mau tahu perkiraan total biaya termasuk layanan tambahan, supaya bisa menyusun anggaran.
- Sebagai calon penyewa, aku mau satu tombol yang langsung membawaku ke tempat booking resmi atau WhatsApp pengelola, dengan pesan yang sudah berisi detail acaraku, supaya tidak perlu mengetik ulang.
- Sebagai admin, aku mau mengimpor puluhan gedung sekaligus dari CSV dan tahu baris mana yang gagal.
- Sebagai admin, aku mau tahu gedung mana yang paling sering dihubungi, supaya bisa memprioritaskan verifikasi datanya.

## 6. Ukuran keberhasilan (untuk demo)
| Metrik | Target |
|---|---|
| Gedung terverifikasi di database | >= 40 gedung, >= 10 kecamatan |
| Gedung dengan harga lengkap | >= 20 |
| Gedung dengan minimal 1 kanal kontak aktif | 100% gedung publish |
| Foto per gedung | >= 3 |
| Waktu respon AJAX filter (lokal) | < 500 ms |
| Kasus uji black box lulus | 100% kasus Must |
| Alur demo end-to-end (cari, filter, compare, estimasi, klik WA, admin lihat statistik) | Berjalan tanpa error |

## 7. Asumsi dan risiko
| Risiko | Dampak | Mitigasi |
|---|---|---|
| Data harga gedung tidak tersedia publik | Fitur estimasi kosong | `harga_mulai` nullable, label "Harga by request", target minimal 20 gedung berharga |
| Coverage OSM untuk gedung serbaguna Bandung tipis | Kandidat sedikit | Tambah kandidat dari pencarian manual; skrip hanya alat bantu |
| Link booking / nomor WA sudah mati | Pengguna kecewa, kredibilitas turun | Cek saat verifikasi, tampilkan tanggal verifikasi, badge > 90 hari di admin |
| Pengumpulan data molor | Demo dengan data dummy | Mulai di Sprint 0, paralel dengan setup |
| Fitur admin terasa tipis tanpa inquiry | Nilai aspek CRUD/AJAX kurang | Statistik klik + CRUD master + import upsert + kelola foto |
