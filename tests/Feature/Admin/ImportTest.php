<?php

namespace Tests\Feature\Admin;

use App\Models\GambarGedung;
use App\Models\Gedung;
use App\Models\ImportLog;
use App\Models\User;
use App\Services\GedungImportService;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\JenisAcaraSeeder;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Import CSV gedung (UC-09, FR-27, FR-28, TC-65 s.d. TC-68). */
class ImportTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/admin/import';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([KecamatanSeeder::class, KategoriSeeder::class, JenisAcaraSeeder::class, FasilitasSeeder::class]);
        $this->admin = User::factory()->create();
    }

    /** Satu baris valid sesuai template, nama fiktif. */
    private function baris(int $i, array $ubah = []): array
    {
        return array_merge(array_combine(GedungImportService::KOLOM_TEMPLATE, GedungImportService::CONTOH_TEMPLATE), [
            'nama' => "Gedung Contoh Import {$i}",
            'sumber_id' => "osm:way/{$i}",
            'harga_mulai' => (string) (10_000_000 + $i * 100_000),
        ], $ubah);
    }

    /** @param  array<int, array<string, string>>  $baris */
    private function csv(array $baris, string $pemisah = ','): string
    {
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, array_keys($baris[0] ?? array_flip(GedungImportService::KOLOM_TEMPLATE)), $pemisah);
        foreach ($baris as $b) {
            fputcsv($fh, array_values($b), $pemisah);
        }
        rewind($fh);

        return stream_get_contents($fh);
    }

    /**
     * File sementara asli (bukan UploadedFile::fake) supaya MIME ditebak dari isi file
     * seperti saat upload sungguhan, bukan dari nama file.
     */
    private function unggah(string $isi, string $nama = 'gedung.csv')
    {
        $path = tempnam(sys_get_temp_dir(), 'imp');
        file_put_contents($path, $isi);
        $file = new UploadedFile($path, $nama, null, null, true);

        return $this->post(self::URL, ['file' => $file], ['Accept' => 'application/json']);
    }

    public function test_tanpa_login_401(): void
    {
        $this->postJson(self::URL)->assertUnauthorized();
        $this->getJson(self::URL . '/template')->assertUnauthorized();
    }

    public function test_template_csv_bisa_diunduh_dan_diimport_ulang(): void
    {
        Sanctum::actingAs($this->admin);

        $res = $this->get(self::URL . '/template')->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('template-import-gedung.csv', $res->headers->get('Content-Disposition'));

        $isi = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF" . implode(',', GedungImportService::KOLOM_TEMPLATE), $isi);

        // Template itu sendiri harus lolos import (contoh baris valid).
        $this->unggah($isi, 'template-import-gedung.csv')
            ->assertOk()
            ->assertJsonPath('data.dibuat', 1)
            ->assertJsonPath('data.gagal', 0);
        $this->assertSame('Gedung Contoh Hall', Gedung::first()->nama);
    }

    public function test_tc65_40_baris_valid_dibuat_berstatus_draft(): void
    {
        Sanctum::actingAs($this->admin);
        $baris = array_map(fn ($i) => $this->baris($i), range(1, 40));

        $this->unggah($this->csv($baris))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Import selesai: 40 dibuat, 0 diperbarui, 0 gagal')
            ->assertJsonPath('data.total_baris', 40)
            ->assertJsonPath('data.dibuat', 40)
            ->assertJsonPath('data.diperbarui', 0)
            ->assertJsonPath('data.gagal', 0)
            ->assertJsonPath('data.errors', []);

        $this->assertSame(40, Gedung::where('status', 'draft')->count());
        $this->assertSame(0, Gedung::where('status', 'publish')->count());

        $g = Gedung::where('sumber_id', 'osm:way/7')->with(['jenisAcara', 'fasilitas', 'kecamatan', 'kategori'])->first();
        $this->assertSame(10_700_000, $g->harga_mulai);
        $this->assertSame(['Pernikahan', 'Wisuda'], $g->jenisAcara->pluck('nama')->sort()->values()->all());
        $this->assertCount(3, $g->fasilitas);
        $this->assertSame('Coblong', $g->kecamatan->nama);
        $this->assertSame('6281234567890', $g->kontak_wa);

        $log = ImportLog::sole();
        $this->assertSame([$this->admin->id, 'gedung.csv', 40, 40, 0, 0], [$log->user_id, $log->nama_file, $log->total_baris, $log->dibuat, $log->diperbarui, $log->gagal]);
    }

    public function test_tc66_import_ulang_memperbarui_tanpa_duplikat_dan_status_dipertahankan(): void
    {
        Sanctum::actingAs($this->admin);
        $baris = array_map(fn ($i) => $this->baris($i), range(1, 5));
        $this->unggah($this->csv($baris))->assertJsonPath('data.dibuat', 5);

        // Gedung 2 sudah dilengkapi admin lalu dipublish.
        $publish = Gedung::where('sumber_id', 'osm:way/2')->first();
        GambarGedung::factory()->for($publish)->create(['is_cover' => true]);
        $publish->update(['status' => 'publish']);

        $baris[2]['harga_mulai'] = '99000000'; // baris file ke-4
        $this->unggah($this->csv($baris))
            ->assertOk()
            ->assertJsonPath('data.dibuat', 0)
            ->assertJsonPath('data.diperbarui', 5)
            ->assertJsonPath('data.gagal', 0);

        $this->assertSame(5, Gedung::count());
        $this->assertSame(99_000_000, Gedung::where('sumber_id', 'osm:way/3')->value('harga_mulai'));
        $this->assertSame('publish', $publish->fresh()->status);
        $this->assertSame(4, Gedung::where('status', 'draft')->count());
    }

    public function test_gedung_publish_yang_tidak_lagi_memenuhi_br04_diturunkan_ke_draft(): void
    {
        Sanctum::actingAs($this->admin);
        $this->unggah($this->csv([$this->baris(1)]));
        $g = Gedung::sole();
        GambarGedung::factory()->for($g)->create(['is_cover' => true]);
        $g->update(['status' => 'publish']);

        // Semua kanal kontak dikosongkan.
        $kosong = ['kontak_wa' => '', 'kontak_telepon' => '', 'url_booking' => '', 'url_website' => '', 'instagram' => ''];
        $this->unggah($this->csv([$this->baris(1, $kosong)]))
            ->assertOk()
            ->assertJsonPath('data.diperbarui', 1)
            ->assertJsonPath('data.peringatan.0.baris', 2)
            ->assertJsonPath('data.peringatan.0.pesan', 'Status diturunkan ke draft: Belum ada kanal kontak');

        $this->assertSame('draft', $g->fresh()->status);
    }

    public function test_tc67_baris_salah_dilaporkan_dengan_nomor_dan_alasan(): void
    {
        Sanctum::actingAs($this->admin);
        $baris = [
            $this->baris(1),
            $this->baris(2, ['kecamatan' => 'Cibiru Hilir']),                  // baris file 3
            $this->baris(3),
            $this->baris(4, ['url_website' => 'contoh.id', 'kapasitas_max' => '']), // baris file 5
            $this->baris(5, ['kategori' => 'gedung serbaguna']),              // tidak peka huruf besar/kecil
        ];

        $res = $this->unggah($this->csv($baris))
            ->assertOk()
            ->assertJsonPath('data.total_baris', 5)
            ->assertJsonPath('data.dibuat', 3)
            ->assertJsonPath('data.gagal', 2)
            ->assertJsonPath('data.errors.0.baris', 3)
            ->assertJsonPath('data.errors.0.nama', 'Gedung Contoh Import 2')
            ->assertJsonPath('data.errors.0.pesan', 'Kecamatan "Cibiru Hilir" tidak ditemukan.')
            ->assertJsonPath('data.errors.1.baris', 5);

        $pesan = $res->json('data.errors.1.pesan');
        $this->assertStringContainsString('Kapasitas maksimal wajib diisi.', $pesan);
        $this->assertStringContainsString('URL website harus diawali http:// atau https://.', $pesan);

        $this->assertSame(3, Gedung::count());
        $this->assertDatabaseMissing('gedung', ['sumber_id' => 'osm:way/2']);
        $this->assertSame(2, ImportLog::sole()->gagal);
        $this->assertSame(3, ImportLog::sole()->error_detail[0]['baris']);
    }

    public function test_tc68_file_bukan_csv_ditolak(): void
    {
        Sanctum::actingAs($this->admin);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        $this->unggah($png, 'foto.png')
            ->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'File harus berformat CSV (.csv).');
        // Gambar yang diganti namanya menjadi .csv juga ditolak.
        $this->unggah($png, 'foto.csv')
            ->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'File harus berformat CSV (.csv).');
        $this->postJson(self::URL, [])
            ->assertJsonPath('errors.file.0', 'Pilih file CSV yang akan diimport.');

        $this->assertSame(0, Gedung::count());
        $this->assertSame(0, ImportLog::count());
    }

    public function test_header_salah_atau_file_kosong_ditolak_seluruhnya(): void
    {
        Sanctum::actingAs($this->admin);

        $this->unggah("judul,harga\nGedung A,100\n")
            ->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'Kolom wajib tidak ada di header: nama, kategori, kecamatan, alamat, kapasitas_max. Gunakan template CSV.');
        $this->unggah(implode(',', GedungImportService::KOLOM_TEMPLATE) . "\n")
            ->assertJsonPath('errors.file.0', 'File CSV tidak berisi baris data.');
        $this->unggah('')
            ->assertUnprocessable();

        $this->assertSame(0, Gedung::count());
    }

    public function test_csv_excel_titik_koma_dan_gedung_ganda_dalam_satu_file(): void
    {
        Sanctum::actingAs($this->admin);
        $baris = [$this->baris(1), $this->baris(2), $this->baris(1, ['harga_mulai' => '1'])];

        $this->unggah($this->csv($baris, ';'))
            ->assertOk()
            ->assertJsonPath('data.dibuat', 2)
            ->assertJsonPath('data.gagal', 1)
            ->assertJsonPath('data.errors.0.baris', 4)
            ->assertJsonPath('data.errors.0.pesan', 'Gedung yang sama sudah ada di baris 2 file ini.');

        $g = Gedung::where('sumber_id', 'osm:way/1')->first();
        $this->assertSame(10_100_000, $g->harga_mulai);
        $this->assertCount(2, $g->jenisAcara); // "Pernikahan;Wisuda" tetap terbaca di dalam tanda kutip
    }

    public function test_tanpa_sumber_id_dicocokkan_dengan_nama_dan_kolom_foto_diabaikan(): void
    {
        Sanctum::actingAs($this->admin);
        $baris = [$this->baris(1, ['sumber_id' => '']) + ['foto' => 'tidak-ada.jpg']];

        $this->unggah($this->csv($baris))->assertJsonPath('data.dibuat', 1)->assertJsonPath('data.gagal', 0);
        $this->unggah($this->csv($baris))->assertJsonPath('data.diperbarui', 1);

        $this->assertSame(1, Gedung::count());
        $this->assertSame(0, GambarGedung::count());
    }
}
