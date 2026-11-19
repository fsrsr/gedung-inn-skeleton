<?php

namespace Database\Seeders;

use App\Models\JenisAcara;
use Illuminate\Database\Seeder;

class JenisAcaraSeeder extends Seeder
{
    /** slug => nama (docs/03-ERD.md bagian 3). */
    public const DATA = [
        'pernikahan' => 'Pernikahan',
        'seminar-konferensi' => 'Seminar/Konferensi',
        'wisuda' => 'Wisuda',
        'pameran' => 'Pameran',
        'konser' => 'Konser',
        'gathering' => 'Gathering',
        'rapat' => 'Rapat',
    ];

    public function run(): void
    {
        foreach (self::DATA as $slug => $nama) {
            JenisAcara::updateOrCreate(['slug' => $slug], ['nama' => $nama]);
        }
    }
}
