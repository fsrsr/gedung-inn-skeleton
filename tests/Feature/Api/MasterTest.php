<?php

namespace Tests\Feature\Api;

use Database\Seeders\FasilitasSeeder;
use Database\Seeders\JenisAcaraSeeder;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_berisi_data_dropdown_filter(): void
    {
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class, JenisAcaraSeeder::class, FasilitasSeeder::class]);

        $this->getJson('/api/v1/master')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(30, 'data.kecamatan')
            ->assertJsonCount(count(KategoriSeeder::DATA), 'data.kategori')
            ->assertJsonCount(count(JenisAcaraSeeder::DATA), 'data.jenis_acara')
            ->assertJsonCount(count(FasilitasSeeder::DATA), 'data.fasilitas')
            ->assertJsonStructure([
                'data' => [
                    'kategori' => [['id', 'nama', 'slug']],
                    'kecamatan' => [['id', 'nama']],
                    'jenis_acara' => [['id', 'nama', 'slug']],
                    'fasilitas' => [['id', 'nama', 'ikon']],
                ],
            ])
            ->assertJsonPath('data.kecamatan.0.nama', 'Andir');
    }

    public function test_endpoint_api_tidak_dikenal_mengembalikan_404_json(): void
    {
        $this->getJson('/api/v1/tidak-ada')
            ->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => 'Data tidak ditemukan.']);
    }
}
