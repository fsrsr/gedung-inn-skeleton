<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportLog extends Model
{
    protected $table = 'import_logs';

    // Tabel hanya punya created_at
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'nama_file',
        'total_baris',
        'dibuat',
        'diperbarui',
        'gagal',
        'error_detail',
    ];

    protected $casts = [
        'total_baris' => 'integer',
        'dibuat' => 'integer',
        'diperbarui' => 'integer',
        'gagal' => 'integer',
        'error_detail' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
