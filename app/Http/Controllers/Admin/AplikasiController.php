<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aplikasi;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AplikasiController extends Controller
{
    public function index(): View
    {
        return view('admin.aplikasi', [
            'aplikasi' => Aplikasi::with(['picInternal', 'picEksternal'])->orderBy('id_aplikasi')->paginate(10),
            'internal' => User::picAktif('internal')->get(),
            'eksternal' => User::picAktif('eksternal')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        Aplikasi::create($this->periksa($request));

        return $this->selesai($request, 'Aplikasi ditambahkan.', route('admin.aplikasi'));
    }

    public function update(Request $request, Aplikasi $aplikasi): JsonResponse|RedirectResponse
    {
        $aplikasi->update($this->periksa($request, $aplikasi));

        return $this->selesai($request, 'Perubahan disimpan.', url()->previous(route('admin.aplikasi')));
    }

    private function periksa(Request $request, ?Aplikasi $aplikasi = null): array
    {
        $pic = fn (string $tipe) => Rule::exists('user', 'id_user')->where('role', User::PIC)->where('tipe_pic', $tipe)->where('aktif', true);

        $data = $request->validate([
            'aplikasi' => ['required', 'string', 'max:100', Rule::unique('aplikasi', 'aplikasi')->ignore($aplikasi)],
            'kepanjangan' => ['required', 'string', 'max:150'],
            'nama_lain' => ['nullable', 'string', 'max:255'],
            'id_pic_internal' => ['required', 'integer', $pic('internal')],
            'id_pic_eksternal' => ['nullable', 'integer', $pic('eksternal')],
            'aktif' => ['required', 'boolean'],
        ], ['aplikasi.unique' => 'Nama aplikasi ini sudah ada.', 'id_pic_internal.required' => 'Pilih PIC internal.']);

        return ['id_pic_eksternal' => null, ...$data];
    }
}
