<?php

namespace Tests\Feature;

use App\Models\Aplikasi;
use App\Models\Conversation;
use App\Models\Keluhan;
use App\Models\Lampiran;
use App\Models\User;
use App\Notifications\TautanSandi;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HelpdeskTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private User $internal;

    private User $eksternal;

    private User $picLain;

    private User $admin;

    private Aplikasi $emon;

    private Aplikasi $invij;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        config(['services.ai.model' => null]);

        $this->user = User::factory()->create(['nama' => 'Rina Wulandari', 'email' => 'rina@contoh.go.id']);
        $this->internal = User::factory()->pic()->create(['nama' => 'Bagus Prasetyo']);
        $this->eksternal = User::factory()->pic('eksternal')->create(['nama' => 'Andi Firmansyah']);
        $this->picLain = User::factory()->pic()->create(['nama' => 'Yusuf Hakim']);
        $this->admin = User::factory()->admin()->create(['nama' => 'Dewi Anggraini']);
        $this->emon = Aplikasi::create(['aplikasi' => 'E-Monitoring', 'kepanjangan' => 'Integrated Electronic Monitoring', 'nama_lain' => 'emon', 'id_pic_internal' => $this->internal->id_user, 'id_pic_eksternal' => $this->eksternal->id_user]);
        $this->invij = Aplikasi::create(['aplikasi' => 'INVIJ', 'kepanjangan' => 'Inspeksi Visual Jembatan', 'id_pic_internal' => $this->picLain->id_user]);
    }

    private function laporan(?User $user = null, ?Aplikasi $aplikasi = null, array $lain = []): Keluhan
    {
        $user ??= $this->user;

        return Keluhan::create(['id_user' => $user->id_user, 'nama_pelapor' => $user->nama, 'id_aplikasi' => ($aplikasi ?? $this->emon)->id_aplikasi,
            'permasalahan' => 'Tidak bisa unggah RAB', 'keluhan' => 'Unggahan berhenti di 90%.', 'tanggal_keluhan' => now(), ...$lain])->refresh();
    }

    // ---------- Daftar dan masuk ----------

    public function test_daftar_membuat_akun_user_dan_langsung_masuk(): void
    {
        $data = ['nama' => 'Agus Wijaya', 'email' => 'Agus@Contoh.go.id', 'password' => 'Jembatan27', 'password_confirmation' => 'Jembatan27', 'role' => 3, 'aktif' => 1];
        $this->post('/daftar', $data)->assertRedirect(route('daftar.berhasil'));

        $u = User::firstWhere('email', 'agus@contoh.go.id');
        $this->assertSame(User::PELAPOR, $u->role, 'role tidak boleh bisa dikirim lewat formulir');
        $this->assertAuthenticatedAs($u);
        $this->get('/daftar/berhasil')->assertOk()->assertSee('Agus Wijaya');
    }

    public function test_daftar_ditolak_jika_email_terdaftar_atau_sandi_lemah(): void
    {
        $this->post('/daftar', ['nama' => 'Rina', 'email' => 'RINA@contoh.go.id', 'password' => 'lemah', 'password_confirmation' => 'beda'])
            ->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar. Silakan masuk.', 'password']);
        $this->assertGuest();
    }

    public function test_masuk_menuju_halaman_sesuai_peran(): void
    {
        foreach ([[$this->user, 'user', 'user.laporan'], [$this->internal, 'pic', 'pic.laporan'], [$this->eksternal, 'pic', 'pic.laporan'], [$this->admin, 'admin', 'admin.bulanan']] as [$u, $peran, $rute]) {
            $this->post('/masuk', ['peran' => $peran, 'email' => $u->email, 'password' => 'Helpdesk123'])->assertRedirect(route($rute));
            $this->assertAuthenticatedAs($u);
            $this->get('/masuk')->assertRedirect(route($rute));
            $this->post('/keluar')->assertRedirect(route('masuk'));
            $this->assertGuest();
        }
    }

    public function test_masuk_ditolak_jika_peran_salah_atau_akun_nonaktif(): void
    {
        $this->post('/masuk', ['peran' => 'admin', 'email' => $this->user->email, 'password' => 'Helpdesk123'])->assertSessionHasErrors('email');
        $this->user->forceFill(['aktif' => false])->save();
        $this->post('/masuk', ['peran' => 'user', 'email' => $this->user->email, 'password' => 'Helpdesk123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_masuk_terkunci_setelah_lima_kali_salah(): void
    {
        foreach (range(1, 5) as $_) {
            $this->post('/masuk', ['peran' => 'user', 'email' => $this->user->email, 'password' => 'Salah1234'])->assertSessionHasErrors(['password' => 'Email atau kata sandi salah.']);
        }
        $this->post('/masuk', ['peran' => 'user', 'email' => $this->user->email, 'password' => 'Helpdesk123'])
            ->assertSessionHasErrors(['password' => 'Terlalu banyak percobaan. Coba lagi dalam 15 menit.']);
        $this->travel(16)->minutes();
        $this->post('/masuk', ['peran' => 'user', 'email' => $this->user->email, 'password' => 'Helpdesk123'])->assertRedirect(route('user.laporan'));
    }

    public function test_lupa_sandi_sampai_sandi_baru(): void
    {
        Notification::fake();
        $this->post('/lupa-sandi', ['email' => 'tidakada@contoh.go.id'])->assertSessionHasNoErrors()->assertSessionHas('terkirim');
        Notification::assertNothingSent();

        $this->post('/lupa-sandi', ['email' => $this->user->email])->assertSessionHas('terkirim');
        $token = null;
        Notification::assertSentTo($this->user, TautanSandi::class, function ($n) use (&$token) {
            $token = $n->token;

            return str_contains($n->toMail($this->user)->actionUrl, '/atur-sandi/');
        });
        $this->get("/atur-sandi/{$token}?email={$this->user->email}")->assertOk();
        $isi = ['email' => $this->user->email, 'password' => 'SandiBaru9', 'password_confirmation' => 'SandiBaru9'];
        $this->post('/atur-sandi', ['token' => 'palsu', ...$isi])->assertSessionHasErrors('password');
        $this->post('/atur-sandi', ['token' => $token, ...$isi])->assertRedirect(route('masuk', ['peran' => 'user']));
        $this->assertTrue(Hash::check('SandiBaru9', $this->user->refresh()->password));
    }

    // ---------- Hak akses ----------

    public function test_setiap_peran_hanya_membuka_halamannya(): void
    {
        $halaman = ['user' => ['/laporan', '/laporan/buat', '/profil'], 'pic' => ['/pic/laporan', '/pic/profil'],
            'admin' => ['/admin/laporan/bulanan', '/admin/laporan/per-aplikasi', '/admin/laporan/tahunan', '/admin/akun', '/admin/aplikasi', '/admin/profil']];
        foreach (array_merge(...array_values($halaman)) as $url) {
            $this->get($url)->assertRedirect(route('masuk'));
        }
        foreach (['user' => $this->user, 'pic' => $this->eksternal, 'admin' => $this->admin] as $peran => $akun) {
            foreach ($halaman as $milik => $daftar) {
                foreach ($daftar as $url) {
                    $this->actingAs($akun)->get($url)->assertStatus($milik === $peran ? 200 : 403);
                }
            }
        }
        $this->actingAs($this->admin)->get('/')->assertOk()->assertSee('INVIJ');
    }

    public function test_laporan_hanya_terlihat_pelapor_dan_pic_aplikasinya(): void
    {
        $l = $this->laporan();
        $lain = User::factory()->create();

        $this->actingAs($this->user)->get("/laporan/{$l->nomor}")->assertOk()->assertSee('Unggahan berhenti di 90%.');
        $this->actingAs($lain)->get("/laporan/{$l->nomor}")->assertNotFound();
        foreach ([$this->internal, $this->eksternal] as $pic) {
            $this->actingAs($pic)->get('/pic/laporan')->assertOk()->assertSee($l->nomor);
            $this->actingAs($pic)->get("/pic/laporan/{$l->nomor}")->assertOk();
        }
        $this->actingAs($this->picLain)->get('/pic/laporan')->assertOk()->assertDontSee($l->nomor);
        $this->actingAs($this->picLain)->get("/pic/laporan/{$l->nomor}")->assertNotFound();
        $this->actingAs($this->picLain)->postJson("/pic/laporan/{$l->nomor}/tanggapan", ['isi' => 'x', 'status' => 'selesai'])->assertNotFound();
        $this->get('/pic/laporan/HD-9999')->assertNotFound();
        $this->get('/pic/laporan/1')->assertNotFound();
    }

    public function test_akun_yang_dinonaktifkan_langsung_dikeluarkan(): void
    {
        $this->actingAs($this->user)->get('/laporan')->assertOk();
        $this->user->forceFill(['aktif' => false])->save();
        $this->get('/laporan')->assertRedirect(route('masuk'));
        $this->assertGuest();
    }

    // ---------- Chat ----------

    private function pesan(string $sesi, string $teks, array $lain = [])
    {
        return $this->post('/laporan/buat/pesan', ['percakapan' => $sesi, 'pesan' => $teks, ...$lain], ['Accept' => 'application/json']);
    }

    public function test_chat_mengumpulkan_isian_lalu_mengirim_laporan(): void
    {
        $this->actingAs($this->user);
        $sesi = $this->postJson('/laporan/buat/mulai')->assertOk()->assertJsonPath('tahap', 'aplikasi')->json('percakapan');

        $r = $this->pesan($sesi, 'aplikasi monitoring')->assertOk();
        $this->assertSame(['E-Monitoring'], $r->json('pesan.2.pilihan'));
        $this->pesan($sesi, 'yang e monitoring itu')->assertJsonPath('isi.aplikasi', 'E-Monitoring')->assertJsonPath('tahap', 'kendala');
        $this->pesan($sesi, 'error')->assertJsonPath('tahap', 'kendala');
        $this->postJson('/laporan/buat/kirim', ['percakapan' => $sesi])->assertStatus(422);
        $this->pesan($sesi, 'Unggah RAB berhenti di 90%. <script>alert(1)</script>', ['lampiran' => UploadedFile::fake()->image('layar.png')])->assertJsonPath('tahap', 'lanjut');
        $this->pesan($sesi, 'Sudah, sama saja')->assertJsonPath('tahap', 'periksa')->assertJsonPath('isi.permasalahan', 'Unggah RAB berhenti di 90%');
        $this->pesan($sesi, 'INVIJ')->assertJsonPath('isi.aplikasi', 'INVIJ');
        $this->pesan($sesi, 'emon')->assertJsonPath('isi.aplikasi', 'E-Monitoring');
        $this->assertSame(0, Keluhan::count(), 'laporan tidak boleh terkirim sendiri');

        $this->postJson('/laporan/buat/kirim', ['percakapan' => $sesi])->assertOk()->assertJsonPath('tahap', 'terkirim');
        $this->postJson('/laporan/buat/kirim', ['percakapan' => $sesi])->assertOk();
        $this->assertSame(1, Keluhan::count(), 'klik ganda tidak boleh membuat dua laporan');

        $l = Keluhan::first();
        $this->assertSame('menunggu', $l->status->kunci());
        $this->assertStringContainsString('Dicoba di komputer lain: sudah, sama saja.', $l->keluhan);
        $this->assertSame(1, $l->lampiran()->count());
        $this->get("/laporan/{$l->nomor}")->assertOk()->assertSee('layar.png')->assertDontSee('<script>alert(1)', false);
        $this->pesan($sesi, 'lagi')->assertStatus(409);
        $this->assertNotSame($sesi, $this->postJson('/laporan/buat/mulai')->json('percakapan'));
    }

    public function test_chat_dilanjutkan_dalam_24_jam_dan_milik_sendiri(): void
    {
        $this->actingAs($this->user);
        $sesi = $this->postJson('/laporan/buat/mulai')->json('percakapan');
        $this->pesan($sesi, 'INVIJ', ['lampiran' => UploadedFile::fake()->image('a.png')]);
        $this->assertSame($sesi, $this->postJson('/laporan/buat/mulai')->json('percakapan'));
        $path = Lampiran::first()->path;

        $this->actingAs(User::factory()->create());
        $this->pesan($sesi, 'halo')->assertNotFound();

        $this->travel(25)->hours();
        $this->artisan('helpdesk:bersihkan-chat')->assertSuccessful();
        $this->assertSame(0, Conversation::count());
        $this->assertSame(0, Lampiran::count());
        Storage::disk('local')->assertMissing($path);
    }

    public function test_lampiran_diperiksa_jenis_dan_ukurannya(): void
    {
        $this->actingAs($this->user);
        $sesi = $this->postJson('/laporan/buat/mulai')->json('percakapan');
        file_put_contents($jahat = tempnam(sys_get_temp_dir(), 'uji'), '<?php echo 1;');
        $this->pesan($sesi, 'x', ['lampiran' => new UploadedFile($jahat, 'jahat.png', 'image/png', null, true)])->assertStatus(422);
        $this->pesan($sesi, 'x', ['lampiran' => UploadedFile::fake()->create('besar.pdf', 6000, 'application/pdf')])->assertStatus(422);
        $this->assertSame(0, Lampiran::count());
    }

    public function test_ai_mengisi_laporan_tetapi_hasilnya_tetap_diperiksa(): void
    {
        config(['services.ai.model' => 'uji', 'services.ai.key' => 'rahasia', 'services.ai.base_url' => 'https://ai.test/v1']);
        $jawab = fn (array $j) => Http::response(['choices' => [['message' => ['content' => json_encode($j)]]]]);
        Http::fake(['ai.test/*' => Http::sequence()
            ->pushResponse($jawab(['id_aplikasi' => 9999, 'balasan' => 'Aplikasi apa?', 'pilihan' => ['INVIJ'], 'lengkap' => true]))
            ->pushResponse($jawab(['id_aplikasi' => $this->emon->id_aplikasi, 'permasalahan' => 'Gagal unggah RAB', 'uraian' => 'PDF 8 MB gagal.', 'balasan' => 'Baik.', 'pilihan' => [], 'lengkap' => true]))
            ->pushStatus(500)]);

        $this->actingAs($this->user);
        $sesi = $this->postJson('/laporan/buat/mulai')->json('percakapan');
        $this->pesan($sesi, 'aplikasi saya rusak')->assertJsonPath('tahap', 'aplikasi')->assertJsonPath('isi.aplikasi', null)->assertJsonPath('pesan.2.teks', 'Aplikasi apa?');
        $this->pesan($sesi, 'emon gagal unggah RAB')->assertJsonPath('tahap', 'periksa')->assertJsonPath('isi.permasalahan', 'Gagal unggah RAB');
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer rahasia') && ! str_contains($r->body(), $this->user->email));
        // AI gangguan: tetap berjalan tanpa AI.
        $this->pesan($sesi, 'INVIJ')->assertOk()->assertJsonPath('isi.aplikasi', 'INVIJ')->assertJsonPath('tahap', 'periksa');
    }

    // ---------- Tanggapan ----------

    public function test_pic_internal_dan_eksternal_menanggapi_laporan(): void
    {
        $l = $this->laporan();
        $url = "/pic/laporan/{$l->nomor}/tanggapan";
        $this->actingAs($this->internal)->postJson($url, ['isi' => '', 'status' => 'ditolak'])->assertJsonValidationErrors(['isi' => 'Alasan wajib diisi jika laporan ditolak.']);
        $this->postJson($url, ['isi' => str_repeat('a', 1001), 'status' => 'diproses'])->assertJsonValidationErrors('isi');
        $this->postJson($url, ['isi' => 'x', 'status' => 'open'])->assertJsonValidationErrors('status');
        $this->postJson($url, ['isi' => 'Sedang diperiksa.', 'status' => 'diproses'])->assertOk();
        $this->travel(1)->hours();
        $this->actingAs($this->eksternal)->post($url, ['isi' => 'Sudah diperbaiki.', 'status' => 'selesai', 'lampiran' => [UploadedFile::fake()->image('bukti.jpg')]], ['Accept' => 'application/json'])->assertOk();

        $l->refresh();
        $this->assertSame('selesai', $l->status->kunci());
        $this->assertNotNull($l->tanggal_selesai);
        $this->assertTrue($l->is_processed);
        $this->assertSame('Sudah diperbaiki.', $l->tanggapan);
        $this->actingAs($this->user)->get("/laporan/{$l->nomor}")->assertSee('Bagus Prasetyo, PIC internal')->assertSee('Andi Firmansyah, PIC eksternal')->assertSee('bukti.jpg');

        // Lampiran mengikuti hak akses laporannya.
        $b = Lampiran::first();
        $this->get("/berkas/lampiran/{$b->id_lampiran}")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->picLain)->get("/berkas/lampiran/{$b->id_lampiran}")->assertNotFound();
    }

    public function test_tanggapan_hanya_diubah_penulisnya_dan_status_ikut_menyesuaikan(): void
    {
        $l = $this->laporan();
        $this->actingAs($this->internal)->postJson("/pic/laporan/{$l->nomor}/tanggapan", ['isi' => 'Satu', 'status' => 'diproses']);
        $this->travel(5)->minutes();
        $this->postJson("/pic/laporan/{$l->nomor}/tanggapan", ['isi' => 'Dua', 'status' => 'selesai']);
        [$satu, $dua] = $l->daftarTanggapan()->get();

        $this->actingAs($this->eksternal)->putJson("/pic/tanggapan/{$dua->id_tanggapan}", ['isi' => 'Bajak', 'status' => 'ditolak'])->assertNotFound();
        $this->deleteJson("/pic/tanggapan/{$dua->id_tanggapan}")->assertNotFound();

        $this->actingAs($this->internal)->putJson("/pic/tanggapan/{$dua->id_tanggapan}", ['isi' => 'Dua baru', 'status' => 'ditolak'])->assertOk();
        $this->assertSame('ditolak', $l->refresh()->status->kunci());
        $this->assertNotNull($dua->refresh()->diubah_pada);
        $this->get("/pic/laporan/{$l->nomor}")->assertSee('diubah');
        $this->deleteJson("/pic/tanggapan/{$dua->id_tanggapan}")->assertOk();
        $this->assertSame('diproses', $l->refresh()->status->kunci());
        $this->assertNull($l->tanggal_selesai);
        $this->deleteJson("/pic/tanggapan/{$satu->id_tanggapan}")->assertOk();
        $this->assertSame('menunggu', $l->refresh()->status->kunci());
        $this->assertFalse($l->is_processed);
    }

    // ---------- Daftar laporan ----------

    public function test_saring_cari_dan_halaman(): void
    {
        foreach (range(1, 12) as $i) {
            $this->laporan(lain: ['permasalahan' => "Masalah nomor {$i}x", 'tanggal_keluhan' => now()->subDays($i)]);
        }
        $khusus = $this->laporan(aplikasi: $this->invij, lain: ['permasalahan' => 'Progres 100% hilang']);
        $this->actingAs($this->user);
        $this->get('/laporan')->assertSee('Menampilkan 1 sampai 10 dari 13 laporan')->assertDontSee('Masalah nomor 12x');
        $this->get('/laporan?page=2')->assertSee('Masalah nomor 12x');
        $this->get('/laporan?cari=100%25')->assertSee('Menampilkan 1 dari 1 laporan')->assertSee($khusus->nomor);
        $this->get('/laporan?cari='.$khusus->nomor)->assertSee('Progres 100% hilang');
        $this->get("/laporan?cari=' or 1=1 --")->assertOk()->assertSee('Tidak ada laporan yang cocok');
        $this->get('/laporan?status=selesai')->assertSee('Tidak ada laporan yang cocok');
        $this->get('/laporan?status[]=x&cari[]=y&page=-3')->assertOk();
        $this->actingAs($this->admin)->get('/admin/akun?peran[]=x&cari[]=y')->assertOk();
        $this->get('/admin/laporan/bulanan?bulan[]=x')->assertOk();
        $this->get('/admin/laporan/tahunan?tahun[]=x')->assertOk();
    }

    // ---------- Profil ----------

    public function test_profil_dan_ganti_sandi(): void
    {
        $l = $this->laporan();
        $this->actingAs($this->user)->post('/profil/diri', ['nama' => 'Rina W', 'foto' => UploadedFile::fake()->image('f.jpg'), 'email' => 'lain@x.id', 'role' => 3], ['Accept' => 'application/json'])->assertOk();
        $u = $this->user->refresh();
        $this->assertSame(['Rina W', 'rina@contoh.go.id', User::PELAPOR], [$u->nama, $u->email, $u->role]);
        $this->assertSame('Rina Wulandari', $l->refresh()->nama_pelapor);
        $this->get("/berkas/foto/{$u->id_user}")->assertOk();
        $this->postJson('/profil/diri', ['nama' => 'Rina W', 'hapus_foto' => 1])->assertOk();
        $this->assertNull($u->refresh()->foto);

        $this->postJson('/profil/sandi', ['sandi_sekarang' => 'Salah1234', 'sandi_baru' => 'SandiBaru9', 'sandi_baru_confirmation' => 'SandiBaru9'])->assertJsonValidationErrors(['sandi_sekarang' => 'Sandi sekarang salah.']);
        $this->postJson('/profil/sandi', ['sandi_sekarang' => 'Helpdesk123', 'sandi_baru' => 'SandiBaru9', 'sandi_baru_confirmation' => 'SandiBaru9'])->assertOk();
        $this->assertTrue(Hash::check('SandiBaru9', $u->refresh()->password));
        $this->get('/profil')->assertOk();
    }

    public function test_ganti_sandi_mengeluarkan_perangkat_lain(): void
    {
        $this->post('/masuk', ['peran' => 'user', 'email' => $this->user->email, 'password' => 'Helpdesk123']);
        $this->get('/laporan')->assertOk();
        // Sandi diganti dari perangkat lain.
        User::find($this->user->id_user)->forceFill(['password' => 'SandiBaru9'])->save();
        $this->app['auth']->forgetGuards();
        $this->get('/laporan')->assertRedirect(route('masuk'));
    }

    // ---------- Admin ----------

    public function test_admin_menambah_pic_eksternal_dan_mengirim_tautan(): void
    {
        Notification::fake();
        $isi = ['nama' => 'Nadia Permata', 'email' => 'nadia@dev.id', 'peran' => 'pic', 'tipe_pic' => 'eksternal', 'aplikasi' => [$this->invij->id_aplikasi, $this->emon->id_aplikasi]];
        $this->actingAs($this->admin)->postJson('/admin/akun', ['email' => 'nadia.permata@'] + $isi)->assertJsonValidationErrors('email');
        $this->postJson('/admin/akun', $isi)->assertOk();
        $n = User::firstWhere('email', 'nadia@dev.id');
        $this->assertSame([User::PIC, 'eksternal'], [$n->role, $n->tipe_pic]);
        Notification::assertSentTo($n, TautanSandi::class, fn ($t) => $t->akunBaru);
        $this->assertSame($n->id_user, $this->emon->refresh()->id_pic_eksternal);
        $this->assertSame($this->internal->id_user, $this->emon->id_pic_internal);

        $l = $this->laporan();
        $this->flushSession();
        $this->actingAs($n)->get("/pic/laporan/{$l->nomor}")->assertOk();
        $this->flushSession();
        $this->actingAs($this->eksternal)->get("/pic/laporan/{$l->nomor}")->assertNotFound();
    }

    public function test_aplikasi_tidak_boleh_kehilangan_pic_internal(): void
    {
        $url = "/admin/akun/{$this->internal->id_user}";
        $dasar = ['nama' => 'Bagus Prasetyo', 'email' => $this->internal->email, 'peran' => 'pic'];
        $this->actingAs($this->admin)->putJson($url, $dasar + ['tipe_pic' => 'internal', 'aplikasi' => []])->assertJsonValidationErrors('aplikasi');
        $this->putJson($url, $dasar + ['tipe_pic' => 'eksternal', 'aplikasi' => []])->assertJsonValidationErrors('aplikasi');
        $this->assertSame('internal', $this->internal->refresh()->tipe_pic, 'perubahan harus dibatalkan seluruhnya');
        $this->putJson("/admin/akun/{$this->eksternal->id_user}", ['nama' => 'Andi F', 'email' => $this->eksternal->email, 'peran' => 'pic', 'tipe_pic' => 'eksternal'])->assertOk();
        $this->assertNull($this->emon->refresh()->id_pic_eksternal);
    }

    public function test_nonaktifkan_pic_memerlukan_pengganti_dan_admin_terakhir_dijaga(): void
    {
        $url = "/admin/akun/{$this->internal->id_user}/status";
        $this->actingAs($this->admin)->postJson($url, ['aktif' => 0])->assertJsonValidationErrors('pengganti');
        $this->postJson($url, ['aktif' => 0, 'pengganti' => $this->eksternal->id_user])->assertJsonValidationErrors('pengganti');
        $this->postJson($url, ['aktif' => 0, 'pengganti' => $this->picLain->id_user])->assertOk();
        $this->assertFalse($this->internal->refresh()->aktif);
        $this->assertSame($this->picLain->id_user, $this->emon->refresh()->id_pic_internal);
        $this->postJson($url, ['aktif' => 1])->assertOk();

        $this->postJson("/admin/akun/{$this->admin->id_user}/status", ['aktif' => 0])->assertJsonValidationErrors('aktif');
        $this->putJson("/admin/akun/{$this->admin->id_user}", ['nama' => 'Dewi', 'email' => $this->admin->email, 'peran' => 'pic', 'tipe_pic' => 'internal'])->assertStatus(422);
        $this->assertSame(User::ADMIN, $this->admin->refresh()->role);
        // Akun User tidak bisa dinaikkan lewat formulir ubah.
        $this->putJson("/admin/akun/{$this->user->id_user}", ['nama' => 'Rina', 'email' => $this->user->email, 'peran' => 'admin'])->assertOk();
        $this->assertSame(User::PELAPOR, $this->user->refresh()->role);
    }

    public function test_kelola_aplikasi_dan_aplikasi_nonaktif(): void
    {
        $isi = ['aplikasi' => 'SIPP', 'kepanjangan' => 'Pemantauan Proyek', 'nama_lain' => 'pemantauan', 'id_pic_internal' => $this->internal->id_user, 'id_pic_eksternal' => '', 'aktif' => 1];
        $this->actingAs($this->admin)->postJson('/admin/aplikasi', ['id_pic_internal' => $this->eksternal->id_user] + $isi)->assertJsonValidationErrors('id_pic_internal');
        $this->postJson('/admin/aplikasi', $isi)->assertOk();
        $this->postJson('/admin/aplikasi', $isi)->assertJsonValidationErrors('aplikasi');
        $a = Aplikasi::firstWhere('aplikasi', 'SIPP');
        $this->putJson("/admin/aplikasi/{$a->id_aplikasi}", ['aktif' => 0] + $isi)->assertOk();
        $this->get('/')->assertDontSee('Pemantauan Proyek');
        $this->actingAs($this->user);
        $sesi = $this->postJson('/laporan/buat/mulai')->json('percakapan');
        $this->pesan($sesi, 'SIPP')->assertJsonPath('isi.aplikasi', null);
    }

    public function test_statistik_admin(): void
    {
        $this->travelTo('2026-12-28 10:00');
        $l = $this->laporan(lain: ['tanggal_keluhan' => '2026-11-07 08:00']);
        $this->laporan(lain: ['tanggal_keluhan' => '2026-11-07 09:00']);
        $this->laporan(aplikasi: $this->invij, lain: ['tanggal_keluhan' => '2026-11-30 23:59']);
        $this->laporan(lain: ['tanggal_keluhan' => '2025-12-27 09:00']);
        $this->laporan(lain: ['tanggal_keluhan' => '2025-12-30 09:00']); // di luar rentang pembanding
        $l->forceFill(['ditanggapi_pada' => '2026-11-07 14:00'])->save();

        $r = $this->actingAs($this->admin)->get('/admin/laporan/bulanan?bulan=2026-11')->assertOk();
        $this->assertSame([3, 3, 2, 1], [$r['total'], $r['status']['menunggu'], $r['harian'][7], $r['harian'][30]]);
        $this->assertSame([23, 23, 0], $r['terlama']->pluck('umur')->all());
        $r = $this->get('/admin/laporan/per-aplikasi?bulan=2026-11')->assertSee('6 jam');
        $this->assertSame(['E-Monitoring', 2], [$r['grafik'][0]['nama'], $r['grafik'][0]['total']]);
        $r = $this->get('/admin/laporan/tahunan')->assertOk();
        $this->assertSame([3, 1], [array_sum($r['baru']), array_sum($r['lama'])]);
        $this->get('/admin/laporan/tahunan?tahun=2025')->assertOk();
        $this->get('/admin/laporan/bulanan?bulan=2026-10')->assertSee('Tidak ada laporan pada Oktober 2026');
        $this->get('/admin/laporan/bulanan?bulan=ngawur')->assertOk();
    }

    public function test_setiap_akun_contoh_hanya_melihat_laporan_haknya(): void
    {
        Aplikasi::query()->delete();
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame([0, 0, 0], [Keluhan::count(), Conversation::count(), Lampiran::count()]);
        $this->assertSame(24, Aplikasi::count());
        $this->assertSame(0, Aplikasi::whereNull('id_pic_internal')->orWhereNull('id_pic_eksternal')->count());

        // Halaman Admin tetap terbuka walau belum ada laporan.
        $admin = User::firstWhere('email', 'dewi.anggraini@contoh.go.id');
        foreach (['laporan/bulanan', 'laporan/per-aplikasi', 'laporan/per-aplikasi?semua=1', 'laporan/tahunan', 'akun', 'aplikasi?page=3'] as $h) {
            $this->actingAs($admin)->get("/admin/{$h}")->assertOk();
        }

        // Satu laporan untuk setiap aplikasi, pelapornya bergiliran.
        $contoh = fn (int $role) => User::where('role', $role)->where('email', 'like', '%@contoh.go.id')->whereKeyNot($this->user->id_user)->get();
        $pelapor = $contoh(User::PELAPOR);
        $laporan = Aplikasi::all()->values()->map(fn ($a, $i) => $this->laporan($pelapor[$i % $pelapor->count()], $a)->load('aplikasi'));

        foreach ($pelapor as $u) {
            $this->flushSession();
            $this->actingAs($u);
            foreach ($laporan as $l) {
                $this->get("/laporan/{$l->nomor}")->assertStatus($l->id_user === $u->id_user ? 200 : 404);
            }
            $this->assertEqualsCanonicalizing($laporan->where('id_user', $u->id_user)->pluck('id_keluhan')->all(), $this->get('/laporan')['laporan']->pluck('id_keluhan')->all());
        }
        foreach ($contoh(User::PIC) as $pic) {
            $this->flushSession();
            $this->actingAs($pic);
            $milik = $pic->aplikasi()->pluck('id_aplikasi');
            $this->assertNotEmpty($milik, "{$pic->nama} harus mendapat aplikasi");
            foreach ($laporan as $l) {
                $this->get("/pic/laporan/{$l->nomor}")->assertStatus($milik->contains($l->id_aplikasi) ? 200 : 404);
            }
            $this->assertEqualsCanonicalizing($laporan->whereIn('id_aplikasi', $milik)->pluck('id_keluhan')->all(), $this->get('/pic/laporan')['laporan']->pluck('id_keluhan')->all());
        }
    }
}
