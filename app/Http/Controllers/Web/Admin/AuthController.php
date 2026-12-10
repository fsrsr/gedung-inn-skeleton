<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Providers\RouteServiceProvider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Login dan logout admin lewat form Blade (UC-07, FR-20). Session dipakai juga oleh /api/v1/admin (Sanctum stateful). */
class AuthController extends Controller
{
    public function form(): View
    {
        return view('admin.auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse|Response
    {
        // TC-52: setelah 5 kali gagal dalam 1 menit, percobaan berikutnya ditolak 429.
        if ($request->terblokir()) {
            return response()->view('admin.auth.login', [
                'pesanBlokir' => __('auth.throttle', ['seconds' => $request->sisaDetikBlokir()]),
            ], 429);
        }

        $request->autentikasi();

        // Buang hash password milik user sebelumnya di session yang sama (mis. akun lama dihapus atau
        // password diganti lewat seeder tanpa logout). Tanpa ini, middleware AuthenticateSession
        // Sanctum menganggap sesi tidak sah dan request API pertama langsung 401.
        foreach (array_keys($request->session()->all()) as $kunci) {
            if (str_starts_with($kunci, 'password_hash_')) {
                $request->session()->forget($kunci);
            }
        }
        $request->session()->regenerate();

        return redirect()->intended(RouteServiceProvider::HOME)
            ->with('sukses', 'Selamat datang, ' . $request->user()->name . '.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('sukses', 'Anda sudah keluar.');
    }
}
