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

# Overpass menolak User-Agent bawaan python-requests (HTTP 406).
# Pakai nama klien yang jelas, tanpa data pribadi.
HEADERS = {"User-Agent": "GedungInn-DataCollector/1.0 (tugas kuliah, sekali jalan)"}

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
    resp = requests.post(OVERPASS_URL, data={"data": QUERY}, headers=HEADERS, timeout=200)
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
