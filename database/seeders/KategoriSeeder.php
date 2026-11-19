<?php

namespace Database\Seeders;

use App\Models\Kategori;
use Illuminate\Database\Seeder;

class KategoriSeeder extends Seeder
{
    /** slug => nama (docs/03-ERD.md bagian 3). */
    public const DATA = [
        'gedung-serbaguna' => 'Gedung Serbaguna',
        'convention-hall' => 'Convention Hall',
        'ballroom-hotel' => 'Ballroom Hotel',
        'aula-kampus-instansi' => 'Aula Kampus/Instansi',
        'open-space' => 'Open Space',
    ];

    public function run(): void
    {
        foreach (self::DATA as $slug => $nama) {
            Kategori::updateOrCreate(['slug' => $slug], ['nama' => $nama]);
        }
    }
}
