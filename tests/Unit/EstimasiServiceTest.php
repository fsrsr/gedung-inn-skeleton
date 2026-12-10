<?php

namespace Tests\Unit;

use App\Models\Gedung;
use App\Models\LayananTambahan;
use App\Services\EstimasiService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * BR-01 rumus estimasi (TC-17 s.d. TC-21) tanpa database.
 * Memakai Tests\TestCase karena ValidationException butuh container Laravel.
 */
class EstimasiServiceTest extends TestCase
{
    private EstimasiService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new EstimasiService();
    }

    /** @param  array<int, array{0:int,1:string,2:int,3:string}>  $layanan  [id, nama, harga, satuan] */
    private function gedung(array $atribut, array $layanan = []): Gedung
    {
        $g = new Gedung($atribut + [
            'nama' => 'Gedung Contoh Melati',
            'kapasitas_max' => 500,
            'durasi_minimal' => 1,
            'durasi_sesi_jam' => null,
        ]);

        $g->setRelation('layananTambahan', collect(array_map(function ($l) {
            $m = new LayananTambahan(['nama' => $l[1], 'harga' => $l[2], 'satuan' => $l[3]]);
            $m->id = $l[0];

            return $m;
        }, $layanan)));

        return $g;
    }

    private function pesanError(callable $fn): array
    {
        try {
            $fn();
        } catch (ValidationException $e) {
            return $e->errors();
        }
        $this->fail('ValidationException tidak dilempar.');
    }

    // ------------------------------------------------------------ Satuan gedung

    public function test_satuan_jam(): void
    {
        $hasil = $this->service->hitung($this->gedung(['harga_mulai' => 750_000, 'satuan_harga' => 'jam', 'durasi_minimal' => 4]), 5, 100);

        $this->assertSame(3_750_000, $hasil['biaya_sewa']);
        $this->assertSame(3_750_000, $hasil['total']);
        $this->assertSame(5, $hasil['durasi_jam']);
        $this->assertSame('Perkiraan, harga akhir mengikuti pengelola', $hasil['catatan']);
    }

    public function test_tc17_satuan_sesi_15jt_2_sesi(): void
    {
        $hasil = $this->service->hitung($this->gedung(['harga_mulai' => 15_000_000, 'satuan_harga' => 'sesi', 'durasi_sesi_jam' => 6]), 2, 300);

        $this->assertSame(30_000_000, $hasil['total']);
        $this->assertSame(12, $hasil['durasi_jam']);
    }

    public function test_satuan_hari(): void
    {
        $hasil = $this->service->hitung($this->gedung(['harga_mulai' => 8_000_000, 'satuan_harga' => 'hari']), 3, 200);

        $this->assertSame(24_000_000, $hasil['total']);
        $this->assertNull($hasil['durasi_jam']);
    }

    public function test_satuan_paket_durasi_selalu_1(): void
    {
        $hasil = $this->service->hitung($this->gedung(['harga_mulai' => 120_000_000, 'satuan_harga' => 'paket']), 7, 400);

        $this->assertSame(1, $hasil['durasi']);
        $this->assertSame(120_000_000, $hasil['total']);
    }

    // ------------------------------------------------------------ Layanan

    public function test_layanan_per_acara_per_unit_dan_contoh_api_spec(): void
    {
        // Contoh docs/04-API-SPEC.md: 2 sesi x 15 jt + sound system 2,5 jt + 20 kursi x 10 rb = 32,7 jt
        $g = $this->gedung(['harga_mulai' => 15_000_000, 'satuan_harga' => 'sesi', 'durasi_sesi_jam' => 6], [
            [3, 'Sound system', 2_500_000, 'per_acara'],
            [5, 'Kursi tambahan', 10_000, 'per_unit'],
        ]);

        $hasil = $this->service->hitung($g, 2, 300, [['id' => 3, 'qty' => 99], ['id' => 5, 'qty' => 20]]);

        $this->assertSame(30_000_000, $hasil['biaya_sewa']);
        $this->assertSame(2_500_000, $hasil['rincian_layanan'][0]['subtotal']);
        $this->assertSame(1, $hasil['rincian_layanan'][0]['qty'], 'qty diabaikan untuk per_acara');
        $this->assertSame(200_000, $hasil['rincian_layanan'][1]['subtotal']);
        $this->assertSame(20, $hasil['rincian_layanan'][1]['qty']);
        $this->assertSame(32_700_000, $hasil['total']);
    }

    public function test_layanan_per_jam_pada_satuan_jam_dan_sesi(): void
    {
        $layanan = [[1, 'Operator', 150_000, 'per_jam']];

        $jam = $this->service->hitung($this->gedung(['harga_mulai' => 500_000, 'satuan_harga' => 'jam'], $layanan), 4, 50, [['id' => 1]]);
        $this->assertSame(600_000, $jam['rincian_layanan'][0]['subtotal']);

        $sesi = $this->service->hitung($this->gedung(['harga_mulai' => 5_000_000, 'satuan_harga' => 'sesi', 'durasi_sesi_jam' => 5], $layanan), 2, 50, [['id' => 1]]);
        $this->assertSame(1_500_000, $sesi['rincian_layanan'][0]['subtotal'], '2 sesi x 5 jam x 150 rb');
    }

    public function test_layanan_per_jam_ditolak_untuk_satuan_hari(): void
    {
        $g = $this->gedung(['harga_mulai' => 8_000_000, 'satuan_harga' => 'hari'], [[1, 'Operator', 150_000, 'per_jam']]);

        $errors = $this->pesanError(fn () => $this->service->hitung($g, 1, 50, [['id' => 1]]));

        $this->assertStringContainsString('per jam tidak berlaku', $errors['layanan.0.id'][0]);
    }

    public function test_tc18_layanan_per_orang_300_tamu_x_50rb(): void
    {
        $g = $this->gedung(['harga_mulai' => 10_000_000, 'satuan_harga' => 'paket'], [[2, 'Catering', 50_000, 'per_orang']]);

        $hasil = $this->service->hitung($g, 1, 300, [['id' => 2]]);

        $this->assertSame(15_000_000, $hasil['rincian_layanan'][0]['subtotal']);
        $this->assertSame(25_000_000, $hasil['total']);
    }

    public function test_layanan_per_unit_qty_wajib_dan_dibatasi(): void
    {
        $g = $this->gedung(['harga_mulai' => 1_000_000, 'satuan_harga' => 'hari'], [[5, 'Kursi', 10_000, 'per_unit']]);

        $this->assertArrayHasKey('layanan.0.qty', $this->pesanError(fn () => $this->service->hitung($g, 1, 10, [['id' => 5]])));
        $this->assertArrayHasKey('layanan.0.qty', $this->pesanError(fn () => $this->service->hitung($g, 1, 10, [['id' => 5, 'qty' => 1001]])));
    }

    public function test_layanan_bukan_milik_gedung_dan_ganda_ditolak(): void
    {
        $g = $this->gedung(['harga_mulai' => 1_000_000, 'satuan_harga' => 'hari'], [[5, 'Sound', 10_000, 'per_acara']]);

        $this->assertSame(
            ['Layanan tidak tersedia di gedung ini.'],
            $this->pesanError(fn () => $this->service->hitung($g, 1, 10, [['id' => 99]]))['layanan.0.id']
        );
        $this->assertArrayHasKey('layanan.1.id', $this->pesanError(fn () => $this->service->hitung($g, 1, 10, [['id' => 5], ['id' => 5]])));
    }

    // ------------------------------------------------------------ Batas & peringatan

    public function test_tc21_durasi_di_bawah_minimal_ditolak(): void
    {
        $g = $this->gedung(['harga_mulai' => 500_000, 'satuan_harga' => 'jam', 'durasi_minimal' => 4]);

        $this->assertSame(['Minimal sewa 4 jam.'], $this->pesanError(fn () => $this->service->hitung($g, 3, 50))['durasi']);
        $this->assertSame(2_000_000, $this->service->hitung($g, 4, 50)['total']);
    }

    public function test_durasi_di_atas_30_ditolak(): void
    {
        $g = $this->gedung(['harga_mulai' => 500_000, 'satuan_harga' => 'jam']);

        $this->assertArrayHasKey('durasi', $this->pesanError(fn () => $this->service->hitung($g, 31, 50)));
    }

    public function test_harga_null_ditolak(): void
    {
        $g = $this->gedung(['harga_mulai' => null, 'satuan_harga' => null]);

        $this->assertStringContainsString('by request', $this->pesanError(fn () => $this->service->hitung($g, 1, 50))['gedung_id'][0]);
    }

    public function test_tc19_tamu_melebihi_kapasitas_diberi_peringatan_bukan_ditolak(): void
    {
        $g = $this->gedung(['harga_mulai' => 1_000_000, 'satuan_harga' => 'hari', 'kapasitas_max' => 500]);

        $this->assertSame([], $this->service->hitung($g, 1, 500)['peringatan']);
        $hasil = $this->service->hitung($g, 1, 501);
        $this->assertCount(1, $hasil['peringatan']);
        $this->assertStringContainsString('melebihi kapasitas', $hasil['peringatan'][0]);
    }

    public function test_jumlah_tamu_di_luar_batas_ditolak(): void
    {
        $g = $this->gedung(['harga_mulai' => 1_000_000, 'satuan_harga' => 'hari']);

        $this->assertArrayHasKey('jumlah_tamu', $this->pesanError(fn () => $this->service->hitung($g, 1, 0)));
        $this->assertArrayHasKey('jumlah_tamu', $this->pesanError(fn () => $this->service->hitung($g, 1, 10_001)));
    }
}
