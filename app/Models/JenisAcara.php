<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class JenisAcara extends Model
{
    protected $table = 'jenis_acara';

    protected $fillable = ['nama', 'slug'];

    public function gedung(): BelongsToMany
    {
        return $this->belongsToMany(Gedung::class, 'gedung_jenis_acara');
    }
}
