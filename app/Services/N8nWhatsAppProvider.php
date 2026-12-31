<?php

namespace App\Services;

use App\Contracts\WhatsAppProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class N8nWhatsAppProvider implements WhatsAppProvider
{
    public function send(array $message, string $idempotencyKey): array
    {
        $url = config('services.n8n.ticket_created_webhook_url') ?: rtrim((string) config('services.n8n.webhook_url'), '/').'/ticket-created';
        abort_if(! filled($url), 503, 'Webhook notifikasi WhatsApp belum dikonfigurasi.');
        abort_if(! filled(config('services.n8n.api_key')), 503, 'Token layanan n8n belum dikonfigurasi.');

        $response = Http::acceptJson()
            ->withToken(config('services.n8n.api_key'))
            ->withHeaders(['Idempotency-Key' => $idempotencyKey])
            ->timeout((int) config('services.n8n.timeout', 60))
            ->post($url, $message)
            ->throw();

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Webhook WhatsApp mengembalikan respons yang tidak valid.');
        }

        return $result;
    }
}
