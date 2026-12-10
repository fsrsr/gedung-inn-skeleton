<?php

namespace App\Services;

use App\Models\Gedung;
use App\Models\LayananTambahan;
use Illuminate\Validation\ValidationException;

/**
 * Rumus estimasi biaya sewa (BR-01, FR-09 s.d. FR-11). Satu-satunya tempat total dihitung;
 * frontend hanya menampilkan hasil.
 *
 *   biaya_sewa = harga_mulai x durasi            (satuan paket: durasi selalu 1)
 *   layanan    : per_acara  = harga
 *                per_jam    = harga x durasi_jam  (jam: durasi, sesi: durasi x durasi_sesi_jam)
 *                per_orang  = harga x jumlah_tamu
 *                per_unit   = harga x qty
 *   total      = biaya_sewa + jumlah biaya layanan
 */
class EstimasiService
{
    public const DURASI_MAKS = 30;
    public const TAMU_MAKS = 10_000;
    public const QTY_MAKS = 1_000;
    public const CATATAN = 'Perkiraan, harga akhir mengikuti pengelola';

    /**
     * @param  Gedung  $gedung  relasi layananTambahan sebaiknya sudah di-load
     * @param  array<int, array{id:int, qty?:int|null}>  $layanan
     * @return array{durasi:int, satuan:string, durasi_jam:?int, jumlah_tamu:int, biaya_sewa:int,
     *               rincian_layanan:array<int, array{id:int, nama:string, satuan:string, harga:int, qty:int, subtotal:int}>,
     *               total:int, peringatan:array<int,string>, catatan:string}
     *
     * @throws ValidationException
     */
    public function hitung(Gedung $gedung, int $durasi, int $jumlahTamu, array $layanan = []): array
    {
        if (! $gedung->punyaHarga()) {
            throw ValidationException::withMessages(['gedung_id' => 'Harga gedung ini by request. Hubungi pengelola untuk harga.']);
        }

        $satuan = $gedung->satuan_harga;
        $durasi = $satuan === 'paket' ? 1 : $durasi;
        $this->cekDurasi($gedung, $durasi);

        if ($jumlahTamu < 1 || $jumlahTamu > self::TAMU_MAKS) {
            throw ValidationException::withMessages(['jumlah_tamu' => 'Jumlah tamu harus antara 1 dan ' . number_format(self::TAMU_MAKS, 0, ',', '.') . '.']);
        }

        $durasiJam = match ($satuan) {
            'jam' => $durasi,
            'sesi' => $gedung->durasi_sesi_jam ? $durasi * $gedung->durasi_sesi_jam : null,
            default => null,
        };

        $rincian = $this->rincianLayanan($gedung, $layanan, $durasiJam, $jumlahTamu);
        $biayaSewa = $gedung->harga_mulai * $durasi;

        $peringatan = [];
        if ($jumlahTamu > $gedung->kapasitas_max) {
            $peringatan[] = 'Jumlah tamu melebihi kapasitas maksimal gedung ('
                . number_format($gedung->kapasitas_max, 0, ',', '.') . ' orang).';
        }

        return [
            'durasi' => $durasi,
            'satuan' => $satuan,
            'durasi_jam' => $durasiJam,
            'jumlah_tamu' => $jumlahTamu,
            'biaya_sewa' => $biayaSewa,
            'rincian_layanan' => $rincian,
            'total' => $biayaSewa + array_sum(array_column($rincian, 'subtotal')),
            'peringatan' => $peringatan,
            'catatan' => self::CATATAN,
        ];
    }

    private function cekDurasi(Gedung $gedung, int $durasi): void
    {
        $minimal = max(1, (int) $gedung->durasi_minimal);

        if ($durasi < $minimal) {
            // TC-21: "Minimal sewa 4 jam"
            throw ValidationException::withMessages(['durasi' => "Minimal sewa {$minimal} {$gedung->satuan_harga}."]);
        }
        if ($durasi > self::DURASI_MAKS) {
            throw ValidationException::withMessages(['durasi' => 'Durasi maksimal ' . self::DURASI_MAKS . " {$gedung->satuan_harga}."]);
        }
    }

    private function rincianLayanan(Gedung $gedung, array $dipilih, ?int $durasiJam, int $jumlahTamu): array
    {
        if (! $dipilih) {
            return [];
        }

        /** @var \Illuminate\Support\Collection<int, LayananTambahan> $milikGedung */
        $milikGedung = $gedung->layananTambahan->keyBy('id');
        $rincian = [];
        $sudah = [];

        foreach (array_values($dipilih) as $i => $pilih) {
            $id = (int) ($pilih['id'] ?? 0);
            $l = $milikGedung->get($id);

            if (! $l) {
                throw ValidationException::withMessages(["layanan.{$i}.id" => 'Layanan tidak tersedia di gedung ini.']);
            }
            if (isset($sudah[$id])) {
                throw ValidationException::withMessages(["layanan.{$i}.id" => 'Layanan tidak boleh dipilih dua kali.']);
            }
            $sudah[$id] = true;

            $qty = 1;
            $subtotal = match ($l->satuan) {
                'per_acara' => $l->harga,
                'per_jam' => $l->harga * ($durasiJam ?? throw ValidationException::withMessages([
                    "layanan.{$i}.id" => "Layanan \"{$l->nama}\" per jam tidak berlaku untuk gedung dengan satuan {$gedung->satuan_harga}.",
                ])),
                'per_orang' => $l->harga * $jumlahTamu,
                'per_unit' => $l->harga * ($qty = $this->qty($pilih, $i, $l)),
            };

            $rincian[] = [
                'id' => $l->id,
                'nama' => $l->nama,
                'satuan' => $l->satuan,
                'harga' => $l->harga,
                'qty' => $qty,
                'subtotal' => $subtotal,
            ];
        }

        return $rincian;
    }

    private function qty(array $pilih, int $i, LayananTambahan $l): int
    {
        $qty = (int) ($pilih['qty'] ?? 0);

        if ($qty < 1 || $qty > self::QTY_MAKS) {
            throw ValidationException::withMessages([
                "layanan.{$i}.qty" => "Jumlah \"{$l->nama}\" harus antara 1 dan " . number_format(self::QTY_MAKS, 0, ',', '.') . '.',
            ]);
        }

        return $qty;
    }
}
