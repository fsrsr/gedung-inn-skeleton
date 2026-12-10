<?php

namespace App\Services;

use App\Models\Fasilitas;
use App\Models\GambarGedung;
use App\Models\Gedung;
use App\Models\JenisAcara;
use App\Models\Kategori;
use App\Models\Kecamatan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Memasukkan baris CSV gedung (template docs/03-ERD.md bagian 4) ke database.
 *
 * Dipakai sekarang oleh KurasiGedungSeeder (S1-5). Sprint 4 (S4-5) tinggal
 * menambahkan halaman upload, ImportLog, dan template unduhan di atas service ini.
 *
 * - Upsert: `sumber_id` yang sudah ada memperbarui gedung itu; tanpa `sumber_id`
 *   dicocokkan dengan nama yang sama persis; selain itu gedung baru dibuat.
 * - Kategori, kecamatan, jenis acara, fasilitas dicocokkan berdasarkan nama
 *   (tidak peka huruf besar/kecil). Nama yang tidak ditemukan membuat baris gagal.
 * - Status `publish` hanya jika memenuhi BR-04 (foto, jenis acara, kanal kontak); selain itu `draft`.
 */
class GedungImportService
{
    public const EKSTENSI_FOTO = ['jpg', 'jpeg', 'png', 'webp'];

    /** @var array<string, array<string, int>> cache nama (huruf kecil) => id per master */
    private array $master = [];

    /**
     * Baca CSV menjadi daftar baris asosiatif, dikunci nomor baris file (header = baris 1).
     *
     * @return array<int, array<string, string|null>>
     */
    public function bacaCsv(string $path): array
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException("File CSV tidak ditemukan: {$path}");
        }

        $fh = fopen($path, 'r');
        $header = fgetcsv($fh);
        if (! $header) {
            fclose($fh);
            throw new RuntimeException('File CSV kosong.');
        }
        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header);

        $hasil = [];
        $nomor = 1;
        while (($kolom = fgetcsv($fh)) !== false) {
            $nomor++;
            if ($kolom === [null] || count(array_filter($kolom, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue; // baris kosong
            }
            $kolom = array_pad(array_slice($kolom, 0, count($header)), count($header), null);
            $hasil[$nomor] = array_combine($header, $kolom);
        }
        fclose($fh);

        return $hasil;
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $baris  nomor baris => data
     * @param  array{folder_foto?:?string, verifikasi_default?:?string}  $opsi
     * @return array{dibuat:int, diperbarui:int, publish:int, draft:array<int, array{baris:int, nama:string, alasan:string}>,
     *               peringatan:array<int, array{baris:int, nama:string, pesan:string}>,
     *               gagal:array<int, array{baris:int, nama:?string, pesan:array<int, string>}>}
     */
    public function import(iterable $baris, array $opsi = []): array
    {
        $laporan = ['dibuat' => 0, 'diperbarui' => 0, 'publish' => 0, 'draft' => [], 'peringatan' => [], 'gagal' => []];

        foreach ($baris as $nomor => $data) {
            try {
                [$aksi, $gedung, $alasanDraft] = $this->importBaris($data, $opsi);
                $laporan[$aksi]++;
                if ($gedung->status === 'publish') {
                    $laporan['publish']++;
                } else {
                    $laporan['draft'][] = ['baris' => $nomor, 'nama' => $gedung->nama, 'alasan' => $alasanDraft];
                }
                // Gedung per jam hampir selalu punya minimal sewa; kosong kemungkinan lupa diisi.
                if ($gedung->satuan_harga === 'jam' && blank($data['durasi_minimal'] ?? null)) {
                    $laporan['peringatan'][] = [
                        'baris' => $nomor,
                        'nama' => $gedung->nama,
                        'pesan' => 'durasi_minimal kosong, dianggap 1 jam. Cek apakah ada minimal sewa.',
                    ];
                }
            } catch (ValidationException $e) {
                $laporan['gagal'][] = [
                    'baris' => $nomor,
                    'nama' => $data['nama'] ?? null,
                    'pesan' => collect($e->errors())->flatten()->values()->all(),
                ];
            }
        }

        return $laporan;
    }

    /**
     * @return array{0:'dibuat'|'diperbarui', 1:Gedung, 2:?string} aksi, gedung, alasan draft
     *
     * @throws ValidationException
     */
    public function importBaris(array $mentah, array $opsi = []): array
    {
        $d = $this->normalisasi($mentah);
        $verifikasiDefault = $opsi['verifikasi_default'] ?? null;
        $relasi = $this->cocokkanMaster($d);
        $foto = $this->daftarFoto($d['foto'] ?? null, $opsi['folder_foto'] ?? null);

        $validator = Validator::make($d, $this->rules(), $this->messages(), $this->attributes());
        $validator->after(function ($v) use ($d, $relasi, $foto) {
            foreach ($relasi['errors'] as $kolom => $pesan) {
                $v->errors()->add($kolom, $pesan);
            }
            foreach ($foto['errors'] as $pesan) {
                $v->errors()->add('foto', $pesan);
            }
            if (is_numeric($d['kapasitas_min'] ?? null) && is_numeric($d['kapasitas_max'] ?? null)
                && (int) $d['kapasitas_min'] > (int) $d['kapasitas_max']) {
                $v->errors()->add('kapasitas_min', 'Kapasitas minimal tidak boleh lebih besar dari kapasitas maksimal.');
            }
        });
        $data = $validator->validate();

        $gedung = $this->cariGedung($d);

        return DB::transaction(function () use ($gedung, $data, $relasi, $foto, $verifikasiDefault) {
            $aksi = $gedung->exists ? 'diperbarui' : 'dibuat';

            $gedung->fill([
                'kategori_id' => $relasi['kategori_id'],
                'kecamatan_id' => $relasi['kecamatan_id'],
                'nama' => $data['nama'],
                'alamat' => $data['alamat'],
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'kapasitas_min' => $data['kapasitas_min'] ?? null,
                'kapasitas_max' => $data['kapasitas_max'],
                'harga_mulai' => $data['harga_mulai'] ?? null,
                'satuan_harga' => $data['satuan_harga'] ?? null,
                'durasi_sesi_jam' => $data['durasi_sesi_jam'] ?? null,
                'durasi_minimal' => $data['durasi_minimal'] ?? 1,
                'deskripsi' => $data['deskripsi'] ?? null,
                'kontak_nama' => $data['kontak_nama'] ?? null,
                'kontak_wa' => $data['kontak_wa'] ?? null,
                'kontak_telepon' => $data['kontak_telepon'] ?? null,
                'url_booking' => $data['url_booking'] ?? null,
                'url_website' => $data['url_website'] ?? null,
                'instagram' => $data['instagram'] ?? null,
                'sumber_data' => $data['sumber_data'] ?? null,
                'sumber_id' => $data['sumber_id'] ?? $gedung->sumber_id,
                // Tanggal dari CSV menang. Tanpa kolom tanggal, tanggal lama dipertahankan supaya
                // menjalankan ulang seeder tidak "memverifikasi ulang" gedung secara diam-diam.
                'terakhir_diverifikasi' => $data['terakhir_diverifikasi']
                    ?? $gedung->terakhir_diverifikasi
                    ?? $verifikasiDefault,
            ]);
            $gedung->save();

            $gedung->jenisAcara()->sync($relasi['jenis_acara']);
            $gedung->fasilitas()->sync($relasi['fasilitas']);

            // Foto hanya ditambahkan kalau gedung belum punya foto (import ulang tidak menggandakan).
            if ($foto['file'] && $gedung->gambar()->doesntExist()) {
                $this->simpanFoto($gedung, $foto['file'], $data['sumber_foto'] ?? null);
            }

            $alasan = $this->alasanBelumPublish($gedung);
            $gedung->status = $alasan === null ? 'publish' : 'draft';
            $gedung->save();

            return [$aksi, $gedung, $alasan];
        });
    }

    // ---------------------------------------------------------------- Langkah

    private function normalisasi(array $mentah): array
    {
        $d = [];
        foreach ($mentah as $k => $v) {
            $v = is_string($v) ? trim($v) : $v;
            $d[strtolower(trim((string) $k))] = ($v === '' ? null : $v);
        }

        // Angka: "Rp 15.000.000" -> 15000000. Teks lain dibiarkan supaya gagal validasi.
        foreach (['harga_mulai', 'kapasitas_min', 'kapasitas_max', 'durasi_sesi_jam', 'durasi_minimal'] as $k) {
            if (isset($d[$k]) && preg_match('/^(rp\.?)?[\s\d.,]+$/i', $d[$k]) && ! preg_match('/,\d{1,2}$/', $d[$k])) {
                $d[$k] = preg_replace('/\D/', '', $d[$k]);
            }
        }

        // Nomor: 0812-3456 / +62 812 3456 / 812... -> 62812... (BR-04)
        foreach (['kontak_wa', 'kontak_telepon'] as $k) {
            if (isset($d[$k])) {
                $angka = preg_replace('/\D/', '', $d[$k]);
                $d[$k] = match (true) {
                    str_starts_with($angka, '0') => '62' . substr($angka, 1),
                    str_starts_with($angka, '8') => '62' . $angka,
                    default => $angka,
                };
            }
        }

        if (isset($d['instagram'])) {
            $d['instagram'] = trim(preg_replace('#^(https?://)?(www\.)?instagram\.com/#i', '', $d['instagram']), "@/ \t");
        }

        if (isset($d['satuan_harga'])) {
            $d['satuan_harga'] = strtolower($d['satuan_harga']);
        }

        // Tanpa harga: satuan, durasi sesi, dan durasi minimal tidak relevan.
        if (! isset($d['harga_mulai'])) {
            $d['satuan_harga'] = null;
            $d['durasi_sesi_jam'] = null;
            $d['durasi_minimal'] = null;
        }

        // BR-01: satuan paket selalu berdurasi 1.
        if (($d['satuan_harga'] ?? null) === 'paket') {
            $d['durasi_minimal'] = '1';
        }

        return $d;
    }

    /** @return array{kategori_id:?int, kecamatan_id:?int, jenis_acara:array<int>, fasilitas:array<int>, errors:array<string,string>} */
    private function cocokkanMaster(array $d): array
    {
        $hasil = ['kategori_id' => null, 'kecamatan_id' => null, 'jenis_acara' => [], 'fasilitas' => [], 'errors' => []];

        foreach (['kategori' => Kategori::class, 'kecamatan' => Kecamatan::class] as $kolom => $model) {
            if (blank($d[$kolom] ?? null)) {
                continue; // ditangani rule "required"
            }
            $id = $this->idMaster($model, $d[$kolom]);
            if ($id === null) {
                $hasil['errors'][$kolom] = ucfirst($kolom) . " \"{$d[$kolom]}\" tidak ditemukan.";
            }
            $hasil["{$kolom}_id"] = $id;
        }

        foreach (['jenis_acara' => JenisAcara::class, 'fasilitas' => Fasilitas::class] as $kolom => $model) {
            $tidakAda = [];
            foreach ($this->pecah($d[$kolom] ?? null) as $nama) {
                $id = $this->idMaster($model, $nama);
                if ($id === null) {
                    $tidakAda[] = $nama;
                } else {
                    $hasil[$kolom][] = $id;
                }
            }
            $hasil[$kolom] = array_values(array_unique($hasil[$kolom]));
            if ($tidakAda) {
                $label = $kolom === 'jenis_acara' ? 'Jenis acara' : 'Fasilitas';
                $hasil['errors'][$kolom] = "{$label} tidak ditemukan: " . implode(', ', $tidakAda) . '.';
            }
        }

        return $hasil;
    }

    /** @return array{file:array<int,string>, errors:array<int,string>} path absolut foto yang valid */
    private function daftarFoto(?string $kolom, ?string $folder): array
    {
        $hasil = ['file' => [], 'errors' => []];
        $namaFile = $this->pecah($kolom);
        if (! $namaFile) {
            return $hasil;
        }

        $folderAsli = $folder ? realpath($folder) : false;
        if ($folderAsli === false) {
            $hasil['errors'][] = 'Folder foto tidak ditemukan' . ($folder ? ": {$folder}" : '') . '.';

            return $hasil;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        foreach ($namaFile as $nama) {
            $path = realpath($folderAsli . DIRECTORY_SEPARATOR . $nama);
            $ext = strtolower(pathinfo($nama, PATHINFO_EXTENSION));

            if ($path === false || ! str_starts_with($path, $folderAsli . DIRECTORY_SEPARATOR) || ! is_file($path)) {
                $hasil['errors'][] = "Foto \"{$nama}\" tidak ditemukan.";
            } elseif (! in_array($ext, self::EKSTENSI_FOTO, true) || ! str_starts_with((string) $finfo->file($path), 'image/')) {
                $hasil['errors'][] = "Foto \"{$nama}\" harus berupa gambar JPG, PNG, atau WEBP.";
            } elseif (filesize($path) > 5 * 1024 * 1024) {
                $hasil['errors'][] = "Foto \"{$nama}\" lebih dari 5 MB.";
            } else {
                $hasil['file'][] = $path;
            }
        }

        return $hasil;
    }

    private function cariGedung(array $d): Gedung
    {
        $query = Gedung::withTrashed();
        $gedung = filled($d['sumber_id'] ?? null)
            ? $query->where('sumber_id', $d['sumber_id'])->first()
            : $query->whereNull('sumber_id')->where('nama', $d['nama'])->first();

        if ($gedung?->trashed()) {
            throw ValidationException::withMessages([
                'sumber_id' => 'Gedung ini sudah dihapus admin. Pulihkan dulu atau kosongkan sumber_id.',
            ]);
        }

        return $gedung ?? new Gedung();
    }

    /** @param  array<int, string>  $file */
    private function simpanFoto(Gedung $gedung, array $file, ?string $sumber): void
    {
        foreach (array_values($file) as $i => $path) {
            // Nama acak (NFR-06)
            $tujuan = 'gedung/' . Str::random(40) . '.' . strtolower(pathinfo($path, PATHINFO_EXTENSION));
            Storage::disk('public')->put($tujuan, file_get_contents($path));

            GambarGedung::create([
                'gedung_id' => $gedung->id,
                'path' => $tujuan,
                'caption' => $sumber ? "Sumber foto: {$sumber}" : null,
                'urutan' => $i,
                'is_cover' => $i === 0,
            ]);
        }
    }

    /** BR-04: null kalau boleh publish, selain itu alasannya. */
    private function alasanBelumPublish(Gedung $gedung): ?string
    {
        $kurang = [];
        if ($gedung->gambar()->doesntExist()) {
            $kurang[] = 'foto';
        }
        if ($gedung->jenisAcara()->doesntExist()) {
            $kurang[] = 'jenis acara';
        }
        if (blank($gedung->url_booking) && blank($gedung->url_website) && blank($gedung->kontak_wa) && blank($gedung->kontak_telepon)) {
            $kurang[] = 'kanal kontak';
        }

        return $kurang ? 'Belum ada ' . implode(', ', $kurang) : null;
    }

    // ---------------------------------------------------------------- Helper

    /** @return array<int, string> */
    private function pecah(?string $nilai): array
    {
        if (blank($nilai)) {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(';', $nilai)), 'strlen'));
    }

    /** @param  class-string<\Illuminate\Database\Eloquent\Model>  $model */
    private function idMaster(string $model, string $nama): ?int
    {
        if (! isset($this->master[$model])) {
            $this->master[$model] = [];
            foreach ($model::query()->get() as $baris) {
                $this->master[$model][mb_strtolower($baris->nama)] = $baris->id;
                if (isset($baris->slug)) {
                    $this->master[$model][mb_strtolower($baris->slug)] = $baris->id;
                }
            }
        }

        return $this->master[$model][mb_strtolower(trim($nama))] ?? null;
    }

    private function rules(): array
    {
        $url = ['nullable', 'string', 'max:255', 'url', 'starts_with:http://,https://'];

        return [
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string'],
            'kecamatan' => ['required', 'string'],
            'alamat' => ['required', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'kapasitas_min' => ['nullable', 'integer', 'min:1'],
            'kapasitas_max' => ['required', 'integer', 'min:1'],
            'harga_mulai' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'satuan_harga' => ['nullable', 'required_with:harga_mulai', Rule::in(Gedung::SATUAN_HARGA)],
            'durasi_sesi_jam' => ['nullable', 'required_if:satuan_harga,sesi', 'integer', 'between:1,24'],
            // Batas atas mengikuti batas durasi estimasi BR-01 (maks 30).
            'durasi_minimal' => ['nullable', 'integer', 'between:1,30'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'kontak_nama' => ['nullable', 'string', 'max:100'],
            'kontak_wa' => ['nullable', 'regex:/^62\d{8,13}$/'],
            'kontak_telepon' => ['nullable', 'regex:/^62\d{6,13}$/'],
            'url_booking' => $url,
            'url_website' => $url,
            'sumber_data' => $url,
            'instagram' => ['nullable', 'regex:/^[A-Za-z0-9._]{1,30}$/'],
            'sumber_id' => ['nullable', 'string', 'max:50'],
            'sumber_foto' => ['nullable', 'string', 'max:200'],
            'terakhir_diverifikasi' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    private function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'required_with' => ':Attribute wajib diisi jika harga diisi.',
            'required_if' => ':Attribute wajib diisi untuk satuan sesi.',
            'string' => ':Attribute harus berupa teks.',
            'integer' => ':Attribute harus berupa angka bulat.',
            'numeric' => ':Attribute harus berupa angka.',
            'between' => ':Attribute harus antara :min dan :max.',
            'min' => ':Attribute minimal :min.',
            'max' => [
                'numeric' => ':Attribute maksimal :max.',
                'string' => ':Attribute maksimal :max karakter.',
            ],
            'in' => ':Attribute harus salah satu dari: jam, sesi, hari, paket.',
            'url' => ':Attribute bukan URL yang valid.',
            'starts_with' => ':Attribute harus diawali http:// atau https://.',
            'kontak_wa.regex' => 'Nomor WhatsApp tidak valid (format 62xxx).',
            'kontak_telepon.regex' => 'Nomor telepon tidak valid (format 62xxx).',
            'instagram.regex' => 'Username Instagram tidak valid.',
            'date_format' => ':Attribute harus berformat YYYY-MM-DD.',
            'before_or_equal' => ':Attribute tidak boleh tanggal di masa depan.',
        ];
    }

    private function attributes(): array
    {
        return [
            'nama' => 'nama gedung',
            'alamat' => 'alamat',
            'kapasitas_min' => 'kapasitas minimal',
            'kapasitas_max' => 'kapasitas maksimal',
            'harga_mulai' => 'harga mulai',
            'satuan_harga' => 'satuan harga',
            'durasi_sesi_jam' => 'durasi sesi (jam)',
            'durasi_minimal' => 'durasi minimal',
            'url_booking' => 'URL booking',
            'url_website' => 'URL website',
            'sumber_data' => 'sumber data',
            'sumber_foto' => 'sumber foto',
            'terakhir_diverifikasi' => 'tanggal verifikasi',
        ];
    }
}
