<?php

namespace App\Http\Requests;

use App\Models\Gedung;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Parameter query GET /api/v1/gedung (docs/04-API-SPEC.md). */
class GedungIndexRequest extends FormRequest
{
    public const PER_PAGE_DEFAULT = 12;
    public const PER_PAGE_MAKS = 24;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', Rule::exists('kategori', 'slug')],
            'kecamatan' => ['nullable', 'integer', Rule::exists('kecamatan', 'id')],
            'jenis_acara' => ['nullable', 'string', Rule::exists('jenis_acara', 'slug')],
            'harga_min' => ['nullable', 'integer', 'min:0'],
            'harga_max' => ['nullable', 'integer', 'min:0'],
            'kapasitas' => ['nullable', 'integer', 'min:1'],
            'fasilitas' => ['nullable', 'array', 'max:20'],
            'fasilitas.*' => ['integer', 'distinct', Rule::exists('fasilitas', 'id')],
            'sort' => ['nullable', Rule::in(Gedung::SORT)],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:' . self::PER_PAGE_MAKS],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $min = $this->input('harga_min');
            $max = $this->input('harga_max');

            if (is_numeric($min) && is_numeric($max) && (int) $min > (int) $max && ! $v->errors()->has('harga_max')) {
                $v->errors()->add('harga_max', 'Harga maksimal tidak boleh lebih kecil dari harga minimal.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'string' => ':Attribute harus berupa teks.',
            'integer' => ':Attribute harus berupa angka bulat.',
            'fasilitas.*.integer' => 'Fasilitas tidak valid.',
            'fasilitas.*.distinct' => 'Fasilitas tidak boleh dipilih dua kali.',
            'fasilitas.*.exists' => 'Fasilitas tidak ditemukan.',
            'array' => ':Attribute tidak valid.',
            'exists' => ':Attribute tidak ditemukan.',
            'in' => ':Attribute tidak valid.',
            'min' => ':Attribute minimal :min.',
            'max' => [
                'numeric' => ':Attribute maksimal :max.',
                'string' => ':Attribute maksimal :max karakter.',
                'array' => ':Attribute maksimal :max pilihan.',
            ],
            'per_page.max' => 'Jumlah per halaman maksimal :max.',
        ];
    }

    public function attributes(): array
    {
        return [
            'q' => 'kata kunci',
            'kategori' => 'kategori',
            'kecamatan' => 'kecamatan',
            'jenis_acara' => 'jenis acara',
            'harga_min' => 'harga minimal',
            'harga_max' => 'harga maksimal',
            'kapasitas' => 'kapasitas',
            'fasilitas' => 'fasilitas',
            'sort' => 'urutan',
            'page' => 'halaman',
            'per_page' => 'jumlah per halaman',
        ];
    }

    /** Filter yang sudah lolos validasi, siap untuk Gedung::filter(). */
    public function filter(): array
    {
        return $this->safe()->only([
            'q', 'kategori', 'kecamatan', 'jenis_acara', 'harga_min', 'harga_max', 'kapasitas', 'fasilitas',
        ]);
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? self::PER_PAGE_DEFAULT);
    }
}
