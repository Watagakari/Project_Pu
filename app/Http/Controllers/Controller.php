<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    /** Isian pencarian dari alamat; bentuk selain teks (misalnya ?cari[]=x) diabaikan. */
    protected function teks(Request $request, string $kunci): string
    {
        $nilai = $request->query($kunci);

        return is_string($nilai) ? trim($nilai) : '';
    }

    /** Formulir dikirim lewat fetch (app.js) dan menerima alamat tujuan; tanpa JavaScript tetap dialihkan biasa. */
    protected function selesai(Request $request, string $kabar, string $ke): JsonResponse|RedirectResponse
    {
        $request->session()->flash('kabar', $kabar);

        return $request->expectsJson() ? response()->json(['ke' => $ke]) : redirect($ke);
    }
}
