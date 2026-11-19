<?php

namespace Database\Seeders;

use App\Models\Kecamatan;
use Illuminate\Database\Seeder;

class KecamatanSeeder extends Seeder
{
    /** 30 kecamatan Kota Bandung (docs/03-ERD.md bagian 3). */
    public const DATA = [
        'Andir', 'Antapani', 'Arcamanik', 'Astanaanyar', 'Babakan Ciparay',
        'Bandung Kidul', 'Bandung Kulon', 'Bandung Wetan', 'Batununggal', 'Bojongloa Kaler',
        'Bojongloa Kidul', 'Buahbatu', 'Cibeunying Kaler', 'Cibeunying Kidul', 'Cibiru',
        'Cicendo', 'Cidadap', 'Cinambo', 'Coblong', 'Gedebage',
        'Kiaracondong', 'Lengkong', 'Mandalajati', 'Panyileukan', 'Rancasari',
        'Regol', 'Sukajadi', 'Sukasari', 'Sumur Bandung', 'Ujungberung',
    ];

    public function run(): void
    {
        foreach (self::DATA as $nama) {
            Kecamatan::updateOrCreate(['nama' => $nama]);
        }
    }
}
