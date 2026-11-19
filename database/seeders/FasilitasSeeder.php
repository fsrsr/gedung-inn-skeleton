<?php

namespace Database\Seeders;

use App\Models\Fasilitas;
use Illuminate\Database\Seeder;

class FasilitasSeeder extends Seeder
{
    /** nama => ikon (nama ikon Bootstrap Icons, opsional dipakai di UI). */
    public const DATA = [
        'AC' => 'snow',
        'Parkir Mobil' => 'car-front',
        'Sound System' => 'speaker',
        'Proyektor' => 'projector',
        'Panggung' => 'easel',
        'Ruang Rias' => 'person-bounding-box',
        'Musala' => 'moon-stars',
        'Toilet' => 'droplet',
        'Genset' => 'lightning-charge',
        'Akses Kursi Roda' => 'universal-access',
        'Wi-Fi' => 'wifi',
        'Catering In-house' => 'cup-hot',
    ];

    public function run(): void
    {
        foreach (self::DATA as $nama => $ikon) {
            Fasilitas::updateOrCreate(['nama' => $nama], ['ikon' => $ikon]);
        }
    }
}
