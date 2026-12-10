<?php

namespace Tests\Unit;

use App\Models\Gedung;
use App\Services\WhatsappMessageService;
use PHPUnit\Framework\TestCase;

/** FR-13 pesan WhatsApp tanpa estimasi (TC-34). Pesan dengan estimasi menyusul di S3-4. */
class WhatsappMessageServiceTest extends TestCase
{
    public function test_tc34_pesan_tanpa_estimasi_berisi_nama_gedung_dan_gedung_inn(): void
    {
        $service = new WhatsappMessageService();
        $gedung = new Gedung(['nama' => 'Aula Contoh Harmoni', 'kontak_wa' => '6281234567890']);

        $url = $service->link($gedung);

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);

        $pesan = rawurldecode(substr($url, strlen('https://wa.me/6281234567890?text=')));
        $this->assertStringContainsString('Aula Contoh Harmoni', $pesan);
        $this->assertStringContainsString('Gedung Inn', $pesan);
        $this->assertStringNotContainsString('Estimasi', $pesan);
    }

    public function test_karakter_khusus_di_nama_di_encode(): void
    {
        $service = new WhatsappMessageService();
        $gedung = new Gedung(['nama' => 'Gedung A&B #1', 'kontak_wa' => '6281234567890']);

        $url = $service->link($gedung);

        $this->assertStringNotContainsString('&B', $url);
        $this->assertStringNotContainsString('#1', $url);
        $this->assertStringContainsString('A%26B%20%231', $url);
    }

    private function hasil(array $ubah = []): array
    {
        return $ubah + [
            'durasi' => 2,
            'satuan' => 'sesi',
            'jumlah_tamu' => 300,
            'rincian_layanan' => [
                ['nama' => 'Sound system', 'satuan' => 'per_acara', 'qty' => 1, 'subtotal' => 2_500_000],
                ['nama' => 'Kursi tambahan', 'satuan' => 'per_unit', 'qty' => 20, 'subtotal' => 200_000],
            ],
            'total' => 32_700_000,
        ];
    }

    public function test_tc35_pesan_dengan_estimasi_sesuai_contoh_api_spec(): void
    {
        $pesan = (new WhatsappMessageService())->pesanEstimasi(
            new Gedung(['nama' => 'Contoh Hall']), $this->hasil(), '2027-03-14'
        );

        $this->assertSame(
            "Halo, saya menemukan Contoh Hall di Gedung Inn.\n"
            . "Rencana acara: 14 Mar 2027, 300 tamu, 2 sesi.\n"
            . "Layanan: Sound system, Kursi tambahan (20).\n"
            . "Estimasi dari Gedung Inn: Rp32.700.000.\n"
            . 'Apakah tanggal tersebut masih tersedia?',
            $pesan
        );
    }

    public function test_pesan_estimasi_tanpa_tanggal_dan_tanpa_layanan(): void
    {
        $pesan = (new WhatsappMessageService())->pesanEstimasi(
            new Gedung(['nama' => 'Contoh Hall']),
            $this->hasil(['rincian_layanan' => [], 'total' => 30_000_000, 'jumlah_tamu' => 1200]),
        );

        $this->assertStringContainsString("Rencana acara: 1.200 tamu, 2 sesi.\n", $pesan);
        $this->assertStringNotContainsString('Layanan:', $pesan);
        $this->assertStringContainsString('Estimasi dari Gedung Inn: Rp30.000.000.', $pesan);
        $this->assertStringContainsString('Tanggal berapa saja yang masih tersedia?', $pesan);
    }

    public function test_tanpa_nomor_wa_null(): void
    {
        $this->assertNull((new WhatsappMessageService())->link(new Gedung(['nama' => 'Gedung Contoh'])));
    }
}
