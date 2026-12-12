# 05 - Arsitektur dan Konvensi Teknis Gedung Inn

## 1. Gambaran besar
```
[Di luar aplikasi]
  scripts/data-collector/collect_osm.py  ->  CSV  ->  Google Sheets (kurasi)  ->  CSV final

[Aplikasi]
Browser
  |- Halaman Blade (kerangka halaman, data awal)
  |- jQuery + AJAX  --->  /api/v1/*  (JSON)
  |- sendBeacon     --->  /api/v1/klik (lalu buka kanal kontak di tab baru)
                               |
Laravel
  routes/web.php   -> halaman publik + admin, login/logout
  routes/api.php   -> endpoint JSON publik + admin (auth:sanctum)
  Controllers      -> tipis: terima request, panggil service, kembalikan Resource
  Form Requests    -> validasi
  Services         -> EstimasiService, KanalKontakService, WhatsappMessageService,
                      GedungImportService, StatistikKlikService
  Eloquent Models  -> relasi, scope filter
  API Resources    -> bentuk JSON seragam
                               |
MySQL
```
Prinsip: **Blade untuk kerangka halaman, AJAX untuk data yang berubah karena interaksi** (filter, compare, estimasi, klik, tabel admin).

## 2. Autentikasi admin
Route `api` Laravel stateless secara default, jadi session login dari halaman web tidak otomatis berlaku di `/api/v1/admin/*`.

**Proyek ini memakai Laravel 12 dengan struktur aplikasi gaya Laravel 10** (dibuat di Laravel 10, di-upgrade setelah Sprint 5). Langkahnya:
1. Sanctum dan `routes/api.php` sudah ada sejak awal proyek, jadi tidak perlu `install:api`.
2. Di `app/Http/Kernel.php`, grup middleware `api`, aktifkan baris `\Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class`.
3. `.env`: `SANCTUM_STATEFUL_DOMAINS=localhost:8000,127.0.0.1:8000`.

(Proyek Laravel 11+ yang dibuat dari nol biasanya memakai `php artisan install:api` dan `$middleware->statefulApi()` di `bootstrap/app.php`. Proyek ini tetap memakai `Kernel.php`, yang didukung resmi Laravel 12.)
4. Login lewat form Blade (session biasa). AJAX ke `/api/v1/admin/*` membawa cookie session + CSRF token.
5. Route admin dibungkus `Route::middleware('auth:sanctum')->prefix('v1/admin')`.

Alternatif sederhana: endpoint admin di `routes/web.php` dengan prefix `/admin/api` + middleware `auth`. Pilih satu dan konsisten.

Efek middleware stateful ke endpoint publik: request AJAX dari halaman sendiri akan dicek CSRF. Karena itu POST `/estimasi` dan `/klik` wajib membawa token (header `X-CSRF-TOKEN` untuk AJAX, field `_token` untuk sendBeacon).

## 3. Struktur folder (yang ditambahkan)
```
app/
  Http/
    Controllers/
      Web/            (HomeController, GedungPageController, BandingkanPageController, Admin/*PageController)
      Api/V1/         (GedungController, BandingkanController, EstimasiController, KlikController, MasterController)
      Api/V1/Admin/   (GedungController, GambarController, LayananController, ImportController,
                       StatistikKlikController, KategoriController, JenisAcaraController,
                       FasilitasController, DashboardController)
    Requests/         (StoreGedungRequest, EstimasiRequest, StoreKlikRequest, ImportRequest, ...)
    Resources/        (GedungResource, GedungDetailResource, ...)
  Models/             (Gedung, Kategori, Kecamatan, JenisAcara, Fasilitas, GambarGedung,
                       LayananTambahan, KlikKontak, ImportLog, User)
  Services/           (EstimasiService, KanalKontakService, WhatsappMessageService,
                       GedungImportService, StatistikKlikService)
resources/views/
  layouts/  (app.blade.php, admin.blade.php)
  publik/   (home, katalog, detail, bandingkan)
  admin/    (login, dashboard, gedung/*, statistik, master/*, import)
  components/ (card-gedung, filter-sidebar, widget-estimasi, tombol-kontak, toast)
public/js/
  app.js        (helper ajax: CSRF, loading, toast error)
  katalog.js  compare.js  estimasi.js  kontak.js
  admin/*.js
scripts/
  data-collector/ (collect_osm.py, requirements.txt, README.md)
database/
  migrations/  seeders/  factories/ (KlikKontakFactory untuk data demo)
docs/          (semua file .md ini + postman + diagram)
```

## 4. Konvensi
| Hal | Aturan |
|---|---|
| Bahasa kode | Nama tabel/model Bahasa Indonesia sesuai ERD; set `protected $table` jika plural Laravel tidak cocok (contoh `Gedung` -> `gedung`) |
| Branch | `main` (stabil, siap demo), `dev` (integrasi), `feat/<fitur>`, `fix/<bug>` |
| Commit | `feat: filter kapasitas di katalog`, `fix: csrf di sendBeacon klik` |
| PR | Wajib di-review 1 anggota lain sebelum merge ke `dev` |
| Validasi | Semua di Form Request, pesan Bahasa Indonesia |
| URL eksternal | Validasi `url` + `starts_with:http://,https://`; render dengan `target="_blank" rel="noopener noreferrer"` |
| Uang | Integer rupiah; format di PHP pakai helper `rupiah()`, di JS `Intl.NumberFormat('id-ID')` |
| Rahasia | `.env` tidak di-commit, sediakan `.env.example` |

## 5. Snippet kunci

Scope filter di model `Gedung`:
```php
public function scopeFilter($q, array $f)
{
    return $q
        ->when($f['q'] ?? null, fn($q, $v) => $q->where(fn($w) =>
            $w->where('nama', 'like', "%$v%")->orWhere('alamat', 'like', "%$v%")))
        ->when($f['kecamatan'] ?? null, fn($q, $v) => $q->where('kecamatan_id', $v))
        ->when($f['kapasitas'] ?? null, fn($q, $v) => $q->where('kapasitas_max', '>=', $v))
        ->when($f['satuan'] ?? null, fn($q, $v) => $q->where('satuan_harga', $v))   // harga_min/max wajib bersama satuan
        ->when($f['harga_max'] ?? null, fn($q, $v) => $q->whereNotNull('harga_mulai')->where('harga_mulai', '<=', $v))
        ->when($f['jenis_acara'] ?? null, fn($q, $v) =>
            $q->whereHas('jenisAcara', fn($j) => $j->where('slug', $v)))
        ->when($f['fasilitas'] ?? null, function ($q, $ids) {
            foreach ((array) $ids as $id) {
                $q->whereHas('fasilitas', fn($r) => $r->where('fasilitas.id', $id));
            }
        });
}
```

Prioritas kanal (`KanalKontakService`):
```php
public function susun(Gedung $g, ?string $waUrl = null): array
{
    $kanal = array_filter([
        'booking'  => $g->url_booking  ? ['label' => 'Booking di situs resmi', 'url' => $g->url_booking] : null,
        'website'  => $g->url_website  ? ['label' => 'Kunjungi situs resmi',   'url' => $g->url_website] : null,
        'whatsapp' => $g->kontak_wa    ? ['label' => 'Hubungi via WhatsApp',
                                          'url' => $waUrl ?? $this->wa->link($g)] : null,
        'telepon'  => $g->kontak_telepon ? ['label' => 'Telepon pengelola', 'url' => 'tel:+' . $g->kontak_telepon] : null,
    ]);
    $utamaKey = array_key_first($kanal);           // urutan array = urutan prioritas
    $sekunder = array_diff_key($kanal, [$utamaKey => true]);
    if ($g->instagram) {
        $sekunder['instagram'] = ['label' => 'Instagram', 'url' => 'https://instagram.com/' . $g->instagram];
    }
    return [
        'utama'    => $utamaKey ? ['kanal' => $utamaKey] + $kanal[$utamaKey] : null,
        'sekunder' => collect($sekunder)->map(fn($v, $k) => ['kanal' => $k] + $v)->values()->all(),
    ];
}
```

Klik tombol kontak (`kontak.js`), pencatatan tidak menghambat pengalihan:
```js
$(document).on('click', '.btn-kontak', function () {
  const fd = new FormData();
  fd.append('_token', $('meta[name="csrf-token"]').attr('content'));
  fd.append('gedung_id', $(this).data('gedung'));
  fd.append('kanal', $(this).data('kanal'));
  fd.append('dengan_estimasi', window.sudahEstimasi ? 1 : 0);
  navigator.sendBeacon('/api/v1/klik', fd);
  // biarkan <a target="_blank"> berjalan normal, tidak pakai preventDefault
});
```

Setup AJAX global:
```js
$.ajaxSetup({
  headers: {
    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
    'Accept': 'application/json'
  }
});
```

## 6. Deploy demo
- Lokal: XAMPP atau `php artisan serve`, jalankan `php artisan storage:link`.
- Hosting (opsional): PHP sesuai versi Laravel + MySQL, document root diarahkan ke `public/`.
- Sebelum hosting publik: hapus data klik dummy dari factory.
