<?php

namespace Tests\Feature\Admin;

use App\Models\Fasilitas;
use App\Models\Gedung;
use App\Models\JenisAcara;
use App\Models\Kategori;
use App\Models\User;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\JenisAcaraSeeder;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** CRUD master kategori, jenis acara, fasilitas (UC-11, FR-31, TC-64). */
class MasterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class, JenisAcaraSeeder::class, FasilitasSeeder::class]);
        Sanctum::actingAs(User::factory()->create());
    }

    public function test_daftar_dengan_jumlah_gedung(): void
    {
        $k = Kategori::where('slug', 'aula-kampus-instansi')->first() ?? Kategori::first();
        Gedung::factory()->count(2)->create(['kategori_id' => $k->id]);

        $data = collect($this->getJson('/api/v1/admin/kategori')->assertOk()->json('data'));

        $this->assertSame(2, $data->firstWhere('id', $k->id)['jumlah_gedung']);
        $this->assertCount(Kategori::count(), $data);
    }

    public function test_tambah_ubah_kategori_slug_mengikuti_nama(): void
    {
        $id = $this->postJson('/api/v1/admin/kategori', ['nama' => '  Rooftop   Venue '])
            ->assertCreated()
            ->json('data.id');

        $this->assertSame('rooftop-venue', Kategori::find($id)->slug);
        $this->assertSame('Rooftop Venue', Kategori::find($id)->nama);

        $this->putJson("/api/v1/admin/kategori/{$id}", ['nama' => 'Rooftop'])->assertOk();
        $this->assertSame('rooftop', Kategori::find($id)->slug);

        // Kategori baru langsung dipakai filter katalog.
        $this->getJson('/api/v1/master')->assertJsonFragment(['slug' => 'rooftop']);
    }

    public function test_nama_unik_dan_wajib(): void
    {
        $this->postJson('/api/v1/admin/fasilitas', ['nama' => 'ac'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama.0', 'Fasilitas dengan nama ini sudah ada.');

        $this->postJson('/api/v1/admin/jenis-acara', ['nama' => ''])
            ->assertJsonPath('errors.nama.0', 'Nama jenis acara wajib diisi.');

        // Mengubah tanpa ganti nama tidak dianggap ganda.
        $ac = Fasilitas::where('nama', 'AC')->first();
        $this->putJson("/api/v1/admin/fasilitas/{$ac->id}", ['nama' => 'AC'])->assertOk();
    }

    public function test_tc64_hapus_yang_masih_dipakai_ditolak(): void
    {
        $kategori = Kategori::first();
        $jenis = JenisAcara::first();
        $fasilitas = Fasilitas::first();
        $g = Gedung::factory()->create(['kategori_id' => $kategori->id]);
        $g->jenisAcara()->attach($jenis);
        $g->fasilitas()->attach($fasilitas);

        $this->deleteJson("/api/v1/admin/kategori/{$kategori->id}")
            ->assertUnprocessable()
            ->assertJsonPath('errors.nama.0', fn ($p) => str_contains($p, 'masih dipakai 1 gedung'));
        $this->deleteJson("/api/v1/admin/jenis-acara/{$jenis->id}")->assertUnprocessable();
        $this->deleteJson("/api/v1/admin/fasilitas/{$fasilitas->id}")->assertUnprocessable();

        // Gedung yang di-soft delete tetap dihitung (relasi database RESTRICT).
        $g->delete();
        $this->deleteJson("/api/v1/admin/kategori/{$kategori->id}")->assertUnprocessable();

        $this->assertNotNull($kategori->fresh());
    }

    public function test_hapus_yang_tidak_dipakai(): void
    {
        $f = Fasilitas::create(['nama' => 'Kolam Renang']);

        $this->deleteJson("/api/v1/admin/fasilitas/{$f->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Fasilitas "Kolam Renang" berhasil dihapus');

        $this->assertNull($f->fresh());
        $this->deleteJson("/api/v1/admin/fasilitas/{$f->id}")->assertNotFound();
    }

    public function test_kecamatan_tidak_bisa_dikelola(): void
    {
        $this->getJson('/api/v1/admin/kecamatan')->assertNotFound();
        $this->postJson('/api/v1/admin/kecamatan', ['nama' => 'Baru'])->assertNotFound();
    }
}
