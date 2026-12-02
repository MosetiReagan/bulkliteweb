<?php

namespace Tests\Feature;

use Tests\TestCase;

class RouteSafetyTest extends TestCase
{
    public function test_debug_schema_mutation_route_is_not_registered(): void
    {
        foreach (app('router')->getRoutes() as $route) {
            $this->assertNotSame('test', $route->uri());
        }
    }
    public function test_every_cron_route_requires_service_authentication(): void
    {
        $count = 0;
        foreach (app('router')->getRoutes() as $route) {
            if (str_starts_with($route->uri(), 'cron/')) {
                $count++;
                $this->assertContains(\App\Http\Middleware\AuthenticateWhatsAppService::class, $route->gatherMiddleware());
            }
        }
        $this->assertSame(4, $count);
    }
}
