<?php

namespace App\Services;

use App\Models\Gedung;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Ringkasan dashboard admin (FR-33, S5-1, S5-2).
 *
 * Angka klik diambil dari StatistikKlikService (satu sumber hitungan): satu panggilan
 * untuk 30 hari, lalu 7 hari terakhir dijumlah dari data harian (tanpa query tambahan).
 */
class DashboardService
{
    /** Gedung dianggap perlu dicek ulang jika terakhir diverifikasi lebih dari 90 hari lalu. */
    public const BATAS_VERIFIKASI_HARI = 90;

    public const HARI_GRAFIK = 30;

    public const JUMLAH_TOP = 5;

    public const MAKS_DAFTAR_VERIFIKASI = 10;

    public function __construct(private readonly StatistikKlikService $statistik)
    {
    }

    public function ringkasan(): array
    {
        $hariIni = CarbonImmutable::today();
        $klik = $this->statistik->hitung($hariIni->subDays(self::HARI_GRAFIK - 1), $hariIni);
        $harian = $klik['harian'];

        $jumlahStatus = Gedung::query()
            ->selectRaw("SUM(status = 'publish') as publish, SUM(status = 'draft') as draft")
            ->first();

        return [
            'gedung_publish' => (int) $jumlahStatus->publish,
            'gedung_draft' => (int) $jumlahStatus->draft,
            'klik_7_hari' => array_sum(array_column(array_slice($harian, -7), 'total')),
            'klik_30_hari' => $klik['total'],
            'persen_dengan_estimasi' => $klik['persen_dengan_estimasi'],
            'top_gedung' => array_map(fn (array $g) => [
                'gedung_id' => $g['gedung_id'],
                'nama' => $g['nama'],
                'status' => $g['status'],
                'total' => $g['total'],
            ], array_slice($klik['per_gedung'], 0, self::JUMLAH_TOP)),
            'harian' => $harian,
            'belum_diverifikasi' => $this->belumDiverifikasi($hariIni),
        ];
    }

    /** @return array{total:int, batas_hari:int, data:array<int, array<string, mixed>>} */
    private function belumDiverifikasi(CarbonImmutable $hariIni): array
    {
        $batas = $hariIni->subDays(self::BATAS_VERIFIKASI_HARI);
        $query = fn (): Builder => Gedung::query()->where(fn (Builder $q) => $q
            ->whereNull('terakhir_diverifikasi')
            ->orWhereDate('terakhir_diverifikasi', '<', $batas->toDateString()));

        $data = $query()
            // Belum pernah diverifikasi paling atas, lalu yang paling lama.
            ->orderByRaw('terakhir_diverifikasi IS NOT NULL')
            ->orderBy('terakhir_diverifikasi')
            ->orderBy('nama')
            ->limit(self::MAKS_DAFTAR_VERIFIKASI)
            ->get(['id', 'nama', 'status', 'terakhir_diverifikasi'])
            ->map(fn (Gedung $g) => [
                'id' => $g->id,
                'nama' => $g->nama,
                'status' => $g->status,
                'terakhir_diverifikasi' => $g->terakhir_diverifikasi?->toDateString(),
                'hari_sejak' => $g->terakhir_diverifikasi
                    ? (int) $g->terakhir_diverifikasi->startOfDay()->diffInDays($hariIni)
                    : null,
            ])
            ->all();

        return [
            'total' => $query()->count(),
            'batas_hari' => self::BATAS_VERIFIKASI_HARI,
            'data' => $data,
        ];
    }
}
