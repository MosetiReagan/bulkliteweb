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
}
