<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gedung;
use Illuminate\View\View;

/** Kerangka halaman kelola gedung. Data dimuat lewat /api/v1/admin/* (AJAX). */
class GedungPageController extends Controller
{
    public function index(): View
    {
        return view('admin.gedung.index');
    }

    public function create(): View
    {
        return view('admin.gedung.form', ['gedung' => null]);
    }

    public function edit(Gedung $gedung): View
    {
        return view('admin.gedung.form', ['gedung' => $gedung]);
    }
}
