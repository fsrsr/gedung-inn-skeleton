<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Login admin (FR-20, NFR-07). Gagal 5x dalam 1 menit untuk email + IP yang sama
 * membuat percobaan berikutnya diblokir sementara (TC-52).
 */
class LoginRequest extends FormRequest
{
    public const MAKS_PERCOBAAN = 5;
    public const DETIK_BLOKIR = 60;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ];
    }

    /** Kunci rate limit: email (huruf kecil) + IP. IP hanya dipakai di cache, tidak disimpan. */
    public function kunciThrottle(): string
    {
        return 'login:' . Str::transliterate(Str::lower((string) $this->input('email'))) . '|' . $this->ip();
    }

    public function terblokir(): bool
    {
        if (! RateLimiter::tooManyAttempts($this->kunciThrottle(), self::MAKS_PERCOBAAN)) {
            return false;
        }

        event(new Lockout($this));

        return true;
    }

    public function sisaDetikBlokir(): int
    {
        return RateLimiter::availableIn($this->kunciThrottle());
    }

    /** @throws ValidationException kalau email/kata sandi salah */
    public function autentikasi(): void
    {
        if (! Auth::attempt($this->only('email', 'password'))) {
            RateLimiter::hit($this->kunciThrottle(), self::DETIK_BLOKIR);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($this->kunciThrottle());
    }
}
