<?php

namespace App\Contracts;

interface WhatsAppProvider
{
    public function send(array $message, string $idempotencyKey): array;
}
