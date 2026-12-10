<?php

namespace Tests\Unit;

use App\Models\Gedung;
use App\Services\BandingkanService;
use PHPUnit\Framework\TestCase;

/** BR-05 sorotan nilai terbaik (TC-22). */
class BandingkanServiceTest extends TestCase
{
    private function g(int $id, ?int $harga, ?string $satuan, int $durasiMinimal, int $kapasitas, int $fasilitas): Gedung
    {
        $g = new Gedung([
            'harga_mulai' => $harga,
            'satuan_harga' => $satuan,
            'durasi_minimal' => $durasiMinimal,
            'kapasitas_max' => $kapasitas,
        ]);
        $g->id = $id;
        $g->fasilitas_count = $fasilitas;

        return $g;
    }

    public function test_tc22_harga_minimal_sewa_dan_kapasitas_disorot(): void
    {
        $hasil = (new BandingkanService())->sorotan(collect([
            $this->g(1, 500_000, 'jam', 2, 300, 4),   // minimal sewa 1.000.000
            $this->g(2, 450_000, 'jam', 2, 200, 6),   // minimal sewa   900.000 (terbaik)
            $this->g(3, null, null, 1, 800, 5),       // by request, kapasitas terbesar
        ]));

        $this->assertSame([2], $hasil['harga_minimal_sewa']);
        $this->assertSame([3], $hasil['kapasitas']);
        $this->assertSame([2], $hasil['fasilitas']);
    }

    public function test_harga_hanya_dibandingkan_dalam_satuan_sama(): void
    {
        $hasil = (new BandingkanService())->sorotan(collect([
            $this->g(1, 500_000, 'jam', 4, 300, 1),        // 2.000.000 / jam: sendirian, tidak disorot
            $this->g(2, 20_000_000, 'paket', 1, 300, 1),   // paket
            $this->g(3, 15_000_000, 'paket', 1, 300, 1),   // paket termurah
        ]));

        $this->assertSame([3], $hasil['harga_minimal_sewa']);
        // Kapasitas & fasilitas sama semua: tidak ada yang disorot.
        $this->assertSame([], $hasil['kapasitas']);
        $this->assertSame([], $hasil['fasilitas']);
    }

    public function test_nilai_seri_disorot_semua_dan_satu_gedung_tidak_disorot(): void
    {
        $service = new BandingkanService();

        $seri = $service->sorotan(collect([
            $this->g(1, 1_000_000, 'hari', 1, 500, 3),
            $this->g(2, 1_000_000, 'hari', 1, 500, 3),
            $this->g(3, 2_000_000, 'hari', 1, 200, 1),
        ]));
        $this->assertSame([1, 2], $seri['harga_minimal_sewa']);
        $this->assertSame([1, 2], $seri['kapasitas']);

        $satu = $service->sorotan(collect([$this->g(1, 1_000_000, 'hari', 1, 500, 3)]));
        $this->assertSame(['harga_minimal_sewa' => [], 'kapasitas' => [], 'fasilitas' => []], $satu);
    }

    public function test_harga_minimal_sewa_model(): void
    {
        $this->assertSame(2_000_000, $this->g(1, 500_000, 'jam', 4, 1, 0)->hargaMinimalSewa());
        $this->assertSame(9_000_000, $this->g(1, 9_000_000, 'paket', 3, 1, 0)->hargaMinimalSewa());
        $this->assertNull($this->g(1, null, null, 1, 1, 0)->hargaMinimalSewa());
    }
}
