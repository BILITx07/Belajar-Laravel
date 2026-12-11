<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicMapAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_the_public_map(): void
    {
        $this->get(route('peta'))
            ->assertOk();
    }

    public function test_public_map_has_a_dir_filter_for_buildings_and_channels(): void
    {
        $this->get(route('peta'))
            ->assertOk()
            ->assertSee('id="filterDirSelect"', false)
            ->assertSee('value="SBK"', false)
            ->assertSee('DIR SARANG BURUNG')
            ->assertSee('value="SBU"', false)
            ->assertSee('DIR SEBANGKAU')
            ->assertSee('DIR KERAWANG KOMPLEK — Kubu Raya');
    }

    public function test_admin_is_redirected_to_dashboard_from_the_public_map(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('peta'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_superadmin_is_redirected_to_dashboard_from_the_public_map(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'superadmin']))
            ->get(route('peta'))
            ->assertRedirect(route('dashboard'));
    }
}
