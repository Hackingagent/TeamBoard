<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_teamboard_layout_routes_render_successfully_for_authorized_admin(): void
    {
        $this->seed();

        // Public guest routes (self-registration is disabled)
        foreach (['/login', '/first-signin', '/api/v1/health'] as $uri) {
            $this->get($uri)->assertOk();
        }
        $this->get('/register')->assertNotFound();

        $admin = User::where('username', 'TB-NT001')->firstOrFail();
        $admin->update(['must_set_password' => false]);

        $protectedRoutes = [
            '/',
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
            '/api/v1/departments',
            '/api/v1/directory',
            '/api/v1/announcements',
        ];

        foreach ($protectedRoutes as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }
    }
}
