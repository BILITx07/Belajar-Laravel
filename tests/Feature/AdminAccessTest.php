<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
    }

    public function test_guest_is_redirected_to_login_from_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_redirects_to_login_when_debug_mode_is_enabled(): void
    {
        config(['app.debug' => true]);

        $this->get(route('admin.dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_guest_is_redirected_to_login_from_superadmin_user_management(): void
    {
        $this->get(route('users.index'))
            ->assertRedirect(route('login'));
    }

    public function test_error_details_are_not_rendered_when_debug_is_disabled(): void
    {
        config(['app.debug' => false]);

        Route::get('/__tests/error-disclosure', static function () {
            throw new \RuntimeException('private exception detail');
        });

        $this->get('/__tests/error-disclosure')
            ->assertStatus(500)
            ->assertDontSee('private exception detail');
    }
}
