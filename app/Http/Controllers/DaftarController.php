<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Pendaftaran mandiri selalu berperan User; PIC dan Admin dibuat oleh admin. */
class DaftarController extends Controller
{
    public function tampil(): View
    {
        return view('masuk.daftar');
    }

    public function simpan(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:60'],
            'email' => ['required', 'string', 'email', 'max:100', Rule::unique('user', 'email')],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], ['email.unique' => 'Email ini sudah terdaftar. Silakan masuk.']);

        Auth::login(User::create($data));
        $request->session()->regenerate();

        return redirect()->route('daftar.berhasil');
    }

    public function berhasil(): View
    {
        return view('masuk.berhasil');
    }
}
