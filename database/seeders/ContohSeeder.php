<?php

namespace Database\Seeders;

use App\Models\Aplikasi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Akun contoh untuk pengembangan, tanpa laporan. Semua sandinya "Helpdesk123".
 * Setiap aplikasi mendapat satu PIC internal dan satu PIC eksternal secara acak.
 */
class ContohSeeder extends Seeder
{
    private const ADMIN = ['Dewi Anggraini', 'Joko Susilo'];

    private const INTERNAL = ['Bagus Prasetyo', 'Eko Wibowo', 'Lina Marlina', 'Ratna Sari', 'Sari Melati', 'Teguh Santoso', 'Wahyu Hidayat', 'Yusuf Hakim'];

    private const EKSTERNAL = ['Andi Firmansyah', 'Citra Lestari', 'Nadia Permata', 'Rizky Maulana'];

    private const USER = ['Rina Wulandari', 'Agus Wijaya', 'Doni Kurniawan', 'Hendra Saputra', 'Intan Permatasari', 'Lestari Ningrum', 'Maya Puspita', 'Putri Maharani'];

    public function run(): void
    {
        if (User::where('email', self::email(self::USER[0]))->exists()) {
            $this->command?->warn('Akun contoh sudah ada, dilewati.');

            return;
        }

        DB::transaction(function () {
            $this->buat(self::ADMIN, ['role' => User::ADMIN]);
            $this->buat(self::USER);
            $this->bagikan($this->buat(self::INTERNAL, ['role' => User::PIC, 'tipe_pic' => 'internal']), 'internal');
            $this->bagikan($this->buat(self::EKSTERNAL, ['role' => User::PIC, 'tipe_pic' => 'eksternal']), 'eksternal');
        });

        $this->command?->table(
            ['Aplikasi', 'PIC internal', 'PIC eksternal'],
            Aplikasi::with(['picInternal', 'picEksternal'])->orderBy('id_aplikasi')->get()
                ->map(fn ($a) => [$a->aplikasi, $a->picInternal?->nama, $a->picEksternal?->nama])->all(),
        );
    }

    /**
     * @param  list<string>  $daftar
     * @return list<User>
     */
    private function buat(array $daftar, array $lain = []): array
    {
        static $sandi;
        $sandi ??= Hash::make('Helpdesk123');

        return array_map(function (string $nama) use ($lain, $sandi) {
            $user = new User(['nama' => $nama, 'email' => self::email($nama), 'password' => $sandi]);
            $user->forceFill($lain)->save();

            return $user;
        }, $daftar);
    }

    /**
     * Aplikasi diacak lalu dibagi bergiliran, supaya setiap PIC pasti mendapat bagian yang seimbang.
     *
     * @param  list<User>  $pic
     */
    private function bagikan(array $pic, string $tipe): void
    {
        $kolom = User::kolomPic($tipe);
        foreach (Aplikasi::whereNull($kolom)->get()->shuffle()->values() as $i => $aplikasi) {
            $aplikasi->update([$kolom => $pic[$i % count($pic)]->id_user]);
        }
    }

    private static function email(string $nama): string
    {
        return Str::slug($nama, '.').'@contoh.go.id';
    }
}
