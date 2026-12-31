<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'n8n' => [
        'webhook_url' => env('N8N_WEBHOOK_URL'),
        'chat_webhook_url' => env('N8N_CHAT_WEBHOOK_URL'),
        'ticket_created_webhook_url' => env('N8N_TICKET_CREATED_WEBHOOK_URL'),
        'api_key' => env('N8N_API_KEY'),
        'service_token' => env('N8N_SERVICE_TOKEN'),
        'webhook_secret' => env('N8N_WEBHOOK_SECRET'),
        'timeout' => env('N8N_TIMEOUT', 60),
        'chat_timeout' => env('N8N_CHAT_TIMEOUT', 30),
    ],

    /*
     * Asisten chat. Penyedia apa pun yang mendukung format "chat completions" OpenAI bisa dipakai.
     * Jika AI_MODEL kosong, chat memakai pertanyaan terstruktur tanpa AI.
     */
    'ai' => [
        'base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1'),
        'key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL'),
        'timeout' => (int) env('AI_TIMEOUT', 25),
    ],

];
