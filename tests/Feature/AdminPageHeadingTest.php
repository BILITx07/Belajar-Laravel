<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPageHeadingTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_pages_render_the_shared_heading_card(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach ([
            'admin.submissions.index' => 'Upload & Status Pengajuan File',
            'admin.staff.precheck' => 'Cek & Uji File GIS (Pre-Check)',
            'admin.staff.active-files' => 'Data Spasial Aktif (Hanya Lihat)',
            'admin.staff.activities' => 'Riwayat Aktivitas Saya',
            'admin.preview-peta' => 'Peta Spasial Daerah Irigasi',
        ] as $routeName => $title) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee('<section class="admin-page-heading"', false)
                ->assertSee($title);
        }
    }

    public function test_superadmin_submission_page_keeps_its_verification_heading_and_action(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'superadmin']));

        $this->get(route('admin.submissions.index'))
            ->assertOk()
            ->assertSee('<section class="admin-page-heading"', false)
            ->assertSee('Verifikasi Upload File')
            ->assertSee('Panel Review');
    }

    public function test_superadmin_sidebar_opens_a_dedicated_gis_precheck_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'superadmin']));
        $precheckUrl = route('admin.superadmin.precheck');

        $this->get($precheckUrl)
            ->assertOk()
            ->assertSee($precheckUrl, false)
            ->assertSee('Cek &amp; Uji File GIS (Pre-Check)', false)
            ->assertSee('Sebelum Upload')
            ->assertSee('Sesudah Upload')
            ->assertSee(route('admin.upload'), false)
            ->assertSee(asset('js/admin-superadmin-gis-precheck.js'), false)
            ->assertSee('Unggah Langsung ke Data Aktif');
    }

    public function test_staff_sidebar_does_not_show_or_access_superadmin_gis_precheck(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.staff.precheck'))
            ->assertOk()
            ->assertDontSee(route('admin.superadmin.precheck'), false);

        $this->get(route('admin.superadmin.precheck'))
            ->assertRedirect('/dashboard');
    }
}
