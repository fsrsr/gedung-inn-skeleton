<?php

namespace App\Services;

use App\Models\Gedung;
use App\Models\KlikKontak;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Statistik klik tombol kontak (FR-29, UC-10, TC-69).
 *
 * Semua agregasi dilakukan di database (GROUP BY), bukan di PHP, supaya tetap
 * ringan walau jumlah klik banyak. Rentang tanggal inklusif di kedua ujung,
 * memakai zona waktu aplikasi (Asia/Jakarta).
 */
class StatistikKlikService
{
    public const HARI_DEFAULT = 30;

    /**
     * @return array{periode: array{dari:string, sampai:string}, gedung: ?array{id:int, nama:string},
     *               total:int, per_kanal: array<string,int>, persen_dengan_estimasi: float,
     *               per_gedung: array<int, array<string, mixed>>, harian: array<int, array{tanggal:string, total:int}>}
     */
    public function hitung(CarbonImmutable $dari, CarbonImmutable $sampai, ?int $gedungId = null): array
    {
        $dari = $dari->startOfDay();
        $sampai = $sampai->endOfDay();

        $dasar = fn (): Builder => KlikKontak::query()
            ->whereBetween('created_at', [$dari, $sampai])
            ->when($gedungId, fn (Builder $q) => $q->where('gedung_id', $gedungId));

        $perKanal = array_fill_keys(KlikKontak::KANAL, 0);
        foreach ($dasar()->select('kanal', DB::raw('COUNT(*) as jumlah'))->groupBy('kanal')->get() as $baris) {
            $perKanal[$baris->kanal] = (int) $baris->jumlah;
        }
        $total = array_sum($perKanal);
        $denganEstimasi = $total ? $dasar()->where('dengan_estimasi', true)->count() : 0;

        return [
            'periode' => ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()],
            'gedung' => $gedungId ? $this->infoGedung($gedungId) : null,
            'total' => $total,
            'per_kanal' => $perKanal,
            'persen_dengan_estimasi' => $total ? round($denganEstimasi / $total * 100, 1) : 0.0,
            'per_gedung' => $this->perGedung($dasar()),
            'harian' => $this->harian($dasar(), $dari, $sampai),
        ];
    }

    /** Total per gedung, urut terbanyak, dengan rincian kanal. */
    private function perGedung(Builder $query): array
    {
        $kolomKanal = collect(KlikKontak::KANAL)
            ->map(fn (string $k) => DB::raw("SUM(CASE WHEN kanal = '{$k}' THEN 1 ELSE 0 END) as {$k}"))
            ->all();

        $baris = $query
            ->select('gedung_id', DB::raw('COUNT(*) as total'), DB::raw('SUM(dengan_estimasi) as jumlah_estimasi'), ...$kolomKanal)
            ->groupBy('gedung_id')
            ->orderByDesc('total')
            ->orderBy('gedung_id')
            ->get();

        // Satu query untuk nama gedung (termasuk yang sudah dihapus), tanpa N+1.
        $gedung = Gedung::withTrashed()
            ->whereIn('id', $baris->pluck('gedung_id'))
            ->get(['id', 'nama', 'slug', 'status', 'deleted_at'])
            ->keyBy('id');

        return $baris->map(function ($b) use ($gedung) {
            $g = $gedung->get($b->gedung_id);
            $hasil = [
                'gedung_id' => (int) $b->gedung_id,
                'nama' => $g?->nama ?? 'Gedung #' . $b->gedung_id,
                'slug' => $g?->slug,
                'status' => $g?->trashed() ? 'dihapus' : $g?->status,
                'total' => (int) $b->total,
                'dengan_estimasi' => (int) $b->jumlah_estimasi,
            ];
            foreach (KlikKontak::KANAL as $k) {
                $hasil[$k] = (int) $b->{$k};
            }

            return $hasil;
        })->values()->all();
    }

    /** Jumlah klik per hari; hari tanpa klik tetap muncul dengan total 0 (untuk grafik S5-2). */
    private function harian(Builder $query, CarbonImmutable $dari, CarbonImmutable $sampai): array
    {
        $jumlah = $query
            ->select(DB::raw('DATE(created_at) as tanggal'), DB::raw('COUNT(*) as total'))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('total', 'tanggal');

        $hasil = [];
        foreach (CarbonPeriod::create($dari->startOfDay(), $sampai->startOfDay()) as $hari) {
            $tanggal = $hari->toDateString();
            $hasil[] = ['tanggal' => $tanggal, 'total' => (int) ($jumlah[$tanggal] ?? 0)];
        }

        return $hasil;
    }

    private function infoGedung(int $id): ?array
    {
        $g = Gedung::withTrashed()->find($id, ['id', 'nama']);

        return $g ? ['id' => $g->id, 'nama' => $g->nama] : null;
    }
}
