<?php

namespace Tests\Feature;

use Tests\TestCase;

class LayoutRoutesTest extends TestCase
{
    public function test_all_teamboard_layout_routes_render_successfully(): void
    {
        $routes = [
            '/',
            '/login',
            '/register',
            '/profile',
            '/directory',
            '/directory/1',
            '/announcements',
            '/announcements/create',
            '/announcements/1',
            '/announcements/1/edit',
            '/documents',
            '/documents/create',
            '/documents/1',
            '/documents/1/edit',
            '/departments',
            '/departments/1',
        ];

        foreach ($routes as $uri) {
            $this->get($uri)->assertOk();
        }
    }
}

