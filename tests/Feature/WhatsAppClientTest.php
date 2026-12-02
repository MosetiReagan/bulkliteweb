<?php

namespace Tests\Feature;

use App\Services\WhatsAppClient;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class WhatsAppClientTest extends TestCase
{
    public function test_it_authenticates_outgoing_service_requests(): void
    {
        config(['services.whatsapp.api_key' => 'test-service-secret']);
        Http::fake(['*' => Http::response(['success' => true])]);

        WhatsAppClient::request()->post('http://127.0.0.1:8000/sessions/add', ['id' => 'device_1']);

        Http::assertSent(fn ($request) => $request->hasHeader('X-WA-API-Key', 'test-service-secret'));
    }

    public function test_it_refuses_an_unconfigured_credential(): void
    {
        config(['services.whatsapp.api_key' => '']);
        Http::fake();
        $this->expectException(RuntimeException::class);
        WhatsAppClient::request();
    }
}
