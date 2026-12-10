<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LayananTambahan extends Model
{
    use HasFactory;

    protected $table = 'layanan_tambahan';

    public const SATUAN = ['per_acara', 'per_jam', 'per_orang', 'per_unit'];

    protected $fillable = ['gedung_id', 'nama', 'harga', 'satuan'];

    protected $casts = [
        'harga' => 'integer',
    ];

    public function gedung(): BelongsTo
    {
        // withTrashed: layanan tetap bisa dikelola walau gedungnya sudah di-soft delete.
        return $this->belongsTo(Gedung::class)->withTrashed();
    }
}
