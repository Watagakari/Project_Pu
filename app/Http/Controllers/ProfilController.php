<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfilController extends Controller
{
    public function tampil(): View
    {
        return view('profil');
    }

    public function simpanDiri(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:60'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], ['foto.max' => 'Ukuran foto lebih dari 2 MB.', 'foto.mimes' => 'Foto harus JPG atau PNG.']);

        $user = $request->user();
        $lama = $user->foto;
        $user->nama = $request->input('nama');
        if ($request->hasFile('foto')) {
            $user->foto = $request->file('foto')->store('foto', 'local');
        } elseif ($request->boolean('hapus_foto')) {
            $user->foto = null;
        }
        $user->save();
        if ($lama && $lama !== $user->foto) {
            Storage::disk('local')->delete($lama);
        }

        return $this->selesai($request, 'Data diri disimpan.', url()->previous());
    }

    public function gantiSandi(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'sandi_sekarang' => ['required', 'current_password'],
            'sandi_baru' => ['required', 'confirmed', 'different:sandi_sekarang', Password::defaults()],
        ]);

        // Sesi di perangkat lain berakhir karena hash sandinya berubah (authenticateSessions).
        $user = $request->user();
        $user->forceFill(['password' => $data['sandi_baru'], 'remember_token' => Str::random(60)])->save();
        Auth::login($user);
        $request->session()->regenerate();

        return $this->selesai($request, 'Sandi berhasil diganti.', url()->previous());
    }
}
