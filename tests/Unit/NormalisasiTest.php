<?php

namespace Tests\Unit;

use App\Support\Normalisasi;
use PHPUnit\Framework\TestCase;

class NormalisasiTest extends TestCase
{
    public function test_tc59_nomor_ke_format_62(): void
    {
        $this->assertSame('6281234567890', Normalisasi::nomor('0812-3456-7890'));
        $this->assertSame('6281234567890', Normalisasi::nomor('+62 812 3456 7890'));
        $this->assertSame('6281234567890', Normalisasi::nomor('81234567890'));
        $this->assertSame('62224567890', Normalisasi::nomor('(022) 4567890'));
        $this->assertNull(Normalisasi::nomor('  '));
        $this->assertNull(Normalisasi::nomor(null));
        $this->assertSame('abc', Normalisasi::nomor('abc')); // dibiarkan supaya gagal validasi
    }

    public function test_instagram(): void
    {
        $this->assertSame('contohhall', Normalisasi::instagram('@contohhall'));
        $this->assertSame('contohhall', Normalisasi::instagram('https://www.instagram.com/contohhall/'));
        $this->assertNull(Normalisasi::instagram('@'));
    }

    public function test_angka_rupiah(): void
    {
        $this->assertSame('15000000', Normalisasi::angka('Rp 15.000.000'));
        $this->assertSame('300', Normalisasi::angka('300'));
        $this->assertNull(Normalisasi::angka(''));
        $this->assertSame('1,5', Normalisasi::angka('1,5'));
        $this->assertSame(300, Normalisasi::angka(300));
    }
}
