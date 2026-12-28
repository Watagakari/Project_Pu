<?php

namespace App\Http\Controllers;

use App\Models\Aplikasi;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(): View
    {
        return view('beranda', ['aplikasi' => Aplikasi::aktif()->orderBy('id_aplikasi')->get()]);
    }
}
