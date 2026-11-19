# Data Collector (OpenStreetMap)

Mengambil kandidat gedung sewa di Kota Bandung dari OpenStreetMap lewat Overpass API. Hasilnya `kandidat_osm.csv` untuk dikurasi manual di Google Sheets, bukan langsung diimpor.

## Langkah
1. Uji kueri `QUERY` di https://overpass-turbo.eu dulu. Kalau hasilnya kosong, cek nama atau `admin_level` area Kota Bandung di peta.
2. Jalankan:
   ```bash
   python -m venv .venv
   source .venv/bin/activate      # Windows: .venv\Scripts\activate
   pip install -r requirements.txt
   python collect_osm.py
   ```
3. Upload `kandidat_osm.csv` ke Google Sheets, kurasi sesuai checklist di `docs/09-PENGUMPULAN-DATA.md`.
4. Export sheet final ke CSV sesuai template di `docs/03-ERD.md`, lalu impor lewat menu admin.

Jalankan sekali saja. Overpass adalah server publik gratis.

Data © OpenStreetMap contributors, ODbL.
