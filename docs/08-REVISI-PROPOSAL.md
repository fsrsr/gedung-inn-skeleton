# 08 - Teks Revisi Proposal (siap tempel)

Keputusan yang mendasari revisi ini:
1. Tidak ada booking dan tidak ada form inquiry. Calon penyewa diarahkan ke kanal resmi pengelola dengan urutan: **situs booking resmi > situs web resmi > WhatsApp > telepon**.
2. Data dikumpulkan **semi-otomatis**: skrip terpisah (Python) mengambil data dasar dari OpenStreetMap, lalu harga, kapasitas, dan fasilitas dilengkapi manual, kemudian dimasukkan lewat import CSV. Aplikasi web sendiri tidak melakukan scraping.
3. Klik ke kanal kontak dicatat untuk statistik admin (pengganti fitur kelola inquiry).

Bagian yang tidak disebut di bawah tidak perlu diubah.

---

## Judul
Ganti:
> Gedung Inn — Platform Discovery & Comparison Gedung Serbaguna di Kota Bandung dengan Sistem Inquiry Terintegrasi

Menjadi:
> **Gedung Inn: Platform Pencarian, Perbandingan, dan Estimasi Biaya Sewa Gedung Serbaguna di Kota Bandung**

## 1.1 Latar Belakang (paragraf terakhir)
> Berdasarkan latar belakang tersebut, penulis mengajukan sebuah aplikasi web bernama Gedung Inn sebagai platform pencarian dan perbandingan gedung serbaguna di Kota Bandung. Aplikasi ini menyediakan katalog gedung yang dapat difilter berdasarkan harga, kapasitas, lokasi, jenis acara, dan fasilitas; fitur perbandingan antar gedung; serta estimasi biaya sewa. Aplikasi tidak menangani pemesanan secara langsung, melainkan mengarahkan calon penyewa ke kanal resmi milik pengelola, yaitu situs pemesanan, situs web, atau WhatsApp, dengan membawa informasi estimasi biaya yang sudah dihitung. Setiap data gedung juga mencantumkan sumber dan tanggal terakhir diverifikasi agar calon penyewa mengetahui kemutakhiran informasinya. Dengan demikian, aplikasi ini diharapkan dapat mempermudah masyarakat dalam menemukan, membandingkan, dan menghubungi pengelola gedung serbaguna di Bandung secara efisien.

## 1.2 Rumusan Masalah (no. 3)
> 3. Bagaimana mengarahkan calon penyewa ke kanal resmi pengelola gedung (situs pemesanan, situs web, atau WhatsApp) beserta informasi estimasi biaya, sebagai pengganti sistem pemesanan langsung?

## 1.3 Tujuan (no. 4)
> 4. Menyediakan tautan ke kanal resmi pengelola dengan urutan prioritas situs pemesanan resmi, situs web resmi, lalu WhatsApp, sehingga proses pemesanan tetap dilakukan langsung antara calon penyewa dan pengelola.

## 1.4 Manfaat (no. 2)
> 2. Bagi pengelola gedung: meningkatkan visibilitas dan menerima calon penyewa melalui kanal yang sudah mereka gunakan, tanpa perlu mendaftar atau mempelajari sistem baru.

## 1.5 Batasan Masalah
> 1. Cakupan wilayah: gedung serbaguna, convention hall, ballroom, aula, dan open space yang berlokasi di Kota Bandung, dengan target minimal 40 gedung yang terverifikasi.
> 2. Data awal gedung (nama, alamat, koordinat, dan kontak) dikumpulkan menggunakan skrip terpisah dari sumber data berlisensi terbuka OpenStreetMap. Data harga, kapasitas, fasilitas, dan layanan tambahan dilengkapi serta diverifikasi secara manual dari situs resmi atau media sosial pengelola, lalu dimasukkan melalui fitur import CSV. Aplikasi web tidak melakukan scraping otomatis terhadap situs pihak ketiga.
> 3. Fitur pemesanan, pembayaran daring, formulir permintaan sewa, dan pengecekan ketersediaan secara real-time tidak termasuk dalam ruang lingkup. Proses pemesanan dilakukan langsung melalui kanal resmi pengelola.
> 4. Sistem hanya memiliki satu jenis pengguna terautentikasi, yaitu admin; pengelola gedung tidak memiliki akun tersendiri.
> 5. Aplikasi berbasis web dan dioptimalkan untuk perangkat desktop serta responsif pada perangkat seluler.
> 6. Harga dan estimasi biaya bersifat perkiraan berdasarkan informasi publik yang terakhir diverifikasi. Gedung yang tidak mencantumkan harga secara publik tetap ditampilkan tanpa fitur estimasi.

## Tabel 2.1 Perbandingan Produk
- Baris "Booking Online", kolom Gedung Inn: **Dialihkan ke kanal resmi pengelola**
- Tambah baris "Sumber & tanggal verifikasi data": MyVenue.id / Xwork.co / Sewabmn: isi sesuai pengecekan kalian, Gedung Inn: **Ada**
- Perbaiki: "Boking" jadi "Booking"; "Nasional (Pulau Jawa)" pilih salah satu.

## 2.x Tambahan landasan teori (opsional, satu paragraf)
> **OpenStreetMap.** OpenStreetMap adalah basis data geografis terbuka yang dikembangkan secara kolaboratif dan dapat digunakan dengan lisensi Open Database License (ODbL) dengan syarat mencantumkan atribusi. Data dapat diambil melalui Overpass API menggunakan kueri berdasarkan wilayah dan tag. Gedung Inn memanfaatkan OpenStreetMap sebagai sumber data awal lokasi gedung.

## 3.1 Tahap Pengerjaan (paragraf pembuka)
Pilih salah satu.

**Versi A (disarankan): iterative-incremental**
> Pengembangan aplikasi web Gedung Inn menggunakan pendekatan iterative-incremental dengan siklus (sprint) satu minggu (Pressman & Maxim, 2020). Pendekatan ini dipilih agar setiap fitur dapat dibangun, diintegrasikan, dan diuji secara bertahap, sehingga kesalahan integrasi antara frontend dan backend dapat ditemukan lebih awal. Setiap sprint diakhiri dengan peninjauan hasil oleh seluruh anggota tim. Tahapan pengerjaan adalah sebagai berikut:

**Versi B: tetap Waterfall** (kalau dosen mewajibkan). Pakai paragraf lama, perbaiki "Maxxim" jadi "Maxim" dan "sera" jadi "serta".

## 3.1.1 Tahap 1 Analisis kebutuhan dan pengumpulan data
> Mengidentifikasi kebutuhan fungsional dan non-fungsional berdasarkan permasalahan pada latar belakang. Pada tahap ini juga dilakukan pengumpulan data gedung dalam tiga langkah: (1) mengambil data dasar gedung di wilayah Kota Bandung dari OpenStreetMap melalui Overpass API menggunakan skrip Python; (2) melengkapi dan memverifikasi data harga, satuan sewa, kapasitas, fasilitas, layanan tambahan, foto, serta kanal kontak resmi (situs pemesanan, situs web, WhatsApp) dari situs atau media sosial pengelola; dan (3) menyusun data ke dalam format CSV sesuai templat import aplikasi. Setiap data dicatat sumber dan tanggal verifikasinya.

## 3.1.2 Tahap 2 Perancangan sistem
Ganti daftar tabel menjadi:
> ...struktur tabel MySQL (gedung, kategori, kecamatan, jenis acara, fasilitas, gambar gedung, layanan tambahan, klik kontak, log import, dan pengguna admin)...

## 3.1.3 Tahap 3 Implementasi backend
> Membangun logika aplikasi menggunakan Laravel, meliputi migration, model Eloquent, controller, routing, middleware autentikasi admin, validasi input, fitur CRUD data gedung dan data master, import CSV, perhitungan estimasi biaya, pencatatan klik kanal kontak, serta penyediaan REST API.

## 3.1.4 Tahap 4 Implementasi frontend
> ...JavaScript/jQuery dan AJAX digunakan agar pencarian, filter, perbandingan, estimasi biaya, dan pencatatan klik kanal kontak berjalan tanpa memuat ulang halaman.

## 3.1.5 Tahap 5 Pengujian
> Melakukan pengujian black box terhadap seluruh fitur utama (pencarian dan filter, perbandingan, estimasi biaya, pengalihan ke kanal kontak, statistik kontak, serta CRUD dan import data oleh admin)...

## Tabel 3.1 Rancangan Endpoint REST API (pengganti)
| Method | Endpoint | Fungsi | Akses |
|---|---|---|---|
| GET | /api/v1/gedung | Daftar gedung dengan filter harga, kapasitas, lokasi, jenis acara, dan fasilitas | Publik |
| GET | /api/v1/gedung/{slug} | Detail satu gedung beserta kanal kontak utama | Publik |
| GET | /api/v1/bandingkan?ids=1,2,3 | Data gedung untuk tabel perbandingan | Publik |
| POST | /api/v1/estimasi | Menghitung estimasi biaya sewa dan membuat tautan WhatsApp berisi estimasi | Publik |
| POST | /api/v1/klik | Mencatat klik ke kanal kontak gedung | Publik |
| GET | /api/v1/master | Data kategori, kecamatan, jenis acara, dan fasilitas untuk filter | Publik |
| GET, POST, PUT, DELETE | /api/v1/admin/gedung/{id?} | Mengelola data gedung | Admin |
| POST, PATCH, DELETE | /api/v1/admin/gedung/{id}/gambar | Mengelola foto gedung | Admin |
| POST | /api/v1/admin/import | Mengimpor data gedung dari file CSV | Admin |
| GET, POST, PUT, DELETE | /api/v1/admin/{kategori, jenis-acara, fasilitas}/{id?} | Mengelola data master | Admin |
| GET | /api/v1/admin/statistik-klik | Melihat statistik klik kanal kontak per gedung | Admin |

## Tabel 3.2 Software yang Digunakan (baris yang diubah / ditambah)
| Kategori | Software | Fungsi |
|---|---|---|
| Pengelola paket | Composer dan NPM | Composer untuk dependensi PHP, NPM untuk dependensi JavaScript |
| Pengumpulan data | Python dan Overpass API (OpenStreetMap) | Mengambil data awal lokasi gedung di Kota Bandung |
| Pengolahan data | Google Sheets | Melengkapi dan memverifikasi data gedung sebelum diimpor |
| Antarmuka | HTML, CSS, Bootstrap | (perbaiki typo "Bootsrap") |
| Interaktivitas | JavaScript, jQuery, AJAX | (perbaiki typo "jQuerry") |

## 3.3 Use Case
Perubahan di diagram:
- UC-06 diganti **"Menghubungi pengelola melalui kanal resmi"**, tetap `<<extend>>` ke "Melihat detail gedung".
- UC-10 diganti **"Melihat statistik kontak gedung"**.
- Tambah **UC-12 "Mengelola foto gedung"** (Admin).
- Hapus garis `<<include>>` dari use case admin ke "Login admin". Login cukup ditulis sebagai prasyarat di tabel.

Baris tabel 3.3 yang berubah:
| Kode | Use Case | Aktor | Deskripsi |
|---|---|---|---|
| UC-06 | Menghubungi pengelola melalui kanal resmi | Calon Penyewa | Diarahkan ke situs pemesanan resmi, situs web, atau WhatsApp pengelola sesuai ketersediaan; pesan WhatsApp terisi otomatis beserta estimasi biaya jika sudah dihitung |
| UC-10 | Melihat statistik kontak gedung | Admin | Melihat jumlah klik ke kanal kontak per gedung, per jenis kanal, dan per rentang tanggal |
| UC-12 | Mengelola foto gedung | Admin | Mengunggah, mengurutkan, memilih foto sampul, dan menghapus foto gedung |

Tambahkan kalimat di bawah tabel:
> Use case UC-08 sampai UC-12 memiliki prasyarat admin telah berhasil login (UC-07).

## 3.4 Flowchart
Gambar 3.3 diganti menjadi **"Flowchart Estimasi Biaya dan Pengalihan Kontak"**. Gambar ulang di draw.io dari alur berikut:

```mermaid
flowchart TD
    A([Mulai: halaman detail gedung]) --> B{Gedung punya harga?}
    B -- Tidak --> F
    B -- Ya --> C{Ingin hitung estimasi?}
    C -- Tidak --> F
    C -- Ya --> D[Isi durasi, jumlah tamu, layanan tambahan]
    D --> E{Input valid?}
    E -- Tidak --> D
    E -- Ya --> E2[Sistem menghitung dan menampilkan rincian estimasi]
    E2 --> F[Sistem menampilkan tombol kontak utama]
    F --> G{Kanal yang tersedia}
    G -- Situs booking resmi --> H[Buka situs booking di tab baru]
    G -- Situs web resmi --> I[Buka situs web di tab baru]
    G -- WhatsApp --> J[Buka WhatsApp dengan pesan terisi, termasuk estimasi jika ada]
    G -- Telepon saja --> K[Tampilkan nomor telepon]
    H --> L[Sistem mencatat klik]
    I --> L
    J --> L
    K --> L
    L --> M([Selesai])
```

Kalimat pengantar Gambar 3.3:
> Gambar 3.3 menunjukkan alur estimasi biaya dan pengalihan kontak. Estimasi hanya tersedia untuk gedung yang mencantumkan harga. Sistem kemudian menampilkan tombol kontak utama berdasarkan urutan prioritas situs pemesanan resmi, situs web, WhatsApp, dan telepon. Setiap klik dicatat untuk keperluan statistik admin tanpa menyimpan data pribadi pengunjung.

Gambar 3.4 (alur admin): ganti kotak "Lihat & ubah status inquiry (baru / diproses / selesai)" menjadi **"Lihat statistik kontak gedung"**.

## BAB IV Kesimpulan
Ganti poin 4.4:
> 4.4 Menghubungkan calon penyewa dengan pengelola melalui kanal resmi yang sudah digunakan pengelola, disertai informasi estimasi biaya, tanpa harus membangun sistem pemesanan dan pembayaran.

Ganti poin 4.5:
> 4.5 Memudahkan admin memperbarui data gedung melalui fitur CRUD dan import CSV, serta memantau gedung yang paling banyak dihubungi melalui statistik kontak.

Paragraf pengembangan lanjutan:
> Ke depannya, aplikasi ini dapat dikembangkan lebih lanjut, misalnya dengan akun khusus untuk pengelola gedung agar dapat memperbarui datanya sendiri, formulir permintaan sewa terintegrasi, pengecekan ketersediaan tanggal secara langsung, ulasan pengguna, serta perluasan cakupan ke kota lain di luar Bandung.

## Daftar Pustaka (tambahan)
> OpenStreetMap contributors. (2026). *OpenStreetMap*. OpenStreetMap Foundation. https://www.openstreetmap.org

## Typo lain
"Pressman & Maxxim" jadi "Pressman & Maxim"; "berurutan sera terdokumentasi" jadi "serta"; "Table 3.1" jadi "Tabel 3.1".
