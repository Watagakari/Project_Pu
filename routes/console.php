<?php

use App\Models\Conversation;
use App\Models\User;
use App\Services\AsistenLaporan;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/** Membuat admin pertama di server, karena admin tidak bisa mendaftar sendiri. */
Artisan::command('helpdesk:admin', function () {
    $data = [
        'nama' => $this->ask('Nama'),
        'email' => Str::lower((string) $this->ask('Email')),
        'password' => $this->secret('Kata sandi'),
    ];
    $periksa = Validator::make($data, [
        'nama' => ['required', 'min:3', 'max:60'],
        'email' => ['required', 'email', 'unique:user,email'],
        'password' => ['required', Password::defaults()],
    ]);
    if ($periksa->fails()) {
        foreach ($periksa->errors()->messages() as $isian => $pesan) {
            $this->error("{$isian}: {$pesan[0]}");
        }

        return 1;
    }

    (new User($data))->forceFill(['role' => User::ADMIN])->save();
    $this->info('Admin dibuat. Silakan masuk.');
})->purpose('Membuat akun admin');

/** Mengembalikan database ke keadaan awal: hanya aplikasi dan akun contoh, dengan PIC dibagi acak. */
Artisan::command('helpdesk:kosongkan {--ya : Jalankan tanpa bertanya}', function () {
    if (app()->isProduction()) {
        $this->error('Perintah ini tidak boleh dijalankan di server asli.');

        return 1;
    }
    $database = config('database.connections.'.config('database.default').'.database');
    if (! $this->option('ya') && ! $this->confirm("Semua data di database \"{$database}\" akan dihapus, termasuk laporan, lampiran, dan akun yang Anda buat. Lanjutkan?")) {
        return 1;
    }

    $this->call('migrate:fresh', ['--seed' => true]);
    foreach (['lampiran', 'foto'] as $folder) {
        Storage::disk('local')->deleteDirectory($folder);
    }
    $this->info('Selesai. Sandi semua akun contoh: Helpdesk123');
})->purpose('Mengosongkan database, menyisakan aplikasi dan akun contoh');

/** Percakapan yang tidak jadi dikirim disimpan 24 jam. */
Artisan::command('helpdesk:bersihkan-chat', function () {
    $n = 0;
    Conversation::whereNull('id_keluhan')->where('updated_at', '<', now()->subDay())->eachById(function ($c) use (&$n) {
        AsistenLaporan::buang($c);
        $n++;
    });
    $this->info("{$n} percakapan dihapus.");
})->purpose('Menghapus percakapan chat yang ditinggalkan');

Schedule::command('helpdesk:bersihkan-chat')->hourly();
