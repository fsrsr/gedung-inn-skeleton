# 03 - ERD dan Kamus Data Gedung Inn

## 1. Diagram (Mermaid)
Bisa dirender di GitHub, VS Code (ekstensi Markdown Preview Mermaid), atau mermaid.live.

Versi draw.io dengan notasi Crow's Foot (untuk laporan), sesuai migration: `docs/diagram/erd.drawio`, gambar `docs/diagram/erd.png`.

![ERD Gedung Inn](diagram/erd.png)

```mermaid
erDiagram
    USERS ||--o{ IMPORT_LOGS : "melakukan"
    KATEGORI ||--o{ GEDUNG : "mengelompokkan"
    KECAMATAN ||--o{ GEDUNG : "lokasi"
    GEDUNG ||--o{ GAMBAR_GEDUNG : "punya"
    GEDUNG ||--o{ LAYANAN_TAMBAHAN : "menawarkan"
    GEDUNG ||--o{ GEDUNG_FASILITAS : "punya"
    FASILITAS ||--o{ GEDUNG_FASILITAS : "dimiliki"
    GEDUNG ||--o{ GEDUNG_JENIS_ACARA : "cocok untuk"
    JENIS_ACARA ||--o{ GEDUNG_JENIS_ACARA : "diadakan di"
    GEDUNG ||--o{ KLIK_KONTAK : "dihubungi"

    USERS {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
    }
    KATEGORI {
        bigint id PK
        varchar nama
        varchar slug UK
    }
    KECAMATAN {
        bigint id PK
        varchar nama UK
    }
    JENIS_ACARA {
        bigint id PK
        varchar nama
        varchar slug UK
    }
    FASILITAS {
        bigint id PK
        varchar nama UK
        varchar ikon
    }
    GEDUNG {
        bigint id PK
        bigint kategori_id FK
        bigint kecamatan_id FK
        varchar nama
        varchar slug UK
        text alamat
        decimal latitude
        decimal longitude
        int kapasitas_min
        int kapasitas_max
        decimal harga_mulai
        varchar satuan_harga
        tinyint durasi_sesi_jam
        smallint durasi_minimal
        text deskripsi
        varchar kontak_nama
        varchar kontak_wa
        varchar kontak_telepon
        varchar url_booking
        varchar url_website
        varchar instagram
        varchar sumber_data
        varchar sumber_id UK
        date terakhir_diverifikasi
        varchar status
        timestamp deleted_at
    }
    GAMBAR_GEDUNG {
        bigint id PK
        bigint gedung_id FK
        varchar path
        varchar caption
        smallint urutan
        boolean is_cover
    }
    LAYANAN_TAMBAHAN {
        bigint id PK
        bigint gedung_id FK
        varchar nama
        decimal harga
        varchar satuan
    }
    GEDUNG_FASILITAS {
        bigint gedung_id FK
        bigint fasilitas_id FK
        varchar keterangan
    }
    GEDUNG_JENIS_ACARA {
        bigint gedung_id FK
        bigint jenis_acara_id FK
    }
    KLIK_KONTAK {
        bigint id PK
        bigint gedung_id FK
        varchar kanal
        boolean dengan_estimasi
        timestamp created_at
    }
    IMPORT_LOGS {
        bigint id PK
        bigint user_id FK
        varchar nama_file
        int total_baris
        int dibuat
        int diperbarui
        int gagal
        json error_detail
        timestamp created_at
    }
```
Catatan: di Mermaid kolom ENUM ditulis `varchar`; di migration pakai `enum()` sesuai kamus data.

## 2. Kamus data

### gedung
| Kolom | Tipe | Null | Keterangan |
|---|---|---|---|
| id | BIGINT UNSIGNED | Tidak | PK |
| kategori_id | BIGINT | Tidak | FK kategori, ON DELETE RESTRICT |
| kecamatan_id | BIGINT | Tidak | FK kecamatan, ON DELETE RESTRICT |
| nama | VARCHAR(150) | Tidak | |
| slug | VARCHAR(170) | Tidak | Unik, dipakai di URL detail |
| alamat | TEXT | Tidak | |
| latitude, longitude | DECIMAL(10,7) | Ya | Dari OSM, untuk peta |
| kapasitas_min | INT | Ya | |
| kapasitas_max | INT | Tidak | Index |
| harga_mulai | DECIMAL(12,0) | Ya | NULL = harga by request. Index |
| satuan_harga | ENUM('jam','sesi','hari','paket') | Ya | Wajib jika harga_mulai terisi |
| durasi_sesi_jam | TINYINT | Ya | Wajib jika satuan = sesi |
| durasi_minimal | SMALLINT | Tidak | Minimal sewa dalam satuan harga (misal 4 jam). Default 1, rentang 1 s.d. 30 (batas durasi BR-01). Satuan `paket` selalu 1 |
| deskripsi | TEXT | Ya | |
| kontak_nama | VARCHAR(100) | Ya | |
| kontak_wa | VARCHAR(20) | Ya | Format 62xxx |
| kontak_telepon | VARCHAR(20) | Ya | Format 62xxx |
| url_booking | VARCHAR(255) | Ya | Halaman booking resmi |
| url_website | VARCHAR(255) | Ya | Situs resmi |
| instagram | VARCHAR(60) | Ya | Username tanpa @ |
| sumber_data | VARCHAR(255) | Ya | URL sumber (OSM / situs resmi) |
| sumber_id | VARCHAR(50) | Ya | Unik, contoh `osm:way/123456`. Kunci upsert import |
| terakhir_diverifikasi | DATE | Ya | |
| status | ENUM('draft','publish') | Tidak | Default draft. Index |
| created_at, updated_at, deleted_at | TIMESTAMP | | Soft delete |

Minimal salah satu dari `url_booking`, `url_website`, `kontak_wa`, `kontak_telepon` wajib terisi untuk status `publish` (divalidasi di aplikasi, bukan di DB).

### layanan_tambahan
| Kolom | Tipe | Keterangan |
|---|---|---|
| gedung_id | FK | ON DELETE CASCADE |
| nama | VARCHAR(100) | Contoh: Sound system, Catering, Dekorasi |
| harga | DECIMAL(12,0) | |
| satuan | ENUM('per_acara','per_jam','per_orang','per_unit') | Lihat BR-01 |

### klik_kontak
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | BIGINT | PK |
| gedung_id | FK | ON DELETE CASCADE |
| kanal | ENUM('booking','website','whatsapp','telepon','instagram') | |
| dengan_estimasi | BOOLEAN | True jika diklik setelah menghitung estimasi |
| created_at | TIMESTAMP | Index bersama gedung_id. Tidak perlu `updated_at` |

Tidak ada kolom IP atau data pengunjung (lihat BR-03).

### import_logs
Mencatat hasil tiap import: jumlah baris dibuat, diperbarui, gagal, dan detail error per baris (JSON).

### Index yang disarankan
- `gedung(status, kapasitas_max)`, `gedung(status, harga_mulai)`, `gedung(kecamatan_id)`, `gedung(kategori_id)`, `gedung(sumber_id)` unik
- `klik_kontak(gedung_id, created_at)`, `klik_kontak(created_at)`

## 3. Seeder awal
| Tabel | Isi |
|---|---|
| users | 1 admin (email & password dari `.env`, jangan hardcode di repo) |
| kecamatan | 30 kecamatan Kota Bandung: Andir, Antapani, Arcamanik, Astanaanyar, Babakan Ciparay, Bandung Kidul, Bandung Kulon, Bandung Wetan, Batununggal, Bojongloa Kaler, Bojongloa Kidul, Buahbatu, Cibeunying Kaler, Cibeunying Kidul, Cibiru, Cicendo, Cidadap, Cinambo, Coblong, Gedebage, Kiaracondong, Lengkong, Mandalajati, Panyileukan, Rancasari, Regol, Sukajadi, Sukasari, Sumur Bandung, Ujungberung |
| kategori | Gedung Serbaguna, Convention Hall, Ballroom Hotel, Aula Kampus/Instansi, Open Space |
| jenis_acara | Pernikahan, Seminar/Konferensi, Wisuda, Pameran, Konser, Gathering, Rapat |
| fasilitas | AC, Parkir Mobil, Sound System, Proyektor, Panggung, Ruang Rias, Musala, Toilet, Genset, Akses Kursi Roda, Wi-Fi, Catering In-house |
| klik_kontak | (Factory untuk demo) 300 klik acak 30 hari terakhir supaya grafik statistik terisi. Hapus sebelum hosting publik |

## 4. Template CSV import
Satu baris = satu gedung. Relasi many-to-many ditulis dipisah titik koma. Kolom kurasi tambahan dari `09-PENGUMPULAN-DATA.md` (status_kurasi, pic, catatan, osm_tags_ringkas) diabaikan saat import.

```csv
nama,kategori,kecamatan,alamat,kapasitas_min,kapasitas_max,harga_mulai,satuan_harga,durasi_sesi_jam,durasi_minimal,kontak_nama,kontak_wa,kontak_telepon,url_booking,url_website,instagram,jenis_acara,fasilitas,deskripsi,sumber_data,sumber_id,latitude,longitude
Gedung Contoh Hall,Gedung Serbaguna,Coblong,"Jl. Contoh No. 1, Bandung",100,500,15000000,sesi,6,1,Pak Budi,6281234567890,62222500000,,https://contohhall.id,contohhall,Pernikahan;Wisuda,AC;Parkir Mobil;Panggung,Gedung untuk 500 tamu,https://www.openstreetmap.org/way/123456,osm:way/123456,-6.8915,107.6107
```

Aturan import:
- Kategori, kecamatan, jenis acara, fasilitas dicocokkan berdasarkan **nama** (tidak peka huruf besar/kecil). Nama yang tidak ditemukan membuat baris gagal.
- Jika `sumber_id` sudah ada di database, baris **memperbarui** gedung itu. Jika kosong atau belum ada, gedung baru dibuat.
- Gedung baru hasil import berstatus `draft`. Gedung yang diperbarui tetap mempertahankan statusnya.
- Foto ditambahkan manual lewat admin.
