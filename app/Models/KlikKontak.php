<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pencatatan klik tombol kontak (BR-03). Tidak menyimpan data pengunjung.
 */
class KlikKontak extends Model
{
    use HasFactory;

    protected $table = 'klik_kontak';

    public const KANAL = ['booking', 'website', 'whatsapp', 'telepon', 'instagram'];

    // Tabel hanya punya created_at
    public const UPDATED_AT = null;

    protected $fillable = ['gedung_id', 'kanal', 'dengan_estimasi'];

    protected $casts = [
        'dengan_estimasi' => 'boolean',
    ];

    public function gedung(): BelongsTo
    {
        return $this->belongsTo(Gedung::class)->withTrashed();
    }
}
