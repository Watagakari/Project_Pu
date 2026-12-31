<?php

namespace App\Services;

use App\Models\Conversation;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class N8nChat
{
    public function balas(Conversation $conversation): array
    {
        $url = config('services.n8n.chat_webhook_url') ?: rtrim((string) config('services.n8n.webhook_url'), '/').'/chat';
        abort_if(! filled($url), 503, 'Layanan asisten belum dikonfigurasi.');
        abort_if(! filled(config('services.n8n.api_key')), 503, 'Token layanan n8n belum dikonfigurasi.');

        $response = Http::acceptJson()
            ->withToken(config('services.n8n.api_key'))
            ->timeout((int) config('services.n8n.chat_timeout', 30))
            ->post($url, [
                'session_id' => $conversation->session_id,
                'is_guest' => $conversation->id_user === null,
                'data' => $conversation->data ?? [],
                'applications' => app(PengenalAplikasi::class)->aktif()->map(fn ($a) => [
                    'id' => $a->id_aplikasi,
                    'name' => $a->aplikasi,
                    'full_name' => $a->kepanjangan,
                    'aliases' => $a->nama_lain,
                ])->values(),
                'messages' => $conversation->messages()->reorder('id')->get()->map(fn ($message) => [
                    'role' => $message->role,
                    'content' => $message->content,
                ])->values(),
            ]);
        $response->throw();
        $result = $response->json();

        if (! is_array($result) || ! is_string($result['reply'] ?? null) || ! in_array($result['action'] ?? null, ['ask', 'require_login', 'confirm', 'create_ticket'], true)) {
            throw new RuntimeException('Jawaban n8n tidak sesuai format kontrak chat.');
        }

        $ticket = $result['ticket'] ?? null;
        if (is_array($ticket)) {
            $category = $ticket['kategori'] ?? null;
            $result['ticket'] = [
                'id_aplikasi' => is_numeric($ticket['id_aplikasi'] ?? null) ? (int) $ticket['id_aplikasi'] : null,
                'nama_pelapor' => is_string($ticket['nama_pelapor'] ?? null) ? Str::limit(trim($ticket['nama_pelapor']), 100, '') : null,
                'kategori' => is_string($category) && in_array($category, ['Bug', 'Akses/Login', 'Performa', 'Permintaan Fitur', 'Lainnya'], true) ? $category : null,
                'permasalahan' => is_string($ticket['permasalahan'] ?? null) ? Str::limit(trim($ticket['permasalahan']), 150, '') : null,
                'keluhan' => is_string($ticket['keluhan'] ?? null) ? Str::limit(trim($ticket['keluhan']), 5000, '') : null,
            ];
        }
        $result['reply'] = Str::limit(trim($result['reply']), 1000, '');

        return $result;
    }
}
