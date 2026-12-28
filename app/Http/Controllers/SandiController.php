<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password as Broker;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Throwable;

class SandiController extends Controller
{
    public function lupa(): View
    {
        return view('masuk.lupa-sandi');
    }

    public function kirim(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'string', 'email']]);

        try {
            Broker::sendResetLink(['email' => Str::lower($request->input('email')), 'aktif' => true]);
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors(['email' => 'Email gagal dikirim. Coba lagi beberapa saat.']);
        }

        // Jawabannya selalu sama supaya tidak membocorkan email mana yang terdaftar.
        return back()->with('terkirim', $request->input('email'));
    }

    public function atur(Request $request, string $token): View
    {
        return view('masuk.atur-sandi', ['token' => $token, 'email' => $this->teks($request, 'email')]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $data['email'] = Str::lower($data['email']);

        $peran = 'user';
        $hasil = Broker::reset($data, function (User $user, string $sandi) use (&$peran) {
            $user->forceFill(['password' => $sandi, 'remember_token' => Str::random(60)])->save();
            $peran = $user->peran();
        });

        return $hasil === Broker::PASSWORD_RESET
            ? redirect()->route('masuk', ['peran' => $peran])->with('kabar', __($hasil))
            : back()->withErrors(['password' => __($hasil)]);
    }
}
