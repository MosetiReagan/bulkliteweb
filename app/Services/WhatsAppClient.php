<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class WhatsAppClient
{
    public static function request(): PendingRequest
    {
        $key = config('services.whatsapp.api_key');
        if (!is_string($key) || trim($key) === '') {
            throw new RuntimeException('WhatsApp API authentication is not configured.');
        }

        return Http::withHeaders(['X-WA-API-Key' => $key])->withOptions(['allow_redirects' => false])->timeout(30);
    }
}
