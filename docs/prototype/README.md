# Prototype (acuan visual saja)

Sumber: Figma Make "Gedung Inn Venue Platform" (dibuat teman tim dengan Figma AI).
Prototype ini React. **Jangan port kodenya.** Pakai untuk layout, warna, teks, dan alur, lalu tulis ulang dengan Blade + Bootstrap 5 + jQuery.
Perbedaan wajib dari prototype ada di `docs/10-GAP-PROTOTYPE.md`.

## Isi `screens/`
| File | Halaman | Dipakai di sprint |
|---|---|---|
| `HomeScreen-1.png` | Beranda: navbar, hero + pencarian, strip keunggulan | S5-3 (home), S1-3 (navbar) |
| `HomeScreen-2.png` | Katalog: sidebar filter + grid card gedung | S1-3, S1-4 |
| `HomeScreen-3.png` | Akhir katalog, ajakan bandingkan, footer | S1-3, S1-4 |
| `HomeScreen-Bandingkan.png` | Floating bar bandingkan (maks 3) | S3-2 |
| `BandingkanScreen-1.png` | Bandingkan kosong (empty state) | S3-3 |
| `BandingkanScreen-2.png` | Tabel bandingkan bagian atas + sorotan nilai terbaik | S3-3 |
| `BandingkanScreen-3.png` | Tabel bandingkan bagian bawah: fasilitas, layanan, kontak | S3-3 |
| `AdminPage-1.png` | Login admin dua kolom | S2-3 |
| `AdminPage-2.png` | Dashboard admin | S5-1 |
| `AdminPage-3.png` | Kelola gedung (tabel) | S2-4 |
| `AdminPage-4.png` | Impor CSV | S4-5 |
| `AdminPage-5.png` | Master data (tab kategori, fasilitas, jenis acara) | S3-7 |

**Belum ada screenshot** untuk: halaman detail gedung (galeri, kontak, peta), widget estimasi, form tambah/edit gedung, dan tampilan HP. Kalau sempat, tambahkan sebelum Sprint 2. Kalau tidak, ikuti deskripsi komponen di `docs/CLAUDE.md` (galeri 1 besar + 3 kecil, kartu estimasi sticky di kanan).

`code/` masih kosong: kode export Figma Make tidak wajib, screenshot sudah cukup sebagai acuan.

## Palet warna (diambil dari piksel screenshot)
Sudah diterapkan di `resources/scss/app.scss` sebagai variabel Bootstrap dan CSS variable `--gi-*`.

| Token | Hex | Dipakai untuk |
|---|---|---|
| `--gi-hijau` | `#1F4D3A` | Logo, tombol utama, harga, link aktif |
| `--gi-hijau-muda` | `#EEF2E8` | Kotak info, menu admin aktif, ikon kartu |
| `--gi-hero` | `#EEF1E9` | Latar hero beranda |
| `--gi-krem` | `#F7F6F2` | Latar halaman |
| `--gi-amber` | `#E8B04B` | Tombol "Bandingkan sekarang" |
| `--gi-amber-muda` | `#FCF4E4` | Tombol "+ Bandingkan" di kartu |
| `--gi-amber-teks` | `#99722F` | Teks di atas amber muda |
| `--gi-sorotan` | `#FCF2DD` | Sorotan nilai terbaik di tabel bandingkan |
| `--gi-teks` | `#1A1A1A` | Judul dan teks utama |
| `--gi-teks-redup` | `#6E6D62` | Deskripsi, label sekunder |

Font judul di prototype bergaya geometric sans (mirip Plus Jakarta Sans), teks isi mirip Inter [dugaan, belum dicek dari kode]. Sementara aplikasi memakai font sistem.

## Catatan saat meniru tampilan
- Logo "gedunginn." dengan ikon gedung dalam kotak hijau rounded.
- Kartu putih, sudut membulat besar, bayangan tipis; badge kategori di pojok kiri atas foto.
- Tombol kartu: "Lihat Detail" (outline hijau) + "+ Bandingkan" (amber muda).
- Jangan bawa dari prototype (lihat `docs/10-GAP-PROTOTYPE.md` bagian 3): kotak "Akun demo" di login, nama gedung asli dengan harga/kontak karangan, klaim "Harga transparan", label "Harga per jam" yang tetap (harus mengikuti `satuan_harga`), dan tombol "Hubungi Pengelola" + "Website Resmi" yang setara (harus mengikuti prioritas BR-02).
