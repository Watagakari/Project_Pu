<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MasukController extends Controller
{
    private const BATAS_SALAH = 5;

    private const KUNCI_DETIK = 900;

    public function tampil(): View
    {
        return view('masuk.masuk');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'peran' => ['required', Rule::in(array_keys(User::PERAN))],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);
        $email = Str::lower($data['email']);
        $kunci = "masuk:{$email}|{$request->ip()}";

        if (RateLimiter::tooManyAttempts($kunci, self::BATAS_SALAH)) {
            $menit = (int) ceil(RateLimiter::availableIn($kunci) / 60);
            throw ValidationException::withMessages(['password' => "Terlalu banyak percobaan. Coba lagi dalam {$menit} menit."]);
        }

        if (! Auth::validate(['email' => $email, 'password' => $data['password']])) {
            RateLimiter::hit($kunci, self::KUNCI_DETIK);
            throw ValidationException::withMessages(['password' => 'Email atau kata sandi salah.']);
        }

        // Pesan rinci hanya tampil setelah sandinya benar.
        /** @var User $user */
        $user = Auth::getLastAttempted();
        if (! $user->aktif) {
            throw ValidationException::withMessages(['email' => 'Akun ini dinonaktifkan. Hubungi admin Helpdesk.']);
        }
        if ($user->peran() !== $data['peran']) {
            $nama = ['user' => 'User', 'pic' => 'PIC', 'admin' => 'Admin'][$user->peran()];
            throw ValidationException::withMessages(['email' => "Akun ini terdaftar sebagai {$nama}. Pilih {$nama} di atas."]);
        }

        RateLimiter::clear($kunci);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended($user->rutePertama());
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('masuk');
    }
}
