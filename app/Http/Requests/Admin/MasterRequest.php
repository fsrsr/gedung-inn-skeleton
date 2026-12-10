<?php

namespace App\Http\Requests\Admin;

use App\Services\MasterAdminService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** POST/PUT /api/v1/admin/{kategori|jenis-acara|fasilitas}[/{id}] (FR-31). */
class MasterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nama'))) {
            // Rapikan spasi ganda supaya "Aula  Kampus" dan "Aula Kampus" dianggap sama.
            $this->merge(['nama' => preg_replace('/\s+/u', ' ', trim($this->input('nama')))]);
        }
    }

    public function rules(): array
    {
        $service = app(MasterAdminService::class);
        $jenis = $this->route('jenis');

        return [
            'nama' => [
                'required', 'string', 'min:2', 'max:100',
                Rule::unique($service->tabel($jenis), 'nama')->ignore($this->route('id')),
            ],
        ];
    }

    public function messages(): array
    {
        $label = app(MasterAdminService::class)->label($this->route('jenis'));

        return [
            'nama.required' => "Nama {$this->kecil($label)} wajib diisi.",
            'nama.min' => "Nama {$this->kecil($label)} minimal :min karakter.",
            'nama.max' => "Nama {$this->kecil($label)} maksimal :max karakter.",
            'nama.unique' => "{$label} dengan nama ini sudah ada.",
        ];
    }

    private function kecil(string $label): string
    {
        return mb_strtolower($label);
    }
}
