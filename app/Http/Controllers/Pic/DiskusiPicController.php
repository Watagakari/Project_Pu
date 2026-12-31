<?php

namespace App\Http\Controllers\Pic;

use App\Http\Controllers\Controller;
use App\Models\Keluhan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DiskusiPicController extends Controller
{
    public function store(Request $request, Keluhan $keluhan): JsonResponse|RedirectResponse
    {
        $this->authorize('diskusikan', $keluhan);
        $data = $request->validate(['isi' => ['required', 'string', 'max:2000']]);

        $keluhan->diskusiPic()->create([
            'id_user' => $request->user()->id_user,
            'isi' => trim($data['isi']),
        ]);

        return $this->selesai($request, 'Pesan diskusi terkirim.', route('pic.detail', $keluhan).'#diskusi-pic');
    }
}
