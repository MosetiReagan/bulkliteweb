<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class AuthenticateWhatsAppService
{
    public function handle(Request $request, Closure $next)
    {
        $expected = config('services.whatsapp.api_key');
        if (!is_string($expected) || trim($expected) === '') {
            return response()->json(['message' => 'WhatsApp callback authentication is not configured.'], 503);
        }

        $provided = $request->header('X-WA-API-Key');
        if (!is_string($provided) || !hash_equals($expected, $provided)) {
            return response()->json(['message' => 'WhatsApp callback authentication required.'], 401);
        }

        return $next($request);
    }
}
