<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GambarGedung extends Model
{
    use HasFactory;

    protected $table = 'gambar_gedung';

    protected $fillable = ['gedung_id', 'path', 'caption', 'urutan', 'is_cover'];

    protected $casts = [
        'urutan' => 'integer',
        'is_cover' => 'boolean',
    ];

    public function gedung(): BelongsTo
    {
        // withTrashed: foto tetap bisa dikelola walau gedungnya sudah di-soft delete.
        return $this->belongsTo(Gedung::class)->withTrashed();
    }
}
