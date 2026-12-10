<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Requests\Admin\GedungAdminIndexRequest;
use App\Http\Requests\Admin\StoreGedungRequest;
use App\Http\Requests\Admin\UpdateGedungRequest;
use App\Http\Resources\Admin\GedungAdminResource;
use App\Models\Gedung;
use App\Services\GedungAdminService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

/** CRUD gedung untuk admin (UC-08, FR-22 s.d. FR-26). */
class GedungController extends ApiController
{
    public function __construct(private readonly GedungAdminService $service)
    {
    }

    /** GET /api/v1/admin/gedung: termasuk draft, terbaru diubah paling atas. */
    public function index(GedungAdminIndexRequest $request): JsonResponse
    {
        $f = $request->validated();

        $gedung = Gedung::query()
            ->when(filled($f['q'] ?? null), function (Builder $q) use ($f) {
                $kata = '%' . addcslashes(trim($f['q']), '\\%_') . '%';
                $q->where(fn (Builder $w) => $w->where('nama', 'like', $kata)->orWhere('alamat', 'like', $kata));
            })
            ->when(filled($f['status'] ?? null), fn (Builder $q) => $q->where('status', $f['status']))
            ->when(filled($f['kategori_id'] ?? null), fn (Builder $q) => $q->where('kategori_id', $f['kategori_id']))
            ->with(['kategori:id,nama', 'kecamatan:id,nama', 'cover:id,gedung_id,path'])
            ->withCount(['gambar', 'jenisAcara'])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(GedungAdminIndexRequest::PER_PAGE)
            ->withQueryString();

        return $this->sukses(
            GedungAdminResource::collection($gedung->items())->resolve($request),
            $gedung->total() > 0 ? 'Data gedung berhasil dimuat' : 'Gedung tidak ditemukan',
            $this->metaPaginasi($gedung) + [
                'jumlah_publish' => Gedung::publish()->count(),
                'jumlah_draft' => Gedung::where('status', 'draft')->count(),
            ],
        );
    }

    /** POST /api/v1/admin/gedung */
    public function store(StoreGedungRequest $request): JsonResponse
    {
        $gedung = $this->service->simpan(new Gedung(), $request->validated());

        return $this->sukses($this->detail($gedung), 'Gedung berhasil ditambahkan', status: 201);
    }

    /** GET /api/v1/admin/gedung/{gedung}: isi form edit. */
    public function show(Gedung $gedung): JsonResponse
    {
        return $this->sukses($this->detail($gedung), 'Data gedung berhasil dimuat');
    }

    /** PUT /api/v1/admin/gedung/{gedung} */
    public function update(UpdateGedungRequest $request, Gedung $gedung): JsonResponse
    {
        $gedung = $this->service->simpan($gedung, $request->validated());

        return $this->sukses($this->detail($gedung), 'Perubahan gedung berhasil disimpan');
    }

    /** DELETE /api/v1/admin/gedung/{gedung}: soft delete (FR-22). */
    public function destroy(Gedung $gedung): JsonResponse
    {
        $gedung->delete();

        return $this->sukses(null, "Gedung \"{$gedung->nama}\" berhasil dihapus");
    }

    /** PATCH /api/v1/admin/gedung/{gedung}/verifikasi (FR-26). */
    public function verifikasi(Gedung $gedung): JsonResponse
    {
        $gedung = $this->service->verifikasi($gedung);

        return $this->sukses(
            ['terakhir_diverifikasi' => $gedung->terakhir_diverifikasi->format('Y-m-d')],
            'Gedung ditandai sudah diverifikasi hari ini'
        );
    }

    private function detail(Gedung $gedung): array
    {
        $gedung->load([
            'kategori:id,nama',
            'kecamatan:id,nama',
            'gambar:id,gedung_id,path,urutan,is_cover',
            'jenisAcara:id',
            'fasilitas:id',
            'layananTambahan:id,gedung_id,nama,harga,satuan',
        ])->loadCount(['gambar', 'jenisAcara']);

        return (new GedungAdminResource($gedung))->resolve(request());
    }
}
