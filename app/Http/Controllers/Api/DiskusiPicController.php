<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DiskusiPic;
use App\Models\Keluhan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiskusiPicController extends Controller
{
    public function index(Keluhan $keluhan): JsonResponse
    {
        $this->authorize('diskusikan', $keluhan);

        return response()->json(['messages' => $keluhan->diskusiPic()->with('pengirim')->get()->map(fn (DiskusiPic $pesan) => [
            'id' => $pesan->id,
            'sender' => ['id' => $pesan->id_user, 'name' => $pesan->pengirim->nama],
            'message' => $pesan->isi,
            'created_at' => $pesan->created_at,
        ])->values()]);
    }

    public function store(Request $request, Keluhan $keluhan): JsonResponse
    {
        $this->authorize('diskusikan', $keluhan);
        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);
        $pesan = $keluhan->diskusiPic()->create([
            'id_user' => $request->user('sanctum')->id_user,
            'isi' => trim($data['message']),
        ]);
        $pesan->load('pengirim');

        return response()->json(['message' => [
            'id' => $pesan->id,
            'sender' => ['id' => $pesan->id_user, 'name' => $pesan->pengirim->nama],
            'message' => $pesan->isi,
            'created_at' => $pesan->created_at,
        ]], 201);
    }
}
