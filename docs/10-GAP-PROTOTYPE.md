# 10 - Hasil Cek Prototype Figma Make vs Spesifikasi v1.1

Prototype yang dicek: Figma Make "Gedung Inn Venue Platform", **Version 5**, dicek 19 Nov 2026.
Cara cek: bagian publik dicoba langsung (katalog, filter, bandingkan, detail, estimasi, tampilan HP 375 px). Bagian admin dicek dari kode prototype (`Admin.tsx`), **tidak login** pakai akun demo.

Label: **[Yakin]** dicoba/dilihat langsung, **[Dugaan kuat]** dari kode tapi tidak diklik, **[Nebak]** asumsi.

---

## 0. Hal paling penting: prototype ini React, tubes kalian Laravel + jQuery [Yakin]

Figma Make menghasilkan aplikasi **React + TypeScript** (ada file `src/Admin.tsx`). Proposal mewajibkan **Laravel Blade + Bootstrap + jQuery + AJAX + REST API + MySQL**.

Kalau agent Claude Code disuruh "bangun dari prototype ini", risikonya agent ikut membuat aplikasi React. Hasilnya melanggar materi kuliah dan Batasan Desain di SRS.

**Aturan untuk agent:** prototype dipakai **hanya sebagai acuan visual dan alur** (layout, warna, teks, urutan langkah). Semua kode ditulis ulang ke Blade + Bootstrap 5 + jQuery. Lihat `11-AGENT-BRIEF.md`.

Saran: export kode dari Figma Make (menu download/export kode) dan simpan di repo sebagai `docs/prototype/` (read-only), plus screenshot tiap halaman di `docs/prototype/screens/`. Agent tidak bisa membuka link Figma kalian tanpa akses editor.

---

## 1. Yang sudah sesuai (pertahankan)

| Fitur | Di prototype | Catatan |
|---|---|---|
| Hero + pencarian nama gedung | Ada [Yakin] | |
| Filter harga (slider), kapasitas minimal, kecamatan (checkbox + jumlah), kategori, jenis acara (chip) | Ada [Yakin] | Kecamatan hanya menampilkan yang punya data, bagus |
| Sorting rekomendasi / harga / kapasitas | Ada [Yakin] | |
| Card gedung: foto, kategori, kecamatan, kapasitas, harga mulai, tombol detail + bandingkan | Ada [Yakin] | |
| Bandingkan maks 3 + floating bar + toast "Maksimal 3 gedung" | Ada [Yakin] | Tetap tersimpan setelah halaman di-reload |
| Tabel bandingkan + sorotan "nilai terbaik per kriteria" | Ada [Yakin] | **Belum ada di SRS, aku tambahkan** |
| Baris "Harga minimal sewa" (harga x minimal jam) di bandingkan | Ada [Yakin] | Ide bagus, **aku tambahkan ke spesifikasi** |
| Detail: galeri 4 foto, deskripsi, cocok untuk acara, fasilitas, layanan tambahan | Ada [Yakin] | |
| Estimasi live: durasi +/- , centang layanan, rincian per item, total | Ada [Yakin] | Hitungan benar: 4 jam + 4 layanan = Rp7.450.000 |
| Tombol WA (`wa.me` + pesan terisi) dan website, buka tab baru `rel="noopener noreferrer"` | Ada [Yakin] | |
| Disclaimer "estimasi adalah perkiraan, transaksi di luar Gedung Inn" | Ada [Yakin] | |
| Responsif HP, tabel bandingkan bisa digeser horizontal | Ada [Yakin] | |
| Admin: login, dashboard, kelola gedung (cari, filter kategori, tambah, edit, hapus + konfirmasi), master data, impor CSV dengan pratinjau + unduh template | Ada [Dugaan kuat] | |
| Validasi form admin: wajib isi, angka > 0, WA 10-13 digit, URL harus http/https | Ada [Dugaan kuat] | Sesuai BR-04 |

## 2. Yang belum ada atau beda dengan v1.1

Urutan dari yang paling berpengaruh ke nilai dan konsep.

### P0: wajib ada (inti konsep)

| # | Gap | Prototype sekarang | Yang harus dibuat | Rujukan |
|---|---|---|---|---|
| G1 | Pesan WA **tidak membawa estimasi** | Pesan WA selalu teks umum walau estimasi sudah dihitung [Yakin] | Setelah estimasi dihitung, link WA diganti pesan berisi durasi, layanan, total estimasi (dan tanggal rencana jika diisi) | FR-13, API `/estimasi` -> `whatsapp_url` |
| G2 | **Tidak ada prioritas kanal** | Selalu 2 tombol setara: "Hubungi Pengelola" (WA) + "Website Resmi" [Yakin] | 1 tombol utama sesuai prioritas booking > website > WA > telepon, sisanya tombol sekunder | BR-02 |
| G3 | Kanal **booking, telepon, Instagram** tidak ada | Form admin hanya `kontak_nama`, `kontak_wa`, `website_resmi` [Dugaan kuat] | Tambah field `url_booking`, `kontak_telepon`, `instagram` | ERD gedung |
| G4 | **Pencatatan klik + statistik** tidak ada | Admin tidak punya menu statistik; dashboard hanya total gedung per kategori [Dugaan kuat] | `POST /klik` via sendBeacon, halaman Statistik Kontak, dashboard top 5 + klik 7 hari | FR-14, FR-29, FR-33, UC-10 |
| G5 | Estimasi boleh **di bawah minimal sewa** | Minimal sewa 4 jam, tapi durasi bisa diturunkan ke 3 dan total tetap dihitung Rp4.500.000 [Yakin] | Durasi minimal = `durasi_minimal`; tombol minus nonaktif di batas; server juga menolak | BR-01 (direvisi) |
| G6 | **Sumber data & tanggal verifikasi** tidak tampil | Tidak ada di detail, tidak ada di form admin [Yakin] | Tampilkan "Data diverifikasi {tanggal} · Sumber" di detail; field `sumber_data`, `sumber_id`, tombol "Tandai terverifikasi" di admin | FR-06, FR-26 |

### P1: penting (dinilai dosen / dipakai di demo)

| # | Gap | Yang harus dibuat | Rujukan |
|---|---|---|---|
| G7 | Model harga hanya **per jam** | Pakai `satuan_harga` (jam/sesi/hari/paket) + `durasi_minimal`. Label "/jam" di UI jadi dinamis. Banyak gedung nikah di Bandung pakai harga per sesi atau paket [Dugaan kuat] | ERD, BR-01 |
| G8 | Tidak ada state **"Harga by request"** | Card dan detail tanpa harga: label "Harga by request", widget estimasi diganti tombol kontak saja, ikut tersaring keluar saat filter harga dipakai | BR-01, TC-12 |
| G9 | Estimasi tidak punya **jumlah tamu** | Input jumlah tamu (untuk layanan per_orang dan peringatan kapasitas) + tanggal rencana opsional (untuk pesan WA) | FR-09, FR-11 |
| G10 | Satuan layanan hanya `per_jam` dan `sekali` | Tambah `per_orang`, `per_unit` (+ qty). `sekali` = `per_acara` | BR-01 |
| G11 | **Status draft/publish** tidak ada | Toggle status di form + badge di tabel admin; katalog hanya tampilkan publish | FR-23, BR-04 |
| G12 | Foto via **URL**, bukan upload | Upload file (jpg/png/webp, maks 2 MB), urutkan, pilih cover | FR-32, UC-12 |
| G13 | Template CSV terlalu sempit: `nama,kategori,kecamatan,kapasitas,harga_per_jam,minimal_jam,kontak_nama,kontak_wa,website_resmi` [Dugaan kuat] | Pakai template di `03-ERD.md` (+ `durasi_minimal`), upsert berdasarkan `sumber_id`, laporan dibuat/diperbarui/gagal | FR-27 |
| G14 | **Filter fasilitas** tidak ada | Checkbox fasilitas (AND) di sidebar | FR-03 |
| G15 | Filter **tidak tersimpan di URL** (routing pakai `#hash`) | Query string `?kecamatan=..&kapasitas=..` supaya bisa dibagikan | FR-04 |
| G16 | Footer tanpa **atribusi OSM** | "© OpenStreetMap contributors" + disclaimer harga | FR-16 (syarat lisensi) |

### P2: bagus kalau sempat

| # | Gap | Saran |
|---|---|---|
| G17 | Tidak ada peta di detail | Embed peta OSM/Leaflet dari `latitude`, `longitude` |
| G18 | Belum ada pagination | Data demo 8; dengan 40 gedung perlu pagination AJAX atau "Muat lebih banyak" |
| G19 | Master jenis acara di admin belum pasti ada | Pastikan master data mencakup kategori, kecamatan, jenis acara, fasilitas |

## 3. Hal di prototype yang **jangan dibawa** ke versi asli

| Hal | Kenapa |
|---|---|
| Akun demo `admin@gedunginn.id / admin123` ditampilkan di halaman login | Di aplikasi asli, kredensial dari `.env` + seeder, tidak pernah tampil di UI |
| Nama gedung asli (Graha Manggala Siliwangi, Sasana Budaya Ganesha, dll) dengan **harga dan kontak karangan** | Saat demo terlihat seperti data asli padahal fiktif. Data seeder: pakai nama fiktif, atau data asli hasil kurasi lengkap dengan sumbernya |
| Klaim "Harga transparan" di hero | Bertentangan dengan disclaimer "harga perkiraan". Ganti misalnya "Estimasi biaya sebelum menghubungi" |
| Kotak kuning "Data contoh prototipe: nomor WhatsApp hanya untuk simulasi" | Hanya untuk prototype |
| Penyimpanan data di state browser ("Data tersimpan selama sesi") | Di aplikasi asli semua lewat API + MySQL |

## 4. Perubahan spesifikasi akibat review ini
Sudah aku terapkan ke dokumen:
- `03-ERD.md`: kolom `gedung.durasi_minimal` (dalam satuan harga, default 1).
- `02-SRS.md`: BR-01 durasi minimal; FR-08 sorotan nilai terbaik + baris harga minimal sewa; BR-05 aturan sorotan.
- `07-TEST-PLAN.md`: TC-21 (durasi di bawah minimal), TC-22 (sorotan nilai terbaik).
