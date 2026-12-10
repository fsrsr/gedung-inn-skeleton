<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Gedung extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'gedung';

    public const SATUAN_HARGA = ['jam', 'sesi', 'hari', 'paket'];
    public const STATUS = ['draft', 'publish'];

    protected $fillable = [
        'kategori_id',
        'kecamatan_id',
        'nama',
        'slug',
        'alamat',
        'latitude',
        'longitude',
        'kapasitas_min',
        'kapasitas_max',
        'harga_mulai',
        'satuan_harga',
        'durasi_sesi_jam',
        'durasi_minimal',
        'deskripsi',
        'kontak_nama',
        'kontak_wa',
        'kontak_telepon',
        'url_booking',
        'url_website',
        'instagram',
        'sumber_data',
        'sumber_id',
        'terakhir_diverifikasi',
        'status',
    ];

    protected $attributes = [
        'status' => 'draft',
        'durasi_minimal' => 1,
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'kapasitas_min' => 'integer',
        'kapasitas_max' => 'integer',
        'harga_mulai' => 'integer',
        'durasi_sesi_jam' => 'integer',
        'durasi_minimal' => 'integer',
        'terakhir_diverifikasi' => 'date',
    ];

    protected static function booted(): void
    {
        // BR-04: slug unik dari nama gedung (dibuat otomatis jika kosong).
        static::creating(function (Gedung $gedung) {
            if (blank($gedung->slug)) {
                $gedung->slug = static::slugUnik($gedung->nama);
            }
        });
    }

    public static function slugUnik(string $nama, ?int $kecualiId = null): string
    {
        $dasar = Str::limit(Str::slug($nama), 160, '') ?: 'gedung';
        $slug = $dasar;
        $i = 2;

        while (static::withTrashed()
            ->where('slug', $slug)
            ->when($kecualiId, fn (Builder $q) => $q->whereKeyNot($kecualiId))
            ->exists()) {
            $slug = "{$dasar}-{$i}";
            $i++;
        }

        return $slug;
    }

    // ---------------------------------------------------------------- Relasi

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class);
    }

    public function kecamatan(): BelongsTo
    {
        return $this->belongsTo(Kecamatan::class);
    }

    public function gambar(): HasMany
    {
        return $this->hasMany(GambarGedung::class)->orderBy('urutan')->orderBy('id');
    }

    public function cover(): HasOne
    {
        return $this->hasOne(GambarGedung::class)->where('is_cover', true);
    }

    public function layananTambahan(): HasMany
    {
        return $this->hasMany(LayananTambahan::class);
    }

    public function fasilitas(): BelongsToMany
    {
        return $this->belongsToMany(Fasilitas::class, 'gedung_fasilitas')
            ->withPivot('keterangan');
    }

    public function jenisAcara(): BelongsToMany
    {
        return $this->belongsToMany(JenisAcara::class, 'gedung_jenis_acara');
    }

    public function klikKontak(): HasMany
    {
        return $this->hasMany(KlikKontak::class);
    }

    // ---------------------------------------------------------------- Scope

    public function scopePublish(Builder $query): Builder
    {
        return $query->where('status', 'publish');
    }

    /** Nilai `sort` yang diterima API katalog (FR-05). */
    public const SORT = ['terbaru', 'harga_asc', 'harga_desc', 'kapasitas_desc'];

    /**
     * Filter katalog (FR-02, FR-03). Input diasumsikan sudah divalidasi
     * (GedungIndexRequest). Kunci yang kosong diabaikan.
     *
     * @param  array{q?:string,kategori?:string,kecamatan?:int,jenis_acara?:string,satuan?:string,harga_min?:int,
     *               harga_max?:int,kapasitas?:int,fasilitas?:array<int>}  $f
     */
    public function scopeFilter(Builder $query, array $f): Builder
    {
        return $query
            ->when(filled($f['q'] ?? null), function (Builder $q) use ($f) {
                $kata = '%' . addcslashes(trim($f['q']), '\\%_') . '%';
                $q->where(fn (Builder $w) => $w->where('nama', 'like', $kata)->orWhere('alamat', 'like', $kata));
            })
            ->when(filled($f['kategori'] ?? null), fn (Builder $q) => $q->whereHas(
                'kategori', fn (Builder $k) => $k->where('slug', $f['kategori'])
            ))
            ->when(filled($f['kecamatan'] ?? null), fn (Builder $q) => $q->where('kecamatan_id', $f['kecamatan']))
            ->when(filled($f['jenis_acara'] ?? null), fn (Builder $q) => $q->whereHas(
                'jenisAcara', fn (Builder $j) => $j->where('slug', $f['jenis_acara'])
            ))
            ->when(filled($f['satuan'] ?? null), fn (Builder $q) => $q->where('satuan_harga', $f['satuan']))
            // Gedung "by request" (harga NULL) tidak ikut kalau filter harga diisi.
            // Filter harga selalu bersama satuan (divalidasi di GedungIndexRequest).
            ->when(filled($f['harga_min'] ?? null), fn (Builder $q) => $q->whereNotNull('harga_mulai')
                ->where('harga_mulai', '>=', (int) $f['harga_min']))
            ->when(filled($f['harga_max'] ?? null), fn (Builder $q) => $q->whereNotNull('harga_mulai')
                ->where('harga_mulai', '<=', (int) $f['harga_max']))
            ->when(filled($f['kapasitas'] ?? null), fn (Builder $q) => $q->where('kapasitas_max', '>=', (int) $f['kapasitas']))
            // Fasilitas bersifat AND: gedung harus punya semua fasilitas yang dipilih.
            ->when(! empty($f['fasilitas']), function (Builder $q) use ($f) {
                foreach (array_unique(array_map('intval', (array) $f['fasilitas'])) as $id) {
                    $q->whereHas('fasilitas', fn (Builder $r) => $r->where('fasilitas.id', $id));
                }
            });
    }

    /**
     * Urutan katalog. Saat sort harga:
     * - gedung "by request" selalu paling akhir;
     * - harga dikelompokkan per satuan (jam, sesi, hari, paket) supaya Rp/jam tidak
     *   dibandingkan langsung dengan Rp/paket. Jika filter satuan aktif, hanya ada satu kelompok.
     */
    public function scopeUrutkan(Builder $query, ?string $sort): Builder
    {
        $kelompokSatuan = "CASE satuan_harga WHEN 'jam' THEN 1 WHEN 'sesi' THEN 2 WHEN 'hari' THEN 3 WHEN 'paket' THEN 4 ELSE 5 END";

        match ($sort) {
            'harga_asc' => $query->orderByRaw($kelompokSatuan)->orderBy('harga_mulai'),
            'harga_desc' => $query->orderByRaw($kelompokSatuan)->orderByDesc('harga_mulai'),
            'kapasitas_desc' => $query->orderByDesc('kapasitas_max'),
            default => $query->orderByDesc('created_at'),
        };

        // Penentu urutan stabil supaya pagination tidak melompat/menggandakan data.
        return $query->orderByDesc('id');
    }

    // ---------------------------------------------------------------- Helper

    public function punyaHarga(): bool
    {
        return $this->harga_mulai !== null;
    }

    /**
     * FR-08: harga minimal sewa = harga x durasi minimal (paket: harga itu sendiri).
     * Null untuk gedung "by request".
     */
    public function hargaMinimalSewa(): ?int
    {
        if (! $this->punyaHarga()) {
            return null;
        }

        return $this->harga_mulai * ($this->satuan_harga === 'paket' ? 1 : max(1, (int) $this->durasi_minimal));
    }

    /** BR-02/BR-04: minimal satu kanal yang bisa dijadikan tombol utama. Instagram tidak dihitung. */
    public function punyaKanalKontak(): bool
    {
        return filled($this->url_booking) || filled($this->url_website)
            || filled($this->kontak_wa) || filled($this->kontak_telepon);
    }

    /**
     * BR-04: null kalau boleh publish, selain itu alasannya ("Belum ada foto, jenis acara").
     * Memakai gambar_count / jenis_acara_count kalau sudah di-withCount (tanpa query tambahan).
     */
    public function alasanBelumPublish(): ?string
    {
        $jumlahFoto = $this->gambar_count ?? $this->gambar()->count();
        $jumlahJenis = $this->jenis_acara_count ?? $this->jenisAcara()->count();

        $kurang = [];
        if ($jumlahFoto === 0) {
            $kurang[] = 'foto';
        }
        if ($jumlahJenis === 0) {
            $kurang[] = 'jenis acara';
        }
        if (! $this->punyaKanalKontak()) {
            $kurang[] = 'kanal kontak';
        }

        return $kurang ? 'Belum ada ' . implode(', ', $kurang) : null;
    }
}
