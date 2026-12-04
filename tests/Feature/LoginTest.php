<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.recaptcha.secret_key' => '']);
    }

    public function test_login_form_accepts_username_or_email(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Username atau Email')
            ->assertSee('name="identity"', false);
    }

    public function test_user_can_log_in_with_email(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@example.com',
            'username' => 'staffuser',
            'password' => Hash::make('password123'),
        ]);

        $this->post('/login', [
            'identity' => 'staff@example.com',
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_log_in_with_case_insensitive_username(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@example.com',
            'username' => 'staffuser',
            'password' => Hash::make('password123'),
        ]);

        $this->post('/login', [
            'identity' => 'STAFFUSER',
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_log_in_with_unique_name_when_username_is_not_set(): void
    {
        $user = User::factory()->create([
            'name' => 'Admin',
            'username' => null,
            'password' => Hash::make('password123'),
        ]);

        $this->post('/login', [
            'identity' => 'ADMIN',
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_log_in_with_unique_email_prefix_when_username_is_not_set(): void
    {
        $user = User::factory()->create([
            'name' => 'Staff Admin',
            'email' => 'staff@example.com',
            'username' => null,
            'password' => Hash::make('password123'),
        ]);

        $this->post('/login', [
            'identity' => 'STAFF',
            'password' => 'password123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_ends_the_session_and_redirects_to_login(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->post('/logout')
            ->assertRedirect('/login')
            ->assertSessionHas('status');

        $this->assertGuest();
    }
}
