<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Fasilitas extends Model
{
    protected $table = 'fasilitas';

    protected $fillable = ['nama', 'ikon'];

    public function gedung(): BelongsToMany
    {
        return $this->belongsToMany(Gedung::class, 'gedung_fasilitas')
            ->withPivot('keterangan');
    }
}
