<?php

namespace Tests\Feature\Database;

use App\Models\Fasilitas;
use App\Models\GambarGedung;
use App\Models\Gedung;
use App\Models\ImportLog;
use App\Models\JenisAcara;
use App\Models\Kategori;
use App\Models\Kecamatan;
use App\Models\KlikKontak;
use App\Models\LayananTambahan;
use App\Models\User;
use Database\Seeders\FasilitasSeeder;
use Database\Seeders\JenisAcaraSeeder;
use Database\Seeders\KategoriSeeder;
use Database\Seeders\KecamatanSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SkemaGedungTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([KecamatanSeeder::class, KategoriSeeder::class, JenisAcaraSeeder::class, FasilitasSeeder::class]);
    }

    public function test_factory_membuat_gedung_fiktif_dengan_relasi(): void
    {
        $gedung = Gedung::factory()->publish()->create();
        $gedung->jenisAcara()->attach(JenisAcara::first());
        $gedung->fasilitas()->attach(Fasilitas::first(), ['keterangan' => '20 unit']);
        LayananTambahan::factory()->for($gedung)->create(['satuan' => 'per_acara']);
        GambarGedung::factory()->for($gedung)->cover()->create();

        $gedung->refresh()->load(['kategori', 'kecamatan', 'jenisAcara', 'fasilitas', 'layananTambahan', 'gambar', 'cover']);

        $this->assertStringContainsString(' Contoh ', $gedung->nama);
        $this->assertSame('publish', $gedung->status);
        $this->assertNotNull($gedung->kategori);
        $this->assertNotNull($gedung->kecamatan);
        $this->assertCount(1, $gedung->jenisAcara);
        $this->assertSame('20 unit', $gedung->fasilitas->first()->pivot->keterangan);
        $this->assertCount(1, $gedung->layananTambahan);
        $this->assertTrue($gedung->cover->is_cover);
        $this->assertIsInt($gedung->harga_mulai);
    }

    public function test_default_status_draft_dan_durasi_minimal_satu(): void
    {
        $gedung = Gedung::create([
            'kategori_id' => Kategori::first()->id,
            'kecamatan_id' => Kecamatan::first()->id,
            'nama' => 'Gedung Contoh Minimal',
            'alamat' => 'Jl. Contoh, Bandung',
            'kapasitas_max' => 100,
        ])->refresh();

        $this->assertSame('draft', $gedung->status);
        $this->assertSame(1, $gedung->durasi_minimal);
        $this->assertNull($gedung->harga_mulai);
    }

    public function test_slug_dibuat_otomatis_dan_unik(): void
    {
        $a = Gedung::factory()->create(['nama' => 'Aula Contoh Harmoni', 'slug' => null]);
        $b = Gedung::factory()->create(['nama' => 'Aula Contoh Harmoni', 'slug' => null]);
        $a->delete(); // slug gedung yang di-soft delete tetap dianggap terpakai
        $c = Gedung::factory()->create(['nama' => 'Aula Contoh Harmoni', 'slug' => null]);

        $this->assertSame('aula-contoh-harmoni', $a->slug);
        $this->assertSame('aula-contoh-harmoni-2', $b->slug);
        $this->assertSame('aula-contoh-harmoni-3', $c->slug);
    }

    public function test_harga_by_request_disimpan_null(): void
    {
        $gedung = Gedung::factory()->byRequest()->create()->refresh();

        $this->assertNull($gedung->harga_mulai);
        $this->assertNull($gedung->satuan_harga);
        $this->assertFalse($gedung->punyaHarga());
    }

    public function test_sumber_id_unik_tapi_boleh_kosong(): void
    {
        Gedung::factory()->count(2)->create(['sumber_id' => null]);
        Gedung::factory()->create(['sumber_id' => 'osm:way/123456']);

        $this->expectException(QueryException::class);
        Gedung::factory()->create(['sumber_id' => 'osm:way/123456']);
    }

    public function test_enum_status_menolak_nilai_di_luar_daftar(): void
    {
        $this->expectException(QueryException::class);
        Gedung::factory()->create(['status' => 'arsip']);
    }

    public function test_soft_delete_gedung_tetap_ada_di_database(): void
    {
        $gedung = Gedung::factory()->publish()->create();
        $gedung->delete();

        $this->assertSoftDeleted('gedung', ['id' => $gedung->id]);
        $this->assertSame(0, Gedung::publish()->count());
        $this->assertSame(1, Gedung::withTrashed()->count());
    }

    public function test_hapus_permanen_gedung_ikut_menghapus_data_turunan(): void
    {
        $gedung = Gedung::factory()->create();
        $gedung->jenisAcara()->attach(JenisAcara::first());
        $gedung->fasilitas()->attach(Fasilitas::first());
        LayananTambahan::factory()->for($gedung)->create();
        GambarGedung::factory()->for($gedung)->create();
        KlikKontak::create(['gedung_id' => $gedung->id, 'kanal' => 'whatsapp', 'dengan_estimasi' => true]);

        $gedung->forceDelete();

        foreach (['gedung_jenis_acara', 'gedung_fasilitas', 'layanan_tambahan', 'gambar_gedung', 'klik_kontak'] as $tabel) {
            $this->assertDatabaseCount($tabel, 0);
        }
    }

    public function test_kategori_yang_dipakai_gedung_tidak_bisa_dihapus(): void
    {
        $gedung = Gedung::factory()->create();

        $this->expectException(QueryException::class);
        $gedung->kategori->delete();
    }

    public function test_fasilitas_dan_jenis_acara_yang_dipakai_tidak_bisa_dihapus(): void
    {
        $gedung = Gedung::factory()->create();
        $fasilitas = Fasilitas::first();
        $jenisAcara = JenisAcara::first();
        $gedung->fasilitas()->attach($fasilitas);
        $gedung->jenisAcara()->attach($jenisAcara);

        try {
            $fasilitas->delete();
            $this->fail('Fasilitas yang dipakai gedung seharusnya tidak bisa dihapus');
        } catch (QueryException) {
            $this->assertDatabaseHas('fasilitas', ['id' => $fasilitas->id]);
        }

        $this->expectException(QueryException::class);
        $jenisAcara->delete();
    }

    public function test_klik_kontak_tidak_menyimpan_data_pengunjung(): void
    {
        // TC-41 / BR-03
        $kolom = Schema::getColumnListing('klik_kontak');
        sort($kolom);

        $this->assertSame(['created_at', 'dengan_estimasi', 'gedung_id', 'id', 'kanal'], $kolom);
    }

    public function test_klik_kontak_dan_import_log_hanya_punya_created_at(): void
    {
        $gedung = Gedung::factory()->create();
        $klik = KlikKontak::create(['gedung_id' => $gedung->id, 'kanal' => 'booking']);

        $log = ImportLog::create([
            'user_id' => User::factory()->create()->id,
            'nama_file' => 'gedung.csv',
            'total_baris' => 3,
            'dibuat' => 1,
            'diperbarui' => 1,
            'gagal' => 1,
            'error_detail' => [['baris' => 3, 'pesan' => "Kecamatan 'X' tidak ditemukan"]],
        ]);

        $this->assertNotNull($klik->created_at);
        $this->assertFalse($klik->fresh()->dengan_estimasi);
        $this->assertSame(3, $log->fresh()->error_detail[0]['baris']);
        $this->assertFalse(Schema::hasColumn('klik_kontak', 'updated_at'));
        $this->assertFalse(Schema::hasColumn('import_logs', 'updated_at'));
    }

    public function test_kanal_klik_di_luar_enum_ditolak_database(): void
    {
        $gedung = Gedung::factory()->create();

        $this->expectException(QueryException::class);
        KlikKontak::create(['gedung_id' => $gedung->id, 'kanal' => 'abc']);
    }
}
