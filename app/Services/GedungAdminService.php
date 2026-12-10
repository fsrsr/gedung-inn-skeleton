<?php

namespace App\Services;

use App\Models\GambarGedung;
use App\Models\Gedung;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Operasi tulis admin untuk gedung dan fotonya (FR-22 s.d. FR-26, FR-32, BR-04).
 * Input diasumsikan sudah lolos Form Request.
 */
class GedungAdminService
{
    private const DISK = 'public';
    private const FOLDER = 'gedung';

    /** Kolom gedung yang boleh diisi dari form admin. */
    private const KOLOM = [
        'kategori_id', 'kecamatan_id', 'nama', 'alamat', 'latitude', 'longitude',
        'kapasitas_min', 'kapasitas_max', 'harga_mulai', 'satuan_harga', 'durasi_sesi_jam', 'durasi_minimal',
        'deskripsi', 'kontak_nama', 'kontak_wa', 'kontak_telepon', 'url_booking', 'url_website', 'instagram',
        'sumber_data', 'sumber_id', 'terakhir_diverifikasi', 'status',
    ];

    /** Tambah (gedung baru) atau ubah gedung beserta jenis acara dan fasilitasnya. */
    public function simpan(Gedung $gedung, array $data): Gedung
    {
        return DB::transaction(function () use ($gedung, $data) {
            $namaBerubah = $gedung->exists && $gedung->nama !== $data['nama'];

            $gedung->fill(array_intersect_key($data, array_flip(self::KOLOM)));

            // BR-04: slug unik mengikuti nama. Gedung lama ikut berganti slug kalau namanya diganti.
            if ($namaBerubah) {
                $gedung->slug = Gedung::slugUnik($data['nama'], $gedung->id);
            }

            $gedung->save();

            $gedung->jenisAcara()->sync($data['jenis_acara'] ?? []);
            $gedung->fasilitas()->sync($data['fasilitas'] ?? []);

            return $gedung;
        });
    }

    /** FR-26: tandai "sudah diverifikasi hari ini". */
    public function verifikasi(Gedung $gedung): Gedung
    {
        $gedung->forceFill(['terakhir_diverifikasi' => now()->toDateString()])->save();

        return $gedung;
    }

    // ---------------------------------------------------------------- Foto

    /**
     * Simpan foto dengan nama acak (NFR-06), urutan di belakang foto yang ada.
     * Kalau gedung belum punya cover, foto pertama yang diunggah menjadi cover.
     *
     * @param  array<int, UploadedFile>  $file
     * @return array<int, GambarGedung>
     */
    public function tambahGambar(Gedung $gedung, array $file): array
    {
        $tersimpan = [];

        try {
            return DB::transaction(function () use ($gedung, $file, &$tersimpan) {
                $urutan = (int) $gedung->gambar()->max('urutan');
                $adaFoto = $gedung->gambar()->exists();
                $perluCover = $gedung->gambar()->where('is_cover', true)->doesntExist();
                $hasil = [];

                foreach (array_values($file) as $i => $f) {
                    $path = $f->store(self::FOLDER, self::DISK); // hashName(): 40 karakter acak
                    $tersimpan[] = $path;

                    $hasil[] = $gedung->gambar()->create([
                        'path' => $path,
                        'urutan' => $adaFoto ? $urutan + $i + 1 : $i,
                        'is_cover' => $perluCover && $i === 0,
                    ]);
                }

                return $hasil;
            });
        } catch (\Throwable $e) {
            // Database gagal: jangan tinggalkan file yatim di storage.
            Storage::disk(self::DISK)->delete($tersimpan);
            throw $e;
        }
    }

    /** Pindahkan foto ke posisi baru (0 = paling depan) lalu nomori ulang urutan 0..n-1. */
    public function pindahkanGambar(GambarGedung $gambar, int $posisi): void
    {
        DB::transaction(function () use ($gambar, $posisi) {
            $daftar = $gambar->gedung->gambar()->get()->reject(fn ($g) => $g->id === $gambar->id)->values();
            $posisi = max(0, min($posisi, $daftar->count()));
            $daftar->splice($posisi, 0, [$gambar]);

            $this->nomoriUlang($daftar);
        });
    }

    /** Jadikan satu-satunya cover di gedungnya. */
    public function jadikanCover(GambarGedung $gambar): void
    {
        DB::transaction(function () use ($gambar) {
            GambarGedung::where('gedung_id', $gambar->gedung_id)
                ->whereKeyNot($gambar->id)
                ->where('is_cover', true)
                ->update(['is_cover' => false]);

            $gambar->forceFill(['is_cover' => true])->save();
        });
    }

    /**
     * Hapus foto + filenya. Kalau yang dihapus cover, foto terdepan berikutnya menjadi cover.
     * Kalau foto terakhir dihapus dari gedung publish, gedung kembali ke draft (BR-04).
     *
     * @return array{status_gedung: string, jadi_draft: bool}
     */
    public function hapusGambar(GambarGedung $gambar): array
    {
        $gedung = $gambar->gedung;
        $path = $gambar->path;

        $hasil = DB::transaction(function () use ($gambar, $gedung) {
            $wasCover = $gambar->is_cover;
            $gambar->delete();

            $sisa = $gedung->gambar()->get();
            $this->nomoriUlang($sisa);

            if ($wasCover && $sisa->isNotEmpty()) {
                $sisa->first()->forceFill(['is_cover' => true])->save();
            }

            $jadiDraft = false;
            if ($sisa->isEmpty() && $gedung->status === 'publish') {
                $gedung->forceFill(['status' => 'draft'])->save();
                $jadiDraft = true;
            }

            return ['status_gedung' => $gedung->status, 'jadi_draft' => $jadiDraft];
        });

        // File dihapus setelah database berhasil. Path dari import kurasi juga ada di folder ini.
        if (! $this->dipakaiGambarLain($path)) {
            Storage::disk(self::DISK)->delete($path);
        }

        return $hasil;
    }

    private function dipakaiGambarLain(string $path): bool
    {
        return GambarGedung::where('path', $path)->exists();
    }

    /** @param  \Illuminate\Support\Collection<int, GambarGedung>  $daftar */
    private function nomoriUlang($daftar): void
    {
        foreach ($daftar->values() as $i => $g) {
            if ($g->urutan !== $i) {
                $g->forceFill(['urutan' => $i])->save();
            }
        }
    }
}
