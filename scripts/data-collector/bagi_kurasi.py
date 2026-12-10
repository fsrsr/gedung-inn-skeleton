"""
Siapkan kandidat OSM untuk dikurasi tim (S0-9).

1. Isi kolom `kecamatan` dari koordinat (batas kecamatan OSM, admin_level 6).
2. Tandai kandidat yang jelas bukan gedung sewa (pos satpam, tempat ibadah, dll)
   sebagai `bukan_gedung_sewa`. Baris TIDAK dihapus, supaya ketahuan sudah dicek.
3. Bagi kecamatan ke anggota tim secara seimbang (kolom `pic`).

Input : kandidat_osm.csv (hasil collect_osm.py)
Output: kandidat_kurasi.csv (upload ke Google Sheets)

Batas kecamatan diambil SEKALI dari Overpass lalu disimpan di kecamatan_osm.json.
Jalankan ulang tanpa memanggil Overpass lagi selama file cache masih ada.

    python bagi_kurasi.py [input.csv] [output.csv]

Data (c) OpenStreetMap contributors, ODbL.
"""
import csv
import json
import os
import re
import sys
import time

import requests

from collect_osm import FIELDS, HEADERS, OVERPASS_URL

CACHE = "kecamatan_osm.json"
TIM = ["Faishal", "Rendra", "Ja'far"]

# Harus sama persis dengan database/seeders/KecamatanSeeder.php
KECAMATAN = [
    "Andir", "Antapani", "Arcamanik", "Astanaanyar", "Babakan Ciparay",
    "Bandung Kidul", "Bandung Kulon", "Bandung Wetan", "Batununggal", "Bojongloa Kaler",
    "Bojongloa Kidul", "Buahbatu", "Cibeunying Kaler", "Cibeunying Kidul", "Cibiru",
    "Cicendo", "Cidadap", "Cinambo", "Coblong", "Gedebage",
    "Kiaracondong", "Lengkong", "Mandalajati", "Panyileukan", "Rancasari",
    "Regol", "Sukajadi", "Sukasari", "Sumur Bandung", "Ujungberung",
]

QUERY_KECAMATAN = r"""
[out:json][timeout:180];
area["name"~"^(Kota )?Bandung$"]["boundary"="administrative"]["admin_level"="5"]->.kota;
rel["boundary"="administrative"]["admin_level"="6"](area.kota);
out geom;
"""

# Penanda kandidat yang hampir pasti bukan gedung sewa (tetap dicek manusia)
BUKAN_SEWA_NAMA = re.compile(
    r"\b(pos (satpam|security|jaga|keamanan)|satpam|security|masjid|musala|mushola|gereja|"
    r"pura|vihara|klenteng|puskesmas|klinik|apotek|balai pengobatan|rumah sakit|toilet|parkir)\b",
    re.I,
)
BUKAN_SEWA_TAG = re.compile(r"amenity=(security_booth|place_of_worship|clinic|hospital|toilets|parking)")
# Aula masjid/gereja sering disewakan: jangan ditandai hanya karena tag-nya
KATA_VENUE = re.compile(r"\b(aula|hall|ballroom|serbaguna|convention|gedung pertemuan)\b", re.I)


def kunci(nama: str) -> str:
    """Normalisasi untuk mencocokkan nama OSM ('Kecamatan Buah Batu') dengan seeder ('Buahbatu')."""
    nama = re.sub(r"^kecamatan\s+", "", nama.strip(), flags=re.I)
    return re.sub(r"[^a-z]", "", nama.lower())


PETA_KECAMATAN = {kunci(k): k for k in KECAMATAN}


def ambil_batas():
    if os.path.exists(CACHE):
        with open(CACHE, encoding="utf-8") as f:
            return json.load(f)

    # Overpass publik kadang sibuk (429/504): coba maksimal 3 kali dengan jeda bertambah
    for percobaan in range(3):
        resp = requests.post(OVERPASS_URL, data={"data": QUERY_KECAMATAN}, headers=HEADERS, timeout=200)
        if resp.status_code not in (429, 502, 503, 504):
            break
        jeda = 30 * (percobaan + 1)
        print(f"  Overpass sibuk (HTTP {resp.status_code}), coba lagi {jeda} detik lagi...")
        time.sleep(jeda)
    resp.raise_for_status()

    batas = {}
    for rel in resp.json().get("elements", []):
        nama_osm = rel.get("tags", {}).get("name", "")
        nama = PETA_KECAMATAN.get(kunci(nama_osm))
        if not nama:
            print(f"  lewati batas '{nama_osm}' (bukan salah satu dari 30 kecamatan)")
            continue
        # Simpan semua segmen garis batas (outer + inner). Uji ganjil-genap tidak butuh urutan ring.
        segmen = []
        for m in rel.get("members", []):
            geom = m.get("geometry") or []
            for a, b in zip(geom, geom[1:]):
                segmen.append([a["lon"], a["lat"], b["lon"], b["lat"]])
        batas[nama] = segmen

    with open(CACHE, "w", encoding="utf-8") as f:
        json.dump(batas, f)
    return batas


def di_dalam(lon: float, lat: float, segmen) -> bool:
    """Ray casting: titik di dalam poligon jika garis ke kanan memotong batas ganjil kali."""
    dalam = False
    for x1, y1, x2, y2 in segmen:
        if (y1 > lat) != (y2 > lat):
            x_potong = x1 + (lat - y1) * (x2 - x1) / (y2 - y1)
            if lon < x_potong:
                dalam = not dalam
    return dalam


def cari_kecamatan(row, batas) -> str:
    try:
        lon, lat = float(row["longitude"]), float(row["latitude"])
    except (TypeError, ValueError):
        return ""
    for nama, segmen in batas.items():
        if di_dalam(lon, lat, segmen):
            return nama
    return ""


def bagi_pic(jumlah_per_kecamatan: dict) -> dict:
    """Kecamatan terbesar lebih dulu, selalu diberikan ke anggota dengan beban paling kecil."""
    beban = {nama: 0 for nama in TIM}
    hasil = {}
    for kec, n in sorted(jumlah_per_kecamatan.items(), key=lambda kv: (-kv[1], kv[0])):
        pic = min(TIM, key=lambda t: (beban[t], TIM.index(t)))
        hasil[kec] = pic
        beban[pic] += n
    return hasil


def main(masuk="kandidat_osm.csv", keluar="kandidat_kurasi.csv"):
    with open(masuk, encoding="utf-8") as f:
        rows = list(csv.DictReader(f))

    batas = ambil_batas()
    print(f"Batas kecamatan: {len(batas)} dari {len(KECAMATAN)}")

    for row in rows:
        row["kecamatan"] = cari_kecamatan(row, batas)
        tag_bukan_sewa = BUKAN_SEWA_TAG.search(row.get("osm_tags_ringkas", "")) and not KATA_VENUE.search(row["nama"])
        if BUKAN_SEWA_NAMA.search(row["nama"]) or tag_bukan_sewa:
            row["status_kurasi"] = "bukan_gedung_sewa"
            row["catatan"] = "Ditandai otomatis dari nama/tag OSM, cek ulang sekilas"
        elif not row["kecamatan"]:
            row["catatan"] = "Koordinat di luar batas 30 kecamatan, cek lokasi"

    perlu_cek = {}
    for row in rows:
        if row["status_kurasi"] == "belum" and row["kecamatan"]:
            perlu_cek[row["kecamatan"]] = perlu_cek.get(row["kecamatan"], 0) + 1

    pic_kecamatan = bagi_pic(perlu_cek)
    for row in rows:
        if row["status_kurasi"] == "belum":
            row["pic"] = pic_kecamatan.get(row["kecamatan"], TIM[0])

    urutan = {"belum": 0, "bukan_gedung_sewa": 1}
    rows.sort(key=lambda r: (urutan.get(r["status_kurasi"], 2), r.get("pic", ""), r["kecamatan"], r["nama"].lower()))

    with open(keluar, "w", newline="", encoding="utf-8") as f:
        w = csv.DictWriter(f, fieldnames=FIELDS)
        w.writeheader()
        for r in rows:
            w.writerow({k: r.get(k, "") for k in FIELDS})

    print(f"\n{len(rows)} kandidat ditulis ke {keluar}")
    print(f"  perlu dicek     : {sum(1 for r in rows if r['status_kurasi'] == 'belum')}")
    print(f"  bukan_gedung_sewa (otomatis): {sum(1 for r in rows if r['status_kurasi'] == 'bukan_gedung_sewa')}")
    print(f"  tanpa kecamatan : {sum(1 for r in rows if not r['kecamatan'])}")
    print("\nPembagian PIC (kandidat perlu dicek):")
    for anggota in TIM:
        kec = sorted(k for k, p in pic_kecamatan.items() if p == anggota)
        total = sum(perlu_cek[k] for k in kec) + sum(
            1 for r in rows if r["status_kurasi"] == "belum" and not r["kecamatan"] and anggota == TIM[0]
        )
        print(f"  {anggota:<8} {total:>3} kandidat | {', '.join(f'{k} ({perlu_cek[k]})' for k in kec)}")


if __name__ == "__main__":
    main(*sys.argv[1:])
