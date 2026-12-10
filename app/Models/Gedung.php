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

    // ---------------------------------------------------------------- Helper

    public function punyaHarga(): bool
    {
        return $this->harga_mulai !== null;
    }
}
