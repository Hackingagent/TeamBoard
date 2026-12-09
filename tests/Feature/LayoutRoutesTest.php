<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_teamboard_layout_routes_render_successfully(): void
    {
        $this->seed();

        $routes = [
            '/',
            '/login',
            '/first-signin',
            '/register',
            '/profile',
            '/directory',
            '/directory/1',
            '/departments',
            '/departments/1',
            '/announcements',
            '/announcements/create',
            '/announcements/1',
            '/announcements/1/edit',
            '/documents',
            '/documents/create',
            '/documents/1',
            '/documents/1/edit',
            '/activity-logs',
            '/api/v1/health',
            '/api/v1/departments',
            '/api/v1/directory',
            '/api/v1/announcements',
        ];

        foreach ($routes as $uri) {
            $this->get($uri)->assertOk();
        }
    }
}
