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

    public function test_superadmin_sidebar_opens_the_gis_upload_preview(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'superadmin']));
        $precheckUrl = route('admin.kelola-gis', ['open_upload' => 1]);

        $this->get($precheckUrl)
            ->assertOk()
            ->assertSee($precheckUrl, false)
            ->assertSee('Cek File GIS')
            ->assertSee('Sebelum Upload')
            ->assertSee('Sesudah Upload')
            ->assertSee("uploadModal.one('shown.bs.modal'", false);
    }

    public function test_staff_sidebar_does_not_show_the_superadmin_gis_upload_shortcut(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->get(route('admin.staff.precheck'))
            ->assertOk()
            ->assertDontSee(route('admin.kelola-gis', ['open_upload' => 1]), false);

        $this->get(route('admin.kelola-gis', ['open_upload' => 1]))
            ->assertRedirect('/dashboard');
    }
}
