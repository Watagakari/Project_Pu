<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Keluhan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:60'],
            'email' => ['required', 'email', 'max:100', Rule::unique('user', 'email')],
            'password' => ['required', 'confirmed', 'string', 'min:8', 'max:72'],
        ]);

        $user = User::create([
            'nama' => trim($data['nama']),
            'email' => Str::lower($data['email']),
            'password' => $data['password'],
        ]);
        $this->hubungkanPercakapanTamu($request, $user);

        return response()->json([
            'user' => $this->dataUser($user),
            'token' => $user->createToken('react')->plainTextToken,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $user = User::where('email', Str::lower($data['email']))->first();

        abort_unless($user && $user->aktif && Hash::check($data['password'], $user->password), 401, 'Email atau kata sandi salah.');
        $this->hubungkanPercakapanTamu($request, $user);

        return response()->json([
            'user' => $this->dataUser($user),
            'token' => $user->createToken('react')->plainTextToken,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->dataUser($request->user())]);
    }

    public function updateMe(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');
        $data = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:60'],
            'no_wa' => ['nullable', 'string', 'max:20', Rule::unique('user', 'no_wa')->ignore($user)],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'hapus_foto' => ['sometimes', 'boolean'],
        ]);
        $fotoLama = $user->foto;
        $user->fill($data)->save();
        if ($request->hasFile('foto')) {
            $user->forceFill(['foto' => $request->file('foto')->store('foto', 'local')])->save();
        } elseif ($request->boolean('hapus_foto')) {
            $user->forceFill(['foto' => null])->save();
        }
        if ($fotoLama && $fotoLama !== $user->foto) {
            Storage::disk('local')->delete($fotoLama);
        }

        return response()->json(['user' => $this->dataUser($user->refresh())]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password_lama' => ['required', 'current_password:sanctum'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $request->user('sanctum')->forceFill(['password' => $data['password']])->save();
        $request->user('sanctum')->tokens()->delete();

        return response()->json(['message' => 'Kata sandi diperbarui. Silakan masuk kembali.']);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    private function hubungkanPercakapanTamu(Request $request, User $user): void
    {
        $token = trim((string) $request->header('X-Guest-Token'));
        if ($token === '' || $user->role !== User::PELAPOR) {
            return;
        }

        $hash = hash('sha256', $token);
        DB::transaction(function () use ($hash, $user): void {
            Conversation::whereNull('id_user')->where('guest_token_hash', $hash)
                ->update(['id_user' => $user->id_user, 'guest_token_hash' => null, 'claimed_at' => now()]);
            Keluhan::whereNull('id_user')->where('guest_token_hash', $hash)
                ->update(['id_user' => $user->id_user, 'nama_pelapor' => $user->nama, 'guest_token_hash' => null]);
        });
    }

    private function dataUser(User $user): array
    {
        return [
            'id' => $user->id_user,
            'nama' => $user->nama,
            'email' => $user->email,
            'peran' => $user->peran(),
            'tipe_pic' => $user->tipe_pic,
            'no_wa' => $user->no_wa,
            'photo_url' => $user->foto ? route('api.foto', $user) : null,
        ];
    }
}
