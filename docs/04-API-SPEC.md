# 04 - Spesifikasi REST API Gedung Inn

Base URL: `/api/v1`
Format: JSON. Header untuk AJAX: `Accept: application/json`, `X-CSRF-TOKEN` (untuk POST/PUT/PATCH/DELETE).

## 1. Format respons seragam
Sukses:
```json
{
  "success": true,
  "message": "Data gedung berhasil dimuat",
  "data": [ ... ],
  "meta": { "current_page": 1, "per_page": 12, "total": 41, "last_page": 4 }
}
```
Gagal validasi (HTTP 422):
```json
{
  "success": false,
  "message": "Data tidak valid",
  "errors": { "durasi": ["Durasi minimal 1"] }
}
```
Kode status: 200, 201, 204, 401, 403, 404, 419, 422, 429, 500.

## 2. Endpoint publik
| Method | Endpoint | Fungsi | Throttle |
|---|---|---|---|
| GET | `/gedung` | Daftar gedung + filter + sort + pagination | 60/menit |
| GET | `/gedung/{slug}` | Detail gedung + kanal kontak | 60/menit |
| GET | `/bandingkan?ids=1,2,3` | Data tabel perbandingan (maks 3 id) | 60/menit |
| POST | `/estimasi` | Hitung estimasi + buat link WA berisi estimasi | 30/menit |
| POST | `/klik` | Catat klik kanal kontak | 30/menit |
| GET | `/master` | Master data untuk dropdown filter | 60/menit |

### GET /gedung, parameter query
| Param | Tipe | Contoh |
|---|---|---|
| q | string | `q=hall` |
| kategori | slug | `kategori=convention-hall` |
| kecamatan | id | `kecamatan=5` |
| jenis_acara | slug | `jenis_acara=pernikahan` |
| satuan | enum | `jam`, `sesi`, `hari`, `paket` |
| harga_min, harga_max | int, **wajib bersama `satuan`** | `satuan=paket&harga_max=15000000` |
| kapasitas | int (minimal) | `kapasitas=300` |
| fasilitas[] | id, bisa banyak (AND) | `fasilitas[]=1&fasilitas[]=4` |
| sort | enum | `harga_asc`, `harga_desc`, `kapasitas_desc`, `terbaru` |
| page, per_page | int | per_page maks 24 |

Gedung dengan `harga_mulai` NULL tetap muncul kecuali filter `satuan` atau harga diisi; saat sort harga, diletakkan paling akhir.

Harga hanya dibandingkan dalam satuan yang sama (Rp/jam tidak setara Rp/paket):
- `harga_min`/`harga_max` tanpa `satuan` ditolak 422 dengan pesan "Pilih satuan harga terlebih dahulu."
- Sort `harga_asc`/`harga_desc` tanpa filter `satuan` mengelompokkan hasil per satuan (jam, sesi, hari, paket), lalu harga di dalam tiap kelompok.

### GET /gedung/{slug}, potongan respons kanal kontak
```json
"kontak": {
  "utama":   { "kanal": "booking", "label": "Booking di situs resmi", "url": "https://contohhall.id/booking" },
  "sekunder": [
    { "kanal": "whatsapp",  "label": "Tanya via WhatsApp", "url": "https://wa.me/6281234567890?text=..." },
    { "kanal": "instagram", "label": "Instagram",          "url": "https://instagram.com/contohhall" }
  ]
}
```
Disusun server-side oleh `KanalKontakService` sesuai BR-02.

### GET /bandingkan?ids=1,2,3, potongan respons
```json
"data": {
  "gedung": [ { "id": 2, "nama": "...", "harga_minimal_sewa": 900000, "fasilitas": [1, 4], "kanal_tersedia": ["website", "whatsapp"], "kontak": { "utama": { }, "sekunder": [ ] } } ],
  "fasilitas": [ { "id": 1, "nama": "AC" }, { "id": 4, "nama": "Proyektor" } ],
  "sorotan": { "harga_minimal_sewa": [2], "kapasitas": [1], "fasilitas": [2] },
  "tidak_tersedia": [3]
}
```
- Urutan `gedung` mengikuti urutan `ids`. Maks 3 id (422 jika lebih).
- `sorotan` dihitung server (`BandingkanService`, BR-05): harga minimal sewa terendah hanya antar gedung dengan satuan yang sama (minimal 2 gedung), kapasitas terbesar, fasilitas terbanyak. Nilai seri disorot semua; jika semua sama, tidak ada yang disorot.
- `tidak_tersedia`: id yang sudah tidak `publish` atau terhapus, untuk dibuang dari daftar bandingkan di localStorage.

### POST /estimasi
Request:
```json
{
  "gedung_id": 7,
  "durasi": 2,
  "jumlah_tamu": 300,
  "tanggal_rencana": "2027-03-14",
  "layanan": [ { "id": 3, "qty": 1 }, { "id": 5, "qty": 20 } ]
}
```
`tanggal_rencana` opsional (tidak boleh sebelum hari ini), hanya dipakai untuk isi pesan WA. `qty` hanya dipakai untuk layanan `per_unit` (1 s.d. 1.000). Satuan `paket` selalu dihitung durasi 1.

Response 200:
```json
{
  "success": true,
  "data": {
    "biaya_sewa": 30000000,
    "rincian_layanan": [
      { "nama": "Sound system", "satuan": "per_acara", "qty": 1, "subtotal": 2500000 },
      { "nama": "Kursi tambahan", "satuan": "per_unit", "qty": 20, "subtotal": 200000 }
    ],
    "total": 32700000,
    "peringatan": [],
    "catatan": "Perkiraan, harga akhir mengikuti pengelola",
    "whatsapp_url": "https://wa.me/6281234567890?text=Halo%2C%20saya%20menemukan%20Contoh%20Hall%20di%20Gedung%20Inn..."
  }
}
```
`whatsapp_url` bernilai `null` jika gedung tidak punya nomor WA. Frontend mengganti link tombol WA dengan URL ini setelah estimasi dihitung.

Contoh isi pesan WA (sebelum di-encode):
```
Halo, saya menemukan Contoh Hall di Gedung Inn.
Rencana acara: 14 Mar 2027, 300 tamu, 2 sesi.
Layanan: Sound system, Kursi tambahan (20).
Estimasi dari Gedung Inn: Rp32.700.000.
Apakah tanggal tersebut masih tersedia?
```

### POST /klik
Request (dikirim lewat `navigator.sendBeacon` sebagai `FormData`, token CSRF di field `_token`):
```
gedung_id=7&kanal=whatsapp&dengan_estimasi=1&_token=xxxx
```
Response: `204 No Content`. Jika gagal, frontend tidak menampilkan error (pengalihan tetap jalan).

Validasi (`StoreKlikRequest`, 422):
- `gedung_id` wajib, gedung berstatus `publish` dan tidak terhapus.
- `kanal` salah satu dari `booking`, `website`, `whatsapp`, `telepon`, `instagram`, **dan** dimiliki gedung itu (klik ke kanal yang kosong tidak dicatat).
- `dengan_estimasi` opsional, `0`/`1`.
- Throttle 30/menit per IP (limiter `klik`); IP hanya kunci cache, tidak disimpan.

## 3. Endpoint admin
Semua di bawah middleware `auth:sanctum` (mode stateful, cookie session). Login di route web.

| Method | Endpoint | Fungsi | UC |
|---|---|---|---|
| POST | `/login` (web) | Login admin | UC-07 |
| POST | `/logout` (web) | Logout | UC-07 |
| GET | `/admin/dashboard` | Ringkasan dashboard (FR-33) | - |
| GET | `/admin/gedung` | Daftar gedung (termasuk draft) | UC-08 |
| POST | `/admin/gedung` | Tambah gedung | UC-08 |
| GET | `/admin/gedung/{id}` | Detail untuk form edit | UC-08 |
| PUT | `/admin/gedung/{id}` | Ubah gedung | UC-08 |
| DELETE | `/admin/gedung/{id}` | Soft delete | UC-08 |
| PATCH | `/admin/gedung/{id}/verifikasi` | Set `terakhir_diverifikasi` = hari ini | UC-08 |
| POST | `/admin/gedung/{id}/layanan` | Tambah layanan tambahan | UC-08 |
| PUT, DELETE | `/admin/layanan/{id}` | Ubah / hapus layanan | UC-08 |
| GET | `/admin/import/template` | Unduh template CSV | UC-09 |
| POST | `/admin/import` | Upload CSV, balikan ringkasan + baris gagal | UC-09 |
| GET | `/admin/statistik-klik` | Statistik klik (`dari`, `sampai`, `gedung_id`) | UC-10 |
| GET | `/admin/statistik-klik/export` | Export CSV (Could) | UC-10 |
| GET, POST, PUT, DELETE | `/admin/kategori[/{id}]` | CRUD kategori | UC-11 |
| GET, POST, PUT, DELETE | `/admin/jenis-acara[/{id}]` | CRUD jenis acara | UC-11 |
| GET, POST, PUT, DELETE | `/admin/fasilitas[/{id}]` | CRUD fasilitas | UC-11 |
| POST | `/admin/gedung/{id}/gambar` | Upload foto (multipart) | UC-12 |
| PATCH | `/admin/gambar/{id}` | Ubah urutan / jadikan cover | UC-12 |
| DELETE | `/admin/gambar/{id}` | Hapus foto | UC-12 |

Respons `GET /admin/dashboard` (FR-33, grafik 30 hari S5-2). Angka klik memakai `StatistikKlikService` yang sama dengan halaman statistik; `klik_7_hari` dijumlah dari 7 entri terakhir `harian`.
```json
{
  "success": true,
  "message": "Ringkasan dashboard berhasil dimuat",
  "data": {
    "gedung_publish": 17,
    "gedung_draft": 3,
    "klik_7_hari": 60,
    "klik_30_hari": 301,
    "persen_dengan_estimasi": 36.2,
    "top_gedung": [ { "gedung_id": 7, "nama": "Contoh Hall", "status": "publish", "total": 43 } ],
    "harian": [ { "tanggal": "2026-11-12", "total": 13 } ],
    "belum_diverifikasi": {
      "total": 8,
      "batas_hari": 90,
      "data": [ { "id": 4, "nama": "Contoh Hall", "status": "publish", "terakhir_diverifikasi": "2026-07-24", "hari_sejak": 140 } ]
    }
  }
}
```
- `top_gedung` maksimal 5, urut klik terbanyak dalam 30 hari (gedung terhapus tetap ikut, `status` = `dihapus`).
- `belum_diverifikasi`: gedung (publish dan draft, tidak terhapus) yang `terakhir_diverifikasi` kosong atau lebih dari 90 hari lalu. `data` maksimal 10, yang belum pernah diverifikasi paling atas; `hari_sejak` = null jika belum pernah. Tombol di dashboard memakai `PATCH /admin/gedung/{id}/verifikasi`.

Respons `GET /admin/statistik-klik`:
```json
{
  "success": true,
  "data": {
    "periode": { "dari": "2026-12-01", "sampai": "2026-12-31" },
    "total": 214,
    "per_kanal": { "whatsapp": 131, "booking": 47, "website": 25, "telepon": 6, "instagram": 5 },
    "persen_dengan_estimasi": 38.3,
    "gedung": null,
    "per_gedung": [
      { "gedung_id": 7, "nama": "Contoh Hall", "slug": "contoh-hall", "status": "publish", "total": 41,
        "dengan_estimasi": 15, "booking": 8, "website": 3, "whatsapp": 30, "telepon": 0, "instagram": 0 }
    ],
    "harian": [ { "tanggal": "2026-12-01", "total": 6 } ]
  }
}
```
- Tanpa `dari`/`sampai`: 30 hari terakhir sampai hari ini. Rentang inklusif, maksimal 366 hari, zona waktu Asia/Jakarta.
- `gedung` berisi `{id, nama}` jika difilter `gedung_id`. `status` per gedung bisa `publish`, `draft`, atau `dihapus` (klik gedung yang sudah dihapus tetap dihitung).
- `harian` berisi setiap hari dalam rentang, hari tanpa klik bernilai 0.

Respons `POST /admin/import`:
```json
{
  "success": true,
  "data": {
    "total_baris": 45, "dibuat": 38, "diperbarui": 4, "gagal": 3,
    "errors": [
      { "baris": 7, "pesan": "Kecamatan 'Cibiru Hilir' tidak ditemukan" },
      { "baris": 19, "pesan": "url_website harus diawali http:// atau https://" }
    ],
    "peringatan": [
      { "baris": 12, "nama": "Contoh Hall", "pesan": "Status diturunkan ke draft: Belum ada kanal kontak" }
    ]
  }
}
```
- Request `multipart/form-data`, field `file`: wajib `.csv` berisi teks, maks 2 MB dan 1.000 baris. Pemisah koma atau titik koma (CSV Excel Indonesia) dikenali otomatis.
- File ditolak seluruhnya (422 di `errors.file`) jika bukan CSV, kosong, atau header tidak punya kolom wajib (`nama`, `kategori`, `kecamatan`, `alamat`, `kapasitas_max`).
- `baris` = nomor baris di file (header = baris 1). Tiap error juga membawa `nama`.
- Gedung baru berstatus `draft`; gedung yang diperbarui mempertahankan status, kecuali gedung `publish` yang tidak lagi memenuhi BR-04 (diturunkan ke `draft`, dilaporkan di `peringatan`). Kolom `foto` diabaikan.
- Gedung yang sama (sumber_id, atau nama jika sumber_id kosong) dua kali dalam satu file: baris kedua gagal.
- Hasil tiap import dicatat di tabel `import_logs`.

## 4. Koleksi Postman
Simpan di repo: `docs/postman/gedung-inn.postman_collection.json`, environment variable `base_url`. Tiap endpoint minimal 1 contoh sukses dan 1 contoh gagal validasi.
