<?php

namespace App\Http\Requests\Admin;

use App\Models\Gedung;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** GET /api/v1/admin/gedung: cari + filter tabel admin. */
class GedungAdminIndexRequest extends FormRequest
{
    public const PER_PAGE = 15;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Gedung::STATUS)],
            'kategori_id' => ['nullable', 'integer', Rule::exists('kategori', 'id')],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return ['q' => 'kata kunci', 'status' => 'status', 'kategori_id' => 'kategori', 'page' => 'halaman'];
    }
}
