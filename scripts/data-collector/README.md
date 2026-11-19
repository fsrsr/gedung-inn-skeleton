# Data Collector (OpenStreetMap)

Mengambil kandidat gedung sewa di Kota Bandung dari OpenStreetMap lewat Overpass API, lalu menyiapkannya untuk dikurasi tim. Hasilnya diunggah ke Google Sheets, **bukan** langsung diimpor ke aplikasi.

## Langkah (Windows PowerShell)
1. (Opsional) Uji kueri `QUERY` di https://overpass-turbo.eu. Kalau hasilnya kosong, cek nama atau `admin_level` area Kota Bandung di peta.
2. Siapkan Python:
   ```powershell
   cd scripts\data-collector
   python -m venv .venv
   .\.venv\Scripts\python.exe -m pip install -r requirements.txt
   ```
3. Ambil kandidat (sekali saja):
   ```powershell
   .\.venv\Scripts\python.exe collect_osm.py
   ```
   Output: `kandidat_osm.csv`.
4. Isi kecamatan dan bagi ke tim (S0-9):
   ```powershell
   .\.venv\Scripts\python.exe bagi_kurasi.py
   ```
   Output: `kandidat_kurasi.csv`. Skrip ini:
   - mengisi `kecamatan` dari koordinat memakai batas kecamatan OSM (disimpan di `kecamatan_osm.json`, jadi Overpass hanya dipanggil sekali);
   - menandai kandidat yang jelas bukan gedung sewa (pos satpam, tempat ibadah, klinik, dll) sebagai `bukan_gedung_sewa`. Baris tidak dihapus, cek ulang sekilas;
   - membagi kecamatan ke Faishal, Rendra, dan Ja'far secara seimbang di kolom `pic`.
5. Upload `kandidat_kurasi.csv` ke Google Sheets, kurasi sesuai checklist di `docs/09-PENGUMPULAN-DATA.md`.
6. Export sheet final ke CSV sesuai template di `docs/03-ERD.md`, lalu impor lewat menu admin (Sprint 4).

Semua file `*.csv` dan `kecamatan_osm.json` di folder ini tidak di-commit (lihat `.gitignore`).

## Catatan
- Overpass adalah server publik gratis: jalankan sekali saja, jangan dalam loop.
- Overpass menolak User-Agent bawaan `python-requests` (HTTP 406). Skrip sudah mengirim User-Agent sendiri.
- Kalau muncul HTTP 504/429 (server sibuk), `bagi_kurasi.py` mencoba ulang otomatis maksimal 3 kali. Untuk `collect_osm.py`, tunggu beberapa menit lalu jalankan lagi.
- Hasil OSM pasti berisi "sampah" (gedung kuliah, kantor, balai RW). Tandai `bukan_gedung_sewa`, jangan dihapus.

Data © OpenStreetMap contributors, ODbL.
