<?php

namespace Tests\Feature\Admin;

use App\Models\Gedung;
use App\Models\LayananTambahan;
use App\Models\User;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Layanan tambahan per gedung (FR-25, BR-01, TC-60). */
class LayananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class]);
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_tambah_ubah_hapus_layanan(): void
    {
        $g = Gedung::factory()->satuan('jam')->create();

        $res = $this->postJson("/api/v1/admin/gedung/{$g->id}/layanan", ['nama' => ' Operator multimedia ', 'harga' => 'Rp 150.000', 'satuan' => 'per_jam'])
            ->assertCreated()
            ->assertJsonPath('message', 'Layanan berhasil ditambahkan')
            ->assertJsonPath('data.layanan.0.nama', 'Operator multimedia')
            ->assertJsonPath('data.layanan.0.harga', 150_000);

        $id = $res->json('data.layanan.0.id');

        $this->putJson("/api/v1/admin/layanan/{$id}", ['nama' => 'Operator', 'harga' => 175000, 'satuan' => 'per_jam'])
            ->assertOk()
            ->assertJsonPath('data.layanan.0.harga', 175_000);

        $this->deleteJson("/api/v1/admin/layanan/{$id}")->assertOk()->assertJsonPath('data.layanan', []);
        $this->assertSame(0, LayananTambahan::count());
    }

    public function test_tc60_per_jam_ditolak_untuk_gedung_satuan_hari_dan_paket(): void
    {
        foreach (['hari', 'paket'] as $satuan) {
            $g = Gedung::factory()->satuan($satuan)->create();

            $this->postJson("/api/v1/admin/gedung/{$g->id}/layanan", ['nama' => 'Operator', 'harga' => 150000, 'satuan' => 'per_jam'])
                ->assertUnprocessable()
                ->assertJsonPath('errors.satuan.0', fn ($p) => str_contains($p, 'per jam tidak bisa'));
        }

        $byRequest = Gedung::factory()->byRequest()->create();
        $this->postJson("/api/v1/admin/gedung/{$byRequest->id}/layanan", ['nama' => 'Operator', 'harga' => 150000, 'satuan' => 'per_jam'])
            ->assertUnprocessable();
    }

    public function test_ubah_ke_per_jam_juga_dicek(): void
    {
        $g = Gedung::factory()->satuan('hari')->create();
        $l = LayananTambahan::factory()->for($g)->create(['satuan' => 'per_acara']);

        $this->putJson("/api/v1/admin/layanan/{$l->id}", ['nama' => $l->nama, 'harga' => 1000, 'satuan' => 'per_jam'])
            ->assertJsonValidationErrors('satuan');
    }

    public function test_nama_ganda_dan_validasi(): void
    {
        $g = Gedung::factory()->satuan('jam')->create();
        LayananTambahan::factory()->for($g)->create(['nama' => 'Sound system', 'satuan' => 'per_acara']);

        $this->postJson("/api/v1/admin/gedung/{$g->id}/layanan", ['nama' => 'sound SYSTEM', 'harga' => 1000, 'satuan' => 'per_acara'])
            ->assertJsonPath('errors.nama.0', 'Layanan dengan nama ini sudah ada di gedung ini.');

        $this->postJson("/api/v1/admin/gedung/{$g->id}/layanan", ['nama' => '', 'harga' => -5, 'satuan' => 'sekali'])
            ->assertJsonPath('errors.nama.0', 'Nama layanan wajib diisi.')
            ->assertJsonPath('errors.harga.0', 'Harga layanan minimal 0.')
            ->assertJsonPath('errors.satuan.0', 'Satuan harus per acara, per jam, per orang, atau per unit.');
    }

    public function test_tanpa_login_401(): void
    {
        $this->app['auth']->forgetGuards();
        $g = Gedung::factory()->create();

        $this->postJson("/api/v1/admin/gedung/{$g->id}/layanan", [])->assertUnauthorized();
    }
}
