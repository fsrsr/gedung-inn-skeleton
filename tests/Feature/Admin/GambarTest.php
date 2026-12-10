<?php

namespace Tests\Feature\Admin;

use App\Models\GambarGedung;
use App\Models\Gedung;
use App\Models\User;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Foto gedung (UC-12, FR-32, NFR-06). */
class GambarTest extends TestCase
{
    use RefreshDatabase;

    private Gedung $gedung;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class]);
        Storage::fake('public');
        Sanctum::actingAs(User::factory()->create());
        $this->gedung = Gedung::factory()->create();
    }

    private function unggah(array $file): \Illuminate\Testing\TestResponse
    {
        return $this->post('/api/v1/admin/gedung/' . $this->gedung->id . '/gambar', ['gambar' => $file], ['Accept' => 'application/json']);
    }

    /** Gambar 1x1 piksel asli (tanpa ekstensi GD, yang tidak terpasang di semua laptop tim). */
    private const BYTES = [
        'jpg' => '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=',
        'png' => 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
        'webp' => 'UklGRhoAAABXRUJQVlA4TA0AAAAvAAAAEAcQERGIiP4HAA==',
        'gif' => 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7',
    ];

    private function foto(string $nama = 'foto.jpg', int $kb = 100): UploadedFile
    {
        $ext = strtolower(pathinfo($nama, PATHINFO_EXTENSION));

        return UploadedFile::fake()
            ->createWithContent($nama, base64_decode(self::BYTES[$ext === 'jpeg' ? 'jpg' : $ext]))
            ->size($kb);
    }

    private function errorPertama(\Illuminate\Testing\TestResponse $res, string $kunci): ?string
    {
        return $res->json('errors')[$kunci][0] ?? null;
    }

    public function test_unggah_banyak_foto_nama_acak_dan_foto_pertama_cover(): void
    {
        $res = $this->unggah([$this->foto('a.jpg'), $this->foto('b.png'), $this->foto('c.webp')])
            ->assertCreated()
            ->assertJsonPath('message', '3 foto berhasil diunggah')
            ->assertJsonCount(3, 'data.gambar');

        $gambar = $this->gedung->gambar()->get();
        $this->assertSame([0, 1, 2], $gambar->pluck('urutan')->all());
        $this->assertSame([true, false, false], $gambar->pluck('is_cover')->all());

        foreach ($gambar as $g) {
            Storage::disk('public')->assertExists($g->path);
            $this->assertMatchesRegularExpression('#^gedung/[A-Za-z0-9]{40}\.(jpg|jpeg|png|webp)$#', $g->path);
        }
        $this->assertTrue($res->json('data.gambar.0.is_cover'));
    }

    public function test_unggah_lanjutan_diletakkan_di_belakang_dan_cover_tetap(): void
    {
        $this->unggah([$this->foto()]);
        $this->unggah([$this->foto(), $this->foto()]);

        $gambar = $this->gedung->gambar()->get();
        $this->assertSame([0, 1, 2], $gambar->pluck('urutan')->all());
        $this->assertSame(1, $gambar->where('is_cover', true)->count());
    }

    public function test_tipe_dan_ukuran_dibatasi(): void
    {
        $res = $this->unggah([UploadedFile::fake()->createWithContent('dokumen.pdf', "%PDF-1.4\n%bukan gambar")])
            ->assertUnprocessable();
        $this->assertSame('File ke-1 bukan gambar.', $this->errorPertama($res, 'gambar.0'));

        // Ekstensi .jpg tapi isinya teks: ditolak karena isi file diperiksa, bukan nama.
        $res = $this->unggah([UploadedFile::fake()->createWithContent('palsu.jpg', '<?php echo 1;')])
            ->assertUnprocessable();
        $this->assertNotNull($this->errorPertama($res, 'gambar.0'));

        $res = $this->unggah([$this->foto('ok.jpg'), $this->foto('besar.jpg', 3000)])
            ->assertUnprocessable();
        $this->assertSame('File ke-2 lebih dari 2 MB.', $this->errorPertama($res, 'gambar.1'));

        $this->unggah([$this->foto('anim.gif')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('gambar.0');

        $this->unggah([])->assertUnprocessable()->assertJsonPath('errors.gambar.0', 'Pilih minimal satu foto.');

        $this->assertSame(0, GambarGedung::count());
    }

    public function test_maksimal_foto_per_gedung(): void
    {
        GambarGedung::factory()->count(19)->for($this->gedung)->create();

        $this->unggah([$this->foto(), $this->foto()])
            ->assertUnprocessable()
            ->assertJsonPath('errors.gambar.0', 'Satu gedung maksimal 20 foto.');
    }

    public function test_jadikan_cover(): void
    {
        $this->unggah([$this->foto(), $this->foto()]);
        [$a, $b] = $this->gedung->gambar()->get()->all();

        $this->patchJson('/api/v1/admin/gambar/' . $b->id, ['is_cover' => true])
            ->assertOk()
            ->assertJsonPath('message', 'Foto dijadikan cover');

        $this->assertFalse($a->fresh()->is_cover);
        $this->assertTrue($b->fresh()->is_cover);
    }

    public function test_ubah_urutan(): void
    {
        $this->unggah([$this->foto(), $this->foto(), $this->foto()]);
        [$a, $b, $c] = $this->gedung->gambar()->get()->all();

        $this->patchJson('/api/v1/admin/gambar/' . $c->id, ['urutan' => 0])
            ->assertOk()
            ->assertJsonPath('message', 'Urutan foto diperbarui');

        $this->assertSame([$c->id, $a->id, $b->id], $this->gedung->gambar()->pluck('id')->all());
        $this->assertSame([0, 1, 2], $this->gedung->gambar()->pluck('urutan')->all());

        // Posisi di luar jangkauan dipotong ke posisi terakhir.
        $this->patchJson('/api/v1/admin/gambar/' . $c->id, ['urutan' => 99])->assertOk();
        $this->assertSame([$a->id, $b->id, $c->id], $this->gedung->gambar()->pluck('id')->all());
    }

    public function test_patch_tanpa_isi_atau_melepas_cover_ditolak(): void
    {
        $this->unggah([$this->foto()]);
        $id = $this->gedung->gambar()->value('id');

        $this->patchJson('/api/v1/admin/gambar/' . $id, [])->assertUnprocessable();
        $this->patchJson('/api/v1/admin/gambar/' . $id, ['is_cover' => false])->assertUnprocessable();
    }

    public function test_hapus_cover_foto_berikutnya_jadi_cover_dan_file_terhapus(): void
    {
        $this->unggah([$this->foto(), $this->foto()]);
        [$cover, $lain] = $this->gedung->gambar()->get()->all();

        $this->deleteJson('/api/v1/admin/gambar/' . $cover->id)
            ->assertOk()
            ->assertJsonPath('data.jadi_draft', false)
            ->assertJsonCount(1, 'data.gambar');

        Storage::disk('public')->assertMissing($cover->path);
        $this->assertTrue($lain->fresh()->is_cover);
        $this->assertSame(0, $lain->fresh()->urutan);
    }

    public function test_hapus_foto_terakhir_gedung_publish_kembali_draft(): void
    {
        $this->unggah([$this->foto()]);
        $this->gedung->update(['status' => 'publish']);

        $this->deleteJson('/api/v1/admin/gambar/' . $this->gedung->gambar()->value('id'))
            ->assertOk()
            ->assertJsonPath('data.jadi_draft', true)
            ->assertJsonPath('data.status_gedung', 'draft');

        $this->assertSame('draft', $this->gedung->fresh()->status);
    }

    public function test_file_bersama_tidak_dihapus_selama_masih_dipakai(): void
    {
        Storage::disk('public')->put('gedung/demo/placeholder.svg', '<svg/>');
        $a = GambarGedung::factory()->for($this->gedung)->cover()->create(['path' => 'gedung/demo/placeholder.svg']);
        GambarGedung::factory()->create(['path' => 'gedung/demo/placeholder.svg']);

        $this->deleteJson('/api/v1/admin/gambar/' . $a->id)->assertOk();

        Storage::disk('public')->assertExists('gedung/demo/placeholder.svg');
    }

    public function test_gambar_tidak_ada_404(): void
    {
        $this->deleteJson('/api/v1/admin/gambar/999')->assertNotFound();
        $this->post('/api/v1/admin/gedung/999/gambar', ['gambar' => [$this->foto()]], ['Accept' => 'application/json'])->assertNotFound();
    }
}
