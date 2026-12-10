<?php

namespace App\Services;

use App\Models\Fasilitas;
use App\Models\Gedung;
use App\Models\JenisAcara;
use App\Models\Kategori;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * CRUD master kategori, jenis acara, fasilitas (UC-11, FR-31).
 * Kecamatan tidak bisa diubah (30 kecamatan resmi Kota Bandung).
 *
 * Pemakaian dihitung termasuk gedung yang sudah di-soft delete, karena
 * relasinya di database ON DELETE RESTRICT (TC-64).
 */
class MasterAdminService
{
    /** jenis di URL => konfigurasi */
    public const JENIS = [
        'kategori' => ['model' => Kategori::class, 'label' => 'Kategori', 'slug' => true],
        'jenis-acara' => ['model' => JenisAcara::class, 'label' => 'Jenis acara', 'slug' => true],
        'fasilitas' => ['model' => Fasilitas::class, 'label' => 'Fasilitas', 'slug' => false],
    ];

    /** @return class-string<Model> */
    public function model(string $jenis): string
    {
        return self::JENIS[$jenis]['model'];
    }

    public function label(string $jenis): string
    {
        return self::JENIS[$jenis]['label'];
    }

    public function tabel(string $jenis): string
    {
        return (new (self::JENIS[$jenis]['model']))->getTable();
    }

    /** @return array<int, array{id:int, nama:string, slug:?string, jumlah_gedung:int}> */
    public function daftar(string $jenis): array
    {
        $model = $this->model($jenis);
        $pakai = $this->hitungPemakaian($jenis);

        return $model::query()->orderBy('nama')->get()->map(fn (Model $m) => [
            'id' => $m->id,
            'nama' => $m->nama,
            'slug' => $m->slug ?? null,
            'jumlah_gedung' => (int) ($pakai[$m->id] ?? 0),
        ])->all();
    }

    public function simpan(string $jenis, ?Model $item, string $nama): Model
    {
        $item ??= new ($this->model($jenis));
        $item->nama = $nama;

        // Slug mengikuti nama (dipakai filter katalog ?kategori=, ?jenis_acara=).
        if (self::JENIS[$jenis]['slug'] && ($item->isDirty('nama') || blank($item->slug))) {
            $item->slug = $this->slugUnik($jenis, $nama, $item->id);
        }

        $item->save();

        return $item;
    }

    /** @throws ValidationException jika masih dipakai gedung */
    public function hapus(string $jenis, Model $item): void
    {
        $jumlah = (int) ($this->hitungPemakaian($jenis, $item->id)[$item->id] ?? 0);

        if ($jumlah > 0) {
            throw ValidationException::withMessages([
                'nama' => "{$this->label($jenis)} \"{$item->nama}\" masih dipakai {$jumlah} gedung (termasuk gedung yang sudah dihapus) sehingga tidak bisa dihapus. Ganti dulu data gedung tersebut.",
            ]);
        }

        $item->delete();
    }

    /** @return array<int, int> id master => jumlah gedung */
    private function hitungPemakaian(string $jenis, ?int $id = null): array
    {
        $query = match ($jenis) {
            'kategori' => Gedung::withTrashed()->selectRaw('kategori_id as id, COUNT(*) as jumlah')->groupBy('kategori_id')
                ->when($id, fn ($q) => $q->where('kategori_id', $id))->toBase(),
            'jenis-acara' => DB::table('gedung_jenis_acara')->selectRaw('jenis_acara_id as id, COUNT(*) as jumlah')->groupBy('jenis_acara_id')
                ->when($id, fn ($q) => $q->where('jenis_acara_id', $id)),
            'fasilitas' => DB::table('gedung_fasilitas')->selectRaw('fasilitas_id as id, COUNT(*) as jumlah')->groupBy('fasilitas_id')
                ->when($id, fn ($q) => $q->where('fasilitas_id', $id)),
        };

        return $query->pluck('jumlah', 'id')->all();
    }

    private function slugUnik(string $jenis, string $nama, ?int $kecualiId): string
    {
        $model = $this->model($jenis);
        $dasar = Str::limit(Str::slug($nama), 110, '') ?: 'item';
        $slug = $dasar;
        $i = 2;

        while ($model::where('slug', $slug)->when($kecualiId, fn ($q) => $q->whereKeyNot($kecualiId))->exists()) {
            $slug = "{$dasar}-{$i}";
            $i++;
        }

        return $slug;
    }
}
