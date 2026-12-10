<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Gedung;
use Illuminate\View\View;

/** Halaman publik gedung. Isi detail dimuat lewat GET /api/v1/gedung/{slug}. */
class GedungPageController extends Controller
{
    /** TC-11: slug tidak ada atau gedung belum publish -> halaman 404. */
    public function show(string $slug): View
    {
        $gedung = Gedung::publish()
            ->where('slug', $slug)
            ->firstOrFail(['id', 'nama', 'slug', 'deskripsi']);

        return view('publik.detail', ['gedung' => $gedung]);
    }
}
