<?php

namespace App\Http\Requests\Admin;

use App\Models\Gedung;
use App\Models\LayananTambahan;
use App\Support\Normalisasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * POST /api/v1/admin/gedung/{gedung}/layanan dan PUT /api/v1/admin/layanan/{layanan} (FR-25).
 * BR-01: layanan per_jam hanya untuk gedung bersatuan jam atau sesi (TC-60).
 */
class LayananRequest extends FormRequest
{
    public const MAKS_PER_GEDUNG = 30;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function gedung(): Gedung
    {
        $layanan = $this->route('layanan');

        return $layanan instanceof LayananTambahan ? $layanan->gedung : $this->route('gedung');
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('harga')) {
            $this->merge(['harga' => Normalisasi::angka($this->input('harga'))]);
        }
        if (is_string($this->input('nama'))) {
            $this->merge(['nama' => trim($this->input('nama'))]);
        }
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'satuan' => ['required', Rule::in(LayananTambahan::SATUAN)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $gedung = $this->gedung();
            $layanan = $this->route('layanan');

            if ($this->input('satuan') === 'per_jam' && ! in_array($gedung->satuan_harga, ['jam', 'sesi'], true)) {
                $v->errors()->add('satuan', $gedung->satuan_harga
                    ? "Layanan per jam tidak bisa dipakai gedung dengan harga per {$gedung->satuan_harga}. Pilih per acara, per orang, atau per unit."
                    : 'Layanan per jam hanya untuk gedung dengan harga per jam atau per sesi.');
            }

            $namaSama = $gedung->layananTambahan()
                ->whereRaw('LOWER(nama) = ?', [mb_strtolower((string) $this->input('nama'))])
                ->when($layanan instanceof LayananTambahan, fn ($q) => $q->whereKeyNot($layanan->id))
                ->exists();
            if ($namaSama) {
                $v->errors()->add('nama', 'Layanan dengan nama ini sudah ada di gedung ini.');
            }

            if (! $layanan && $gedung->layananTambahan()->count() >= self::MAKS_PER_GEDUNG) {
                $v->errors()->add('nama', 'Satu gedung maksimal ' . self::MAKS_PER_GEDUNG . ' layanan tambahan.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'satuan.in' => 'Satuan harus per acara, per jam, per orang, atau per unit.',
        ];
    }

    public function attributes(): array
    {
        return ['nama' => 'nama layanan', 'harga' => 'harga layanan', 'satuan' => 'satuan layanan'];
    }
}
