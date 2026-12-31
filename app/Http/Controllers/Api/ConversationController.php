<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\KirimNotifikasiTiket;
use App\Models\Aplikasi;
use App\Models\Conversation;
use App\Models\Keluhan;
use App\Models\User;
use App\Services\N8nChat;
use App\Services\PengenalAplikasi;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class ConversationController extends Controller
{
    public function applications(PengenalAplikasi $pengenal): JsonResponse
    {
        return response()->json(['applications' => $pengenal->aktif()->map(fn ($application) => [
            'id' => $application->id_aplikasi,
            'name' => $application->aplikasi,
            'full_name' => $application->kepanjangan,
            'aliases' => $application->nama_lain,
        ])->values()]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $hash = $this->hashToken($request);
        abort_unless($user || $hash, 401, 'Masuk atau kirim X-Guest-Token.');

        $conversations = Conversation::query()->when($user, fn (Builder $query) => $query->where('id_user', $user->id_user),
            fn (Builder $query) => $query->whereNull('id_user')->where('guest_token_hash', $hash))
            ->withCount('messages')->latest('updated_at')->paginate(20);

        return response()->json($conversations->through(fn (Conversation $conversation) => $this->data($conversation)));
    }

    public function store(Request $request): JsonResponse
    {
        $user = $this->user($request);
        $guestToken = trim((string) $request->header('X-Guest-Token'));
        if (! $user && $guestToken === '') {
            $guestToken = Str::random(64);
        }

        $conversation = Conversation::create([
            'id_user' => $user?->id_user,
            'session_id' => (string) Str::uuid(),
            'guest_token_hash' => $user ? null : hash('sha256', $guestToken),
            'data' => ['tahap' => 'aplikasi'],
        ]);

        return response()->json([
            'conversation' => $this->data($conversation),
            ...(! $user ? ['guest_token' => $guestToken] : []),
        ], 201);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->pastikanPemilik($request, $conversation);

        return response()->json(['conversation' => $this->data($conversation->load('messages'))]);
    }

    public function message(Request $request, Conversation $conversation, N8nChat $n8n): JsonResponse
    {
        $this->pastikanPemilik($request, $conversation);
        $data = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'client_key' => ['required', 'string', 'min:8', 'max:64'],
        ]);
        abort_if($conversation->id_keluhan, 409, 'Percakapan ini sudah menjadi tiket.');

        $message = $conversation->messages()->firstOrCreate(
            ['client_key' => $data['client_key']],
            ['role' => 'user', 'content' => trim($data['message'])],
        );
        $existingReply = $conversation->messages()->where('role', 'assistant')
            ->where('metadata->in_reply_to', $data['client_key'])->first();
        if ($existingReply) {
            return response()->json([
                'reply' => $existingReply->content,
                'action' => $existingReply->metadata['action'] ?? null,
                'ticket' => $conversation->isian('ticket'),
                'conversation' => $this->data($conversation->fresh('messages')),
            ]);
        }

        try {
            $result = $n8n->balas($conversation->fresh());
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => 'Pesan tersimpan, tetapi asisten belum dapat membalas. Coba kirim ulang.',
                'conversation' => $this->data($conversation->fresh('messages')),
            ], 503);
        }

        $ticket = $result['ticket'] ?? null;
        if (is_array($ticket) && $ticket['id_aplikasi'] !== null && ! Aplikasi::aktif()->whereKey($ticket['id_aplikasi'])->exists()) {
            $ticket['id_aplikasi'] = null;
        }
        $conversation->isi(['n8n_action' => $result['action'], 'ticket' => $ticket]);
        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $result['reply'],
            'metadata' => ['action' => $result['action'], 'in_reply_to' => $message->client_key],
        ]);

        return response()->json([
            'reply' => $result['reply'],
            'action' => $result['action'],
            'ticket' => $ticket,
            'conversation' => $this->data($conversation->fresh('messages')),
        ]);
    }

    public function confirm(Request $request, Conversation $conversation): JsonResponse
    {
        $this->pastikanPemilik($request, $conversation);
        $user = $this->user($request);
        $created = false;
        $keluhan = DB::transaction(function () use ($conversation, $user, &$created): Keluhan {
            $locked = Conversation::query()->lockForUpdate()->findOrFail($conversation->id);
            if ($locked->id_keluhan) {
                return Keluhan::findOrFail($locked->id_keluhan);
            }

            $ticket = $locked->isian('ticket');
            abort_unless(is_array($ticket)
                && ($locked->isian('n8n_action') === 'confirm' || $locked->isian('n8n_action') === 'create_ticket'), 422, 'AI belum meminta konfirmasi tiket.');
            abort_unless(is_numeric($ticket['id_aplikasi'] ?? null)
                && filled($ticket['permasalahan'] ?? null)
                && filled($ticket['keluhan'] ?? null), 422, 'Data tiket belum lengkap.');

            $aplikasi = Aplikasi::aktif()->findOrFail($ticket['id_aplikasi']);
            $keluhan = Keluhan::create([
                'id_user' => $user?->id_user,
                'nama_pelapor' => $user?->nama ?? (filled($ticket['nama_pelapor'] ?? null) ? $ticket['nama_pelapor'] : 'Tamu'),
                'id_aplikasi' => $aplikasi->id_aplikasi,
                'kategori' => is_string($ticket['kategori'] ?? null) ? $ticket['kategori'] : null,
                'permasalahan' => $ticket['permasalahan'],
                'keluhan' => $ticket['keluhan'],
                'tanggal_keluhan' => now(),
            ]);
            if (! $user) {
                $keluhan->forceFill(['guest_token_hash' => $locked->guest_token_hash])->save();
            }
            $created = true;
            $locked->forceFill(['id_keluhan' => $keluhan->id_keluhan, 'title' => $keluhan->permasalahan])->save();
            $locked->isi(['tahap' => 'terkirim']);

            return $keluhan;
        });
        if ($created) {
            KirimNotifikasiTiket::dispatch($keluhan->id_keluhan)->afterCommit();
        }

        return response()->json(['ticket' => ['id' => $keluhan->id_keluhan, 'nomor' => $keluhan->nomor, 'status' => $keluhan->status->kunci()]], $created ? 201 : 200);
    }

    private function pastikanPemilik(Request $request, Conversation $conversation): void
    {
        $user = $this->user($request);
        if ($user && $conversation->id_user === $user->id_user) {
            return;
        }

        $hash = $this->hashToken($request);
        abort_unless($hash && $conversation->id_user === null && hash_equals((string) $conversation->guest_token_hash, $hash), 404);
    }

    private function hashToken(Request $request): ?string
    {
        $token = trim((string) $request->header('X-Guest-Token'));

        return $token === '' ? null : hash('sha256', $token);
    }

    private function user(Request $request): ?User
    {
        $user = Auth::guard('sanctum')->user();
        abort_if($user && ! $user->aktif, 401, 'Akun ini dinonaktifkan.');
        abort_if($user && $user->role !== User::PELAPOR, 403, 'Chat laporan hanya tersedia untuk user.');

        return $user;
    }

    private function data(Conversation $conversation): array
    {
        return [
            'id' => $conversation->id,
            'session_id' => $conversation->session_id,
            'stage' => $conversation->isian('tahap'),
            'ticket' => $conversation->isian('ticket'),
            'ticket_id' => $conversation->id_keluhan,
            'messages' => $conversation->relationLoaded('messages') ? $conversation->messages->map(fn ($message) => [
                'id' => $message->id,
                'role' => $message->role,
                'content' => $message->content,
                'created_at' => $message->created_at,
            ])->values() : [],
        ];
    }
}
