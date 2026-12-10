# 09 - Pipeline Pengumpulan Data Gedung

## 1. Alur
```
[1] Skrip Python (Overpass API)  ->  kandidat_osm.csv
[2] Upload ke Google Sheets       ->  tim kurasi + lengkapi manual
[3] Export sheet "SIAP_IMPORT"    ->  gedung_import.csv (format template)
[4] Admin Gedung Inn: Import CSV  ->  gedung status draft
[5] Admin upload foto + cek ulang ->  publish
```

## 2. Kenapa bukan scraping Google Maps / Instagram
| Sumber | Boleh diambil otomatis? | Catatan |
|---|---|---|
| OpenStreetMap (Overpass API) | Ya, lisensi ODbL | Wajib atribusi "© OpenStreetMap contributors" di footer aplikasi. Coverage gedung serbaguna Bandung kemungkinan belum lengkap |
| Google Places API (resmi) | Ya, lewat API berbayar | Perlu akun billing; ada ketentuan soal penyimpanan data, baca dulu sebelum dipakai |
| Scraping Google Maps | Tidak | Dilarang ketentuan layanan Google |
| Scraping Instagram | Tidak | Dilarang ketentuan layanan Meta |
| Situs resmi gedung | Boleh dibaca manual | Ini sumber utama harga, kapasitas, fasilitas |

Kesimpulannya: OSM dipakai untuk **daftar kandidat dan koordinat**, sedangkan harga, kapasitas, dan fasilitas tetap **manual**. Instagram atau Google Maps boleh dibuka manual sebagai referensi saat mengecek data.

## 3. Pembagian kerja kurasi
- Bagi kandidat per kecamatan ke 3 anggota.
- Target: **40 gedung terverifikasi**, minimal **20 dengan harga lengkap** (untuk demo estimasi).
- Gedung yang tidak ditemukan di OSM tapi kalian tahu ada (misalnya dari pencarian manual), tambahkan baris baru dengan `sumber_id` kosong.

Kolom kerja di Google Sheets (selain kolom template):
| Kolom | Isi |
|---|---|
| status_kurasi | `belum`, `lengkap`, `tanpa_harga`, `bukan_gedung_sewa`, `tutup` |
| pic | Nama anggota |
| catatan | Misal "harga dari brosur IG 2026" |

Kolom harga yang sering keliru:
| Kolom | Isi |
|---|---|
| satuan_harga | `jam`, `sesi`, `hari`, atau `paket`, sesuai cara pengelola menulis harga |
| durasi_sesi_jam | Wajib jika satuan `sesi`, misalnya 6 untuk "1 sesi = 6 jam" |
| durasi_minimal | Minimal sewa dalam satuan harga, 1 s.d. 30. Contoh "minimal 4 jam" -> `4`. Kosong dianggap 1. Untuk `paket` selalu 1 |

## 4. Skrip pengambilan data OSM

> Skrip ini belum diuji langsung di jaringan. **Uji dulu kuerinya di https://overpass-turbo.eu** (tempel bagian `QUERY`, klik Run) untuk memastikan area "Kota Bandung" terbaca. Kalau hasilnya kosong, nama atau `admin_level` area di OSM mungkin berbeda: klik area di peta overpass-turbo untuk melihat tag aslinya.

Simpan sebagai `scripts/data-collector/collect_osm.py`. Butuh `pip install requests`.

```python
"""
Ambil kandidat gedung sewa di Kota Bandung dari OpenStreetMap (Overpass API).
Output: kandidat_osm.csv
Data (c) OpenStreetMap contributors, ODbL.
"""
import csv
import re
import sys
import requests

OVERPASS_URL = "https://overpass-api.de/api/interpreter"

QUERY = r"""
[out:json][timeout:180];
area["name"~"^(Kota )?Bandung$"]["boundary"="administrative"]["admin_level"="5"]->.kota;
(
  nwr["amenity"~"^(events_venue|conference_centre|community_centre|exhibition_centre)$"](area.kota);
  nwr["name"~"(gedung|aula|hall|ballroom|convention|balai|pendopo|graha)", i]["building"](area.kota);
  nwr["name"~"(gedung serbaguna|convention|ballroom)", i](area.kota);
);
out center tags;
"""

FIELDS = [
    "nama", "kategori", "kecamatan", "alamat", "kapasitas_min", "kapasitas_max",
    "harga_mulai", "satuan_harga", "durasi_sesi_jam", "durasi_minimal", "kontak_nama",
    "kontak_wa",
    "kontak_telepon", "url_booking", "url_website", "instagram", "jenis_acara",
    "fasilitas", "deskripsi", "sumber_data", "sumber_id", "latitude", "longitude",
    # kolom kerja kurasi
    "osm_tags_ringkas", "status_kurasi", "pic", "catatan",
]


def normalisasi_nomor(raw: str) -> str:
    """Ubah '0812-3456-7890' / '+62 812...' jadi '6281234567890'. Kosong jika tidak valid."""
    if not raw:
        return ""
    raw = raw.split(";")[0]          # OSM kadang berisi beberapa nomor
    digits = re.sub(r"\D", "", raw)
    if digits.startswith("0"):
        digits = "62" + digits[1:]
    if not digits.startswith("62") or len(digits) < 9:
        return ""
    return digits


def adalah_seluler(nomor: str) -> bool:
    # Nomor seluler Indonesia: 628xx. Telepon rumah Bandung: 6222xx.
    return nomor.startswith("628")


def alamat_dari_tag(t: dict) -> str:
    bagian = [t.get("addr:street", ""), t.get("addr:housenumber", "")]
    jalan = " ".join(b for b in bagian if b).strip()
    lain = [t.get("addr:suburb", ""), t.get("addr:city", "")]
    return ", ".join(x for x in [jalan, *lain] if x)


def main(output="kandidat_osm.csv"):
    resp = requests.post(OVERPASS_URL, data={"data": QUERY}, timeout=200)
    resp.raise_for_status()
    elements = resp.json().get("elements", [])

    seen, rows = set(), []
    for el in elements:
        t = el.get("tags", {})
        nama = t.get("name", "").strip()
        if not nama:
            continue
        sid = f"osm:{el['type']}/{el['id']}"
        if sid in seen:
            continue
        seen.add(sid)

        lat = el.get("lat") or el.get("center", {}).get("lat")
        lon = el.get("lon") or el.get("center", {}).get("lon")

        wa = normalisasi_nomor(t.get("contact:whatsapp", ""))
        telp = normalisasi_nomor(t.get("phone") or t.get("contact:phone", ""))
        if not wa and telp and adalah_seluler(telp):
            wa = telp            # nomor HP kemungkinan bisa WA, tetap dicek manual

        rows.append({
            "nama": nama,
            "alamat": alamat_dari_tag(t),
            "kontak_wa": wa,
            "kontak_telepon": telp,
            "url_website": t.get("website") or t.get("contact:website", ""),
            "instagram": t.get("contact:instagram", ""),
            "kapasitas_max": t.get("capacity", ""),
            "sumber_data": f"https://www.openstreetmap.org/{el['type']}/{el['id']}",
            "sumber_id": sid,
            "latitude": lat,
            "longitude": lon,
            "osm_tags_ringkas": "; ".join(
                f"{k}={v}" for k, v in t.items() if k in ("amenity", "building", "operator")
            ),
            "status_kurasi": "belum",
        })

    rows.sort(key=lambda r: r["nama"].lower())
    with open(output, "w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=FIELDS)
        w.writeheader()
        for r in rows:
            w.writerow({k: r.get(k, "") for k in FIELDS})
    print(f"{len(rows)} kandidat ditulis ke {output}")


if __name__ == "__main__":
    main(*sys.argv[1:])
```

Aturan main:
- Jalankan **sekali** (atau sangat jarang). Overpass adalah server publik gratis, jangan dipanggil berulang dalam loop.
- Hasil OSM pasti ada "sampah" (balai RW, aula sekolah yang tidak disewakan). Tandai `bukan_gedung_sewa`, jangan dihapus, supaya ketahuan sudah dicek.
- Kolom `kecamatan`, `kategori`, `jenis_acara`, `fasilitas` diisi manual sesuai nama di seeder (lihat `03-ERD.md`).
- Kolom `sumber_id` dipakai saat import untuk mencegah duplikat: kalau `sumber_id` sudah ada di database, baris di-update, bukan dibuat baru.

## 5. Checklist verifikasi per gedung
- [ ] Gedung benar-benar disewakan untuk umum
- [ ] Kanal kontak dicek masih aktif (link booking / website bisa dibuka, nomor WA terdaftar)
- [ ] Harga + satuan (jam / sesi / hari / paket) dari sumber yang bisa ditunjukkan, catat di `catatan`
- [ ] Minimal sewa (`durasi_minimal`), terutama untuk harga per jam
- [ ] Kapasitas maksimal
- [ ] Minimal 3 fasilitas dan 1 jenis acara
- [ ] Minimal 3 foto (cantumkan sumber foto di caption)
- [ ] `terakhir_diverifikasi` diisi tanggal pengecekan
