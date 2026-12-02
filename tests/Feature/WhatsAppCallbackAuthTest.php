<?php

namespace Tests\Feature;

use App\Http\Middleware\AuthenticateWhatsAppService;
use Illuminate\Http\Request;
use Tests\TestCase;

class WhatsAppCallbackAuthTest extends TestCase
{
    public function test_callbacks_reject_missing_and_incorrect_credentials(): void
    {
        config(['services.whatsapp.api_key' => 'callback-test-secret']);
        foreach ([null, '', 'incorrect', 'callback-test-secreu'] as $key) {
            $request = Request::create('/api/send-webhook/device_1', 'POST');
            if ($key !== null) {
                $request->headers->set('X-WA-API-Key', $key);
            }
            $response = (new AuthenticateWhatsAppService)->handle($request, fn () => response()->json(['ok' => true]));
            $this->assertSame(401, $response->getStatusCode());
        }
    }

    public function test_callbacks_fail_closed_when_authentication_is_unconfigured(): void
    {
        config(['services.whatsapp.api_key' => '']);
        $response = (new AuthenticateWhatsAppService)->handle(Request::create('/'), fn () => response()->json(['ok' => true]));
        $this->assertSame(503, $response->getStatusCode());
    }

    public function test_authenticated_callbacks_can_continue(): void
    {
        config(['services.whatsapp.api_key' => 'callback-test-secret']);
        $request = Request::create('/api/set-device-status/device_1/1', 'POST');
        $request->headers->set('X-WA-API-Key', 'callback-test-secret');
        $response = (new AuthenticateWhatsAppService)->handle($request, fn () => response()->json(['ok' => true]));
        $this->assertSame(200, $response->getStatusCode());
    }

    public function test_callback_routes_apply_service_authentication(): void
    {
        foreach (['api/set-device-status/device_1/1', 'api/send-webhook/device_1'] as $uri) {
            $route = app('router')->getRoutes()->match(Request::create($uri, 'POST'));
            $this->assertContains(AuthenticateWhatsAppService::class, $route->gatherMiddleware());
        }
    }
}
