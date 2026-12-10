<?php

namespace App\Services;

use App\Models\Gedung;
use App\Support\Format;

/**
 * Isi pesan dan link wa.me (FR-13). Satu-satunya tempat pesan WA disusun.
 * - pesanAwal(): sebelum estimasi (TC-34)
 * - pesanEstimasi(): setelah estimasi, berisi angka yang sama dengan di layar (TC-35)
 */
class WhatsappMessageService
{
    /**
     * Contoh (docs/04-API-SPEC.md):
     *   Halo, saya menemukan Contoh Hall di Gedung Inn.
     *   Rencana acara: 14 Mar 2027, 300 tamu, 2 sesi.
     *   Layanan: Sound system, Kursi tambahan (20).
     *   Estimasi dari Gedung Inn: Rp32.700.000.
     *   Apakah tanggal tersebut masih tersedia?
     *
     * @param  array  $hasil  keluaran EstimasiService::hitung()
     */
    public function pesanEstimasi(Gedung $gedung, array $hasil, ?string $tanggalRencana = null): string
    {
        $rencana = [];
        if ($tanggalRencana) {
            $rencana[] = Format::tanggalPendek($tanggalRencana);
        }
        $rencana[] = number_format($hasil['jumlah_tamu'], 0, ',', '.') . ' tamu';
        $rencana[] = $hasil['durasi'] . ' ' . $hasil['satuan'];

        $baris = [
            "Halo, saya menemukan {$gedung->nama} di Gedung Inn.",
            'Rencana acara: ' . implode(', ', $rencana) . '.',
        ];

        if ($hasil['rincian_layanan']) {
            $baris[] = 'Layanan: ' . implode(', ', array_map(
                fn (array $l) => $l['satuan'] === 'per_unit' ? "{$l['nama']} ({$l['qty']})" : $l['nama'],
                $hasil['rincian_layanan']
            )) . '.';
        }

        $baris[] = 'Estimasi dari Gedung Inn: ' . Format::rupiah($hasil['total']) . '.';
        $baris[] = $tanggalRencana
            ? 'Apakah tanggal tersebut masih tersedia?'
            : 'Tanggal berapa saja yang masih tersedia?';

        return implode("\n", $baris);
    }

    /** Pesan awal sebelum estimasi dihitung: nama gedung + sumber "Gedung Inn". */
    public function pesanAwal(Gedung $gedung): string
    {
        return "Halo, saya menemukan {$gedung->nama} di Gedung Inn.\n"
            . 'Saya ingin bertanya tentang ketersediaan tanggal dan harga sewanya.';
    }

    /** Link wa.me dengan pesan terisi. Null kalau gedung tidak punya nomor WA. */
    public function link(Gedung $gedung, ?string $pesan = null): ?string
    {
        if (blank($gedung->kontak_wa)) {
            return null;
        }

        $pesan ??= $this->pesanAwal($gedung);

        return 'https://wa.me/' . $gedung->kontak_wa . '?text=' . rawurlencode($pesan);
    }
}
