<?php

namespace App\Http\Requests\Admin;

use App\Models\Gedung;
use App\Support\Normalisasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * POST /api/v1/admin/gedung (FR-22 s.d. FR-24, BR-04).
 * UpdateGedungRequest memakai aturan yang sama dengan gedung yang sedang diedit.
 */
class StoreGedungRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** Gedung yang diedit (null saat tambah). */
    protected function gedung(): ?Gedung
    {
        $gedung = $this->route('gedung');

        return $gedung instanceof Gedung ? $gedung : null;
    }

    protected function prepareForValidation(): void
    {
        $d = [];
        foreach (['harga_mulai', 'kapasitas_min', 'kapasitas_max', 'durasi_sesi_jam', 'durasi_minimal'] as $k) {
            if ($this->has($k)) {
                $d[$k] = Normalisasi::angka($this->input($k));
            }
        }
        foreach (['kontak_wa', 'kontak_telepon'] as $k) {
            if ($this->has($k)) {
                $d[$k] = Normalisasi::nomor(is_string($this->input($k)) ? $this->input($k) : null);
            }
        }
        if ($this->has('instagram')) {
            $d['instagram'] = Normalisasi::instagram(is_string($this->input('instagram')) ? $this->input('instagram') : null);
        }
        if (is_string($this->input('satuan_harga'))) {
            $d['satuan_harga'] = strtolower(trim($this->input('satuan_harga'))) ?: null;
        }

        $harga = array_key_exists('harga_mulai', $d) ? $d['harga_mulai'] : $this->input('harga_mulai');

        // Tanpa harga (by request): satuan dan durasi tidak relevan.
        if ($harga === null || $harga === '') {
            $d['satuan_harga'] = null;
            $d['durasi_sesi_jam'] = null;
            $d['durasi_minimal'] = 1;
        }

        $satuan = $d['satuan_harga'] ?? $this->input('satuan_harga');

        // BR-01: satuan paket selalu berdurasi 1; durasi sesi hanya untuk satuan sesi.
        if ($satuan === 'paket') {
            $d['durasi_minimal'] = 1;
        }
        if ($satuan !== 'sesi') {
            $d['durasi_sesi_jam'] = null;
        }
        if (($d['durasi_minimal'] ?? $this->input('durasi_minimal')) === null) {
            $d['durasi_minimal'] = 1;
        }

        // Checkbox kosong tidak terkirim: anggap tidak ada pilihan.
        foreach (['jenis_acara', 'fasilitas'] as $k) {
            if (! $this->has($k)) {
                $d[$k] = [];
            }
        }

        $this->merge($d);
    }

    public function rules(): array
    {
        $url = ['nullable', 'string', 'max:255', 'url', 'starts_with:http://,https://'];

        return [
            'nama' => ['required', 'string', 'max:150'],
            'kategori_id' => ['required', 'integer', Rule::exists('kategori', 'id')],
            'kecamatan_id' => ['required', 'integer', Rule::exists('kecamatan', 'id')],
            'alamat' => ['required', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],

            'kapasitas_min' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'kapasitas_max' => ['required', 'integer', 'min:1', 'max:100000'],

            'harga_mulai' => ['nullable', 'integer', 'min:0', 'max:999999999999'],
            'satuan_harga' => ['nullable', 'required_with:harga_mulai', Rule::in(Gedung::SATUAN_HARGA)],
            'durasi_sesi_jam' => ['nullable', 'required_if:satuan_harga,sesi', 'integer', 'between:1,24'],
            'durasi_minimal' => ['required', 'integer', 'between:1,30'],

            'deskripsi' => ['nullable', 'string', 'max:5000'],

            'kontak_nama' => ['nullable', 'string', 'max:100'],
            'kontak_wa' => ['nullable', 'string', 'regex:/^62\d{8,13}$/'],
            'kontak_telepon' => ['nullable', 'string', 'regex:/^62\d{6,13}$/'],
            'url_booking' => $url,
            'url_website' => $url,
            'instagram' => ['nullable', 'string', 'regex:/^[A-Za-z0-9._]{1,30}$/'],

            'sumber_data' => $url,
            'sumber_id' => ['nullable', 'string', 'max:50', Rule::unique('gedung', 'sumber_id')->ignore($this->gedung()?->id)],
            'terakhir_diverifikasi' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],

            'status' => ['required', Rule::in(Gedung::STATUS)],

            'jenis_acara' => ['array', 'max:20'],
            'jenis_acara.*' => ['integer', 'distinct', Rule::exists('jenis_acara', 'id')],
            'fasilitas' => ['array', 'max:50'],
            'fasilitas.*' => ['integer', 'distinct', Rule::exists('fasilitas', 'id')],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $min = $this->input('kapasitas_min');
            $max = $this->input('kapasitas_max');
            if (is_numeric($min) && is_numeric($max) && (int) $min > (int) $max && ! $v->errors()->has('kapasitas_min')) {
                $v->errors()->add('kapasitas_min', 'Kapasitas minimal tidak boleh lebih besar dari kapasitas maksimal.');
            }

            $this->cekLayananPerJam($v);

            if ($this->input('status') === 'publish') {
                $this->cekBolehPublish($v);
            }
        });
    }

    /** BR-01: layanan per_jam hanya boleh untuk gedung bersatuan jam atau sesi. */
    private function cekLayananPerJam(Validator $v): void
    {
        $gedung = $this->gedung();
        $satuan = $this->input('satuan_harga');

        if ($gedung && ! in_array($satuan, ['jam', 'sesi'], true)
            && $gedung->layananTambahan()->where('satuan', 'per_jam')->exists()) {
            $v->errors()->add(
                'satuan_harga',
                'Gedung ini punya layanan tambahan per jam. Ubah atau hapus layanan itu dulu sebelum memakai satuan ini.'
            );
        }
    }

    /** BR-04: publish wajib punya minimal 1 foto, 1 jenis acara, dan 1 kanal kontak. */
    private function cekBolehPublish(Validator $v): void
    {
        $kurang = [];

        $gedung = $this->gedung();
        if (! $gedung || $gedung->gambar()->doesntExist()) {
            $kurang[] = 'foto';
        }
        if (empty($this->input('jenis_acara'))) {
            $kurang[] = 'jenis acara';
        }
        if (blank($this->input('url_booking')) && blank($this->input('url_website'))
            && blank($this->input('kontak_wa')) && blank($this->input('kontak_telepon'))) {
            $kurang[] = 'kanal kontak (booking, website, WhatsApp, atau telepon)';
        }

        if ($kurang) {
            $saran = $gedung ? '' : ' Simpan sebagai draft, unggah foto, lalu ubah status ke publish.';
            $v->errors()->add('status', 'Gedung belum bisa dipublikasikan. Belum ada ' . implode(', ', $kurang) . '.' . $saran);
        }
    }

    public function messages(): array
    {
        return [
            'satuan_harga.required_with' => 'Satuan harga wajib dipilih jika harga diisi.',
            'satuan_harga.in' => 'Satuan harga harus salah satu dari: jam, sesi, hari, paket.',
            'durasi_sesi_jam.required_if' => 'Durasi satu sesi wajib diisi untuk satuan sesi.',
            'starts_with' => ':Attribute harus diawali http:// atau https://.',
            'kontak_wa.regex' => 'Nomor WhatsApp tidak valid. Contoh: 0812-3456-7890.',
            'kontak_telepon.regex' => 'Nomor telepon tidak valid. Contoh: 022-1234567.',
            'instagram.regex' => 'Username Instagram hanya boleh berisi huruf, angka, titik, dan garis bawah (maks 30).',
            'terakhir_diverifikasi.before_or_equal' => 'Tanggal verifikasi tidak boleh di masa depan.',
            'terakhir_diverifikasi.date_format' => 'Tanggal verifikasi tidak valid.',
            'latitude.required_with' => 'Latitude wajib diisi jika longitude diisi.',
            'longitude.required_with' => 'Longitude wajib diisi jika latitude diisi.',
            'status.in' => 'Status harus draft atau publish.',
            'jenis_acara.*.exists' => 'Jenis acara tidak ditemukan.',
            'jenis_acara.*.distinct' => 'Jenis acara tidak boleh dipilih dua kali.',
            'jenis_acara.*.integer' => 'Jenis acara tidak valid.',
            'fasilitas.*.exists' => 'Fasilitas tidak ditemukan.',
            'fasilitas.*.distinct' => 'Fasilitas tidak boleh dipilih dua kali.',
            'fasilitas.*.integer' => 'Fasilitas tidak valid.',
            'sumber_id.unique' => 'ID sumber sudah dipakai gedung lain.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama' => 'nama gedung',
            'kategori_id' => 'kategori',
            'kecamatan_id' => 'kecamatan',
            'alamat' => 'alamat',
            'kapasitas_min' => 'kapasitas minimal',
            'kapasitas_max' => 'kapasitas maksimal',
            'harga_mulai' => 'harga mulai',
            'satuan_harga' => 'satuan harga',
            'durasi_sesi_jam' => 'durasi satu sesi',
            'durasi_minimal' => 'durasi minimal sewa',
            'deskripsi' => 'deskripsi',
            'kontak_nama' => 'nama kontak',
            'kontak_wa' => 'nomor WhatsApp',
            'kontak_telepon' => 'nomor telepon',
            'url_booking' => 'URL booking',
            'url_website' => 'URL website',
            'instagram' => 'username Instagram',
            'sumber_data' => 'URL sumber data',
            'sumber_id' => 'ID sumber',
            'terakhir_diverifikasi' => 'tanggal verifikasi',
            'jenis_acara' => 'jenis acara',
            'fasilitas' => 'fasilitas',
        ];
    }
}
