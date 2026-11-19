# 00 - Review Proposal Gedung Inn (Kelompok 1 / IT-48-03)

Dokumen ini berisi catatan celah di proposal dan perbaikan yang **sudah diterapkan** di dokumen 01 sampai 07. Kalau proposal masih bisa direvisi, bagian "Revisi di proposal" bisa langsung dipakai.

Label keyakinan:
- **[Yakin]** = ada bukti jelas di proposal / dokumentasi resmi
- **[Dugaan kuat]** = sangat mungkin benar, belum dicek langsung
- **[Nebak]** = mengisi celah, perlu dikonfirmasi tim

## Status (update 19 Nov 2026)
Tim memutuskan: tanpa booking dan tanpa form inquiry, calon penyewa diarahkan ke kanal resmi pengelola (booking resmi > website > WhatsApp > telepon), dan data dikumpulkan semi-otomatis dari OpenStreetMap lalu dikurasi manual.

| Poin | Status |
|---|---|
| A1 Inquiry tidak sampai ke pengelola | **Selesai**: diganti pengalihan ke kanal resmi + pencatatan klik. Saran WA/email notifikasi di bawah tidak dipakai lagi |
| A2 Model harga estimasi | Diterapkan di SRS BR-01 |
| A3 Data kedaluwarsa | Diterapkan (`terakhir_diverifikasi`, `sumber_data`) |
| A4 Tabel lokasi & jenis acara | Diterapkan di ERD |
| B1 Metode | Usulan sprint, teks di `08-REVISI-PROPOSAL.md` |
| B2 Endpoint | Tabel baru di `08-REVISI-PROPOSAL.md` |
| B4 Spam inquiry | Tidak relevan lagi; diganti rate limit pencatatan klik |
| Batasan "tidak scraping" | Direvisi: skrip OSM terpisah dari aplikasi, lihat `09-PENGUMPULAN-DATA.md` |

Teks pengganti untuk proposal ada di `08-REVISI-PROPOSAL.md`.

---

## A. Masalah besar (wajib dibereskan sebelum ngoding)

### A1. Inquiry "diteruskan ke pengelola", padahal pengelola tidak punya akun dan tidak ada jalur pengirimannya [Yakin]
- UC-06 bilang inquiry *diteruskan ke pengelola gedung*. Batasan Masalah no. 4 bilang pengelola *tidak punya akun*. Flowchart 3.3 cuma berhenti di "simpan ke database".
- Artinya: inquiry masuk ke DB, admin bisa lihat, tapi **pengelola tidak pernah menerima apa pun**. Fitur inti yang jadi "pengganti booking" putus di tengah.
- **Perbaikan (dipakai di dokumen ini):**
  1. Inquiry disimpan ke DB dengan kode unik (`INQ-20261201-0007`).
  2. Setelah tersimpan, pengunjung diberi tombol **"Lanjutkan via WhatsApp"** berisi pesan otomatis (`https://wa.me/62xxx?text=...`) ke nomor pengelola, lengkap dengan kode inquiry.
  3. Opsional: kalau gedung punya email, sistem kirim email notifikasi ke pengelola (Laravel Mail, pakai Mailtrap saat development).
  4. Admin tetap memantau dan mengubah status (baru, diproses, selesai, dibatalkan).
- **Revisi di proposal:** ubah deskripsi UC-06 jadi "Mengirim inquiry yang disimpan sistem lalu diteruskan ke pengelola melalui tautan WhatsApp dan/atau email notifikasi".

### A2. Estimasi biaya tidak punya model harga [Yakin]
- Proposal menyebut "durasi sewa dan layanan tambahan", tapi struktur tabel (gedung, kategori, fasilitas, gambar, inquiry, admin) **tidak punya tabel layanan tambahan** dan tidak menjelaskan harga itu per jam, per sesi, atau per hari.
- Banyak gedung di Bandung tidak mencantumkan harga publik [Dugaan kuat]. Kalau `harga` wajib diisi, data kalian akan kosong atau dikarang.
- **Perbaikan:** tambah tabel `layanan_tambahan` (per gedung), kolom `satuan_harga` (jam / sesi / hari / paket), `harga_mulai` boleh NULL, dan rumus estimasi yang jelas (lihat SRS bagian 4). Gedung tanpa harga tetap tampil dengan label "Harga by request" dan tombol estimasi disembunyikan.

### A3. Masalah "informasi kedaluwarsa" di latar belakang tidak diselesaikan oleh solusinya [Yakin]
- Latar belakang mengkritik media sosial yang harganya tidak diperbarui. Tapi Gedung Inn juga diisi manual oleh admin, jadi masalah yang sama akan terjadi.
- **Perbaikan murah:** kolom `terakhir_diverifikasi` (tanggal) + `sumber_data` (URL), ditampilkan di detail gedung ("Data diverifikasi 12 Des 2026"). Gedung yang lebih dari 90 hari tidak diverifikasi diberi badge di dashboard admin. Ini tidak menyelesaikan 100%, tapi jujur ke pengguna dan bisa dipertahankan saat presentasi.

### A4. Filter "lokasi" dan "jenis acara" tidak punya tempat di database [Yakin]
- "Kategori" di proposal = jenis gedung (convention hall, open space). Itu beda dengan **jenis acara** (pernikahan, seminar, wisuda). Satu gedung bisa banyak jenis acara, jadi butuh tabel pivot.
- "Lokasi" tanpa data wilayah cuma bisa dicari pakai teks alamat, hasilnya jelek.
- **Perbaikan:** tabel `kecamatan` (30 kecamatan Kota Bandung) dan pivot `gedung_jenis_acara`.

---

## B. Masalah sedang

### B1. Metode Waterfall vs roadmap sprint
Aku tidak setuju pakai Waterfall murni karena kalian 3 orang, waktunya pendek, dan fitur publik bisa dikerjakan paralel dengan admin. Yang aku sarankan: **Iterative-Incremental (Scrum ringan, sprint 1 minggu)**, atau tetap tulis "Waterfall" di proposal tapi tiap tahap dibagi jadi sprint seperti di `06-SPRINT-PLAN.md`. Risiko Waterfall murni: integrasi frontend-backend baru ketemu di minggu terakhir, dan bug AJAX/CSRF/validasi numpuk menjelang demo.

### B2. Tabel endpoint REST belum lengkap [Yakin]
- `PUT/DELETE /api/admin/gedung` butuh `{id}`. `PATCH /api/admin/inquiry` juga.
- UC-11 (kategori & fasilitas) tidak punya endpoint sama sekali.
- Login admin tidak ada di tabel.
- Tidak ada endpoint master data (kategori, kecamatan, jenis acara, fasilitas) untuk isi dropdown filter.
- Upload/hapus foto gedung tidak ada.
- Versi lengkap ada di `04-API-SPEC.md`.

### B3. Autentikasi admin di API belum jelas
Proposal bilang admin pakai middleware autentikasi, tapi endpoint admin ada di `/api/...`. Route `api` di Laravel defaultnya stateless (tidak baca session). Kalau tidak diatur, login admin di halaman Blade tidak akan "terbawa" ke AJAX `/api/admin/*`.
**Perbaikan:** Laravel Sanctum mode SPA (cookie session, same domain) + `statefulApi()` di `bootstrap/app.php` [Dugaan kuat, berlaku Laravel 11 ke atas; cek versi Laravel kalian]. Detail di `05-ARSITEKTUR.md`.

### B4. Form inquiry publik tanpa proteksi spam
Endpoint POST publik tanpa login pasti jadi sasaran spam kalau di-hosting. Minimal: `throttle` (5 request/menit per IP), field honeypot, validasi server-side. Ini juga poin bagus saat ditanya dosen soal keamanan.

### B5. Use case diagram
- Semua use case admin `<<include>>` Login admin. Secara UML ini kurang tepat [Dugaan kuat]: login itu **prasyarat** (precondition), bukan bagian dari perilaku CRUD. Lebih aman: hapus include, tulis "Prasyarat: admin sudah login" di tabel use case.
- Tidak ada use case "Mengelola foto gedung" padahal ada tabel gambar.

### B6. Hak cipta foto
Foto diambil dari "situs pengelola, media sosial". Untuk tugas kuliah biasanya aman, tapi kalau di-hosting publik sebaiknya cantumkan sumber foto per gedung (kolom `sumber_foto` / caption) [Nebak soal kebijakan dosen].

---

## C. Typo dan detail kecil [Yakin]

| Lokasi | Tertulis | Seharusnya |
|---|---|---|
| Tabel 3.2 | Bootsrap | Bootstrap |
| Tabel 3.2 | jQuerry | jQuery |
| Tabel 3.2 | NPM "mengelola dependensi PHP dan JavaScript" | Composer untuk PHP, NPM untuk JavaScript |
| 3.1 | Pressman & Maxxim | Pressman & Maxim |
| 3.1 | "berurutan sera terdokumentasi" | serta |
| Tabel 2.1 | Boking | Booking |
| Tabel 2.1 | MyVenue "Nasional (Pulau Jawa)" | Pilih salah satu, "Nasional" dan "Pulau Jawa" bertentangan |
| 2.7 | Klaim "Tidak Ada" fitur perbandingan di 3 platform | Pastikan sudah dicek ulang di situsnya; kalau ditanya dosen harus bisa ditunjukkan |
| Tabel 3.2 | XAMPP | Cek versi PHP di XAMPP cocok dengan syarat versi Laravel yang dipakai |

## D. Yang perlu ditambahkan ke proposal (kalau masih boleh revisi)
1. Target data: misalnya **minimal 30 gedung nyata**, tersebar di minimal 10 kecamatan, minimal 3 foto per gedung.
2. Kebutuhan non-fungsional (performa, keamanan, responsif), sudah ada di `02-SRS.md`.
3. ERD, sudah ada di `03-ERD.md`.
