<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_and_authenticated_user_sees_dashboard(): void
    {
        $this->seed();

        $this->get('/')->assertRedirect(route('login'));

        $admin = User::where('username', 'TB-NT001')->firstOrFail();
        $admin->update(['must_set_password' => false]);

        $this->actingAs($admin)
            ->get('/')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }
}
