<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aplikasi;
use App\Models\Keluhan;
use App\Models\User;
use App\Notifications\TautanSandi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AkunController extends Controller
{
    public function index(Request $request): View
    {
        $saring = $this->teks($request, 'peran');
        $kata = $this->teks($request, 'cari');
        $jumlah = User::toBase()->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role');

        return view('admin.akun', [
            'jumlah' => [
                '' => $jumlah->sum(), 'user' => $jumlah[User::PELAPOR] ?? 0, 'pic' => $jumlah[User::PIC] ?? 0,
                'admin' => $jumlah[User::ADMIN] ?? 0, 'nonaktif' => User::where('aktif', false)->count(),
            ],
            'akun' => User::query()
                ->when(User::PERAN[$saring] ?? null, fn (Builder $q, $role) => $q->where('role', $role))
                ->when($saring === 'nonaktif', fn (Builder $q) => $q->where('aktif', false))
                ->when($kata !== '', fn (Builder $q) => $q->where(fn ($w) => $w
                    ->whereRaw("nama like ? escape '!'", ['%'.Keluhan::lolos($kata).'%'])
                    ->orWhereRaw("email like ? escape '!'", ['%'.Keluhan::lolos($kata).'%'])))
                ->orderBy('nama')->orderBy('id_user')->paginate(9)->withQueryString(),
            'aplikasi' => Aplikasi::with(['picInternal', 'picEksternal'])->orderBy('id_aplikasi')->get(),
            'pic' => User::picAktif()->get(),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $this->periksa($request);

        $user = DB::transaction(function () use ($data) {
            $user = new User(['nama' => $data['nama'], 'email' => $data['email'], 'no_wa' => $data['no_wa'] ?? null, 'password' => Str::password(40)]);
            $this->terapkanPeran($user, $data);

            return $user;
        });
        $terkirim = $this->kirimTautan($user, true);

        return $this->selesai($request, $terkirim
            ? "Akun disimpan. Tautan membuat sandi dikirim ke {$user->email}."
            : 'Akun disimpan, tetapi email gagal dikirim. Coba Atur ulang sandi nanti.', route('admin.akun'));
    }

    public function update(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $data = $this->periksa($request, $user);

        DB::transaction(function () use ($user, $data) {
            $user->fill(['nama' => $data['nama'], 'email' => $data['email'], 'no_wa' => $data['no_wa'] ?? $user->no_wa]);
            $user->role === User::PELAPOR ? $user->save() : $this->terapkanPeran($user, $data);
        });

        return $this->selesai($request, 'Perubahan disimpan.', url()->previous(route('admin.akun')));
    }

    public function sandi(Request $request, User $user): JsonResponse|RedirectResponse
    {
        abort_unless($user->aktif, 422, 'Aktifkan akun ini terlebih dahulu.');
        abort_unless($this->kirimTautan($user), 422, 'Email gagal dikirim. Coba lagi beberapa saat.');

        return $this->selesai($request, "Tautan sandi baru dikirim ke {$user->email}.", url()->previous(route('admin.akun')));
    }

    /** Mengaktifkan atau menonaktifkan akun. PIC yang masih memegang aplikasi harus menunjuk pengganti. */
    public function status(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $aktif = $request->boolean('aktif');

        DB::transaction(function () use ($request, $user, $aktif) {
            if (! $aktif) {
                if ($user->is($request->user())) {
                    $this->gagal('Anda tidak dapat menonaktifkan akun sendiri.');
                }
                if ($user->role === User::ADMIN && User::where('role', User::ADMIN)->where('aktif', true)->lockForUpdate()->count() <= 1) {
                    $this->gagal('Admin terakhir tidak dapat dinonaktifkan.');
                }
                if ($user->role === User::PIC && $user->aplikasi()->exists()) {
                    $pengganti = User::picAktif($user->tipe_pic)->whereKeyNot($user->id_user)->find($request->integer('pengganti'));
                    $pengganti ?: $this->gagal("Pilih PIC {$user->tipe_pic} pengganti terlebih dahulu.", 'pengganti');
                    $user->aplikasi()->update([User::kolomPic($user->tipe_pic) => $pengganti->id_user]);
                }
            }
            $user->forceFill(['aktif' => $aktif])->save();
        });

        return $this->selesai($request, $aktif ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.', url()->previous(route('admin.akun')));
    }

    private function periksa(Request $request, ?User $user = null): array
    {
        $request->merge(['email' => Str::lower((string) $request->input('email'))]);
        $kelola = $user?->role !== User::PELAPOR;

        return $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:60'],
            'email' => ['required', 'string', 'email', 'max:100', Rule::unique('user', 'email')->ignore($user)],
            'no_wa' => ['nullable', 'string', 'max:20', Rule::unique('user', 'no_wa')->ignore($user)],
            'peran' => [Rule::requiredIf($kelola), Rule::in(['pic', 'admin'])],
            'tipe_pic' => ['nullable', 'required_if:peran,pic', Rule::in(['internal', 'eksternal'])],
            'aplikasi' => ['array'],
            'aplikasi.*' => ['integer', Rule::exists('aplikasi', 'id_aplikasi')],
        ], ['email.unique' => 'Email ini sudah dipakai akun lain.']);
    }

    /** Menyimpan peran sekaligus memindahkan aplikasi yang ditangani. */
    private function terapkanPeran(User $user, array $data): void
    {
        $role = User::PERAN[$data['peran']];
        if ($user->exists && $user->role === User::ADMIN && $role !== User::ADMIN
            && User::where('role', User::ADMIN)->where('aktif', true)->count() <= 1) {
            $this->gagal('Admin terakhir tidak dapat diubah menjadi PIC.', 'nama');
        }

        $user->forceFill(['role' => $role, 'tipe_pic' => $role === User::PIC ? $data['tipe_pic'] : null])->save();

        $dipilih = $role === User::PIC ? array_map(intval(...), $data['aplikasi'] ?? []) : [];
        $kolom = User::kolomPic($user->tipe_pic);

        // Setiap aplikasi harus tetap punya PIC internal, jadi tidak boleh dilepas begitu saja.
        $terlepas = Aplikasi::where('id_pic_internal', $user->id_user)
            ->when($kolom === 'id_pic_internal', fn ($q) => $q->whereKeyNot($dipilih))->pluck('aplikasi');
        if ($terlepas->isNotEmpty()) {
            $this->gagal($terlepas->join(', ', ' dan ').' harus tetap punya PIC internal. Pilih penggantinya di Kelola aplikasi.', 'aplikasi');
        }

        Aplikasi::where('id_pic_eksternal', $user->id_user)
            ->when($kolom === 'id_pic_eksternal', fn ($q) => $q->whereKeyNot($dipilih))->update(['id_pic_eksternal' => null]);
        Aplikasi::whereKey($dipilih)->update([$kolom => $user->id_user]);
    }

    private function kirimTautan(User $user, bool $akunBaru = false): bool
    {
        try {
            $user->notify(new TautanSandi(Password::createToken($user), $akunBaru));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    private function gagal(string $pesan, string $isian = 'aktif'): never
    {
        throw ValidationException::withMessages([$isian => $pesan]);
    }
}
