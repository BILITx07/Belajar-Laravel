<?php

namespace Tests\Feature;

use App\Models\FileSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FileSubmissionUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_ajax_upload_returns_to_submission_page_with_success_message(): void
    {
        $activityLogPath = storage_path('app/activity_logs.json');
        $hadActivityLog = File::exists($activityLogPath);
        $originalActivityLog = $hadActivityLog ? File::get($activityLogPath) : null;
        $storedName = null;
        Storage::fake('local');

        try {
            $user = User::factory()->create(['role' => 'admin']);
            $superadmin = User::factory()->create(['role' => 'superadmin']);
            $response = $this->actingAs($user)->post(route('admin.submissions.store'), [
                'file_geojson' => UploadedFile::fake()->createWithContent(
                    'sample.geojson',
                    '{"type":"FeatureCollection","features":[]}'
                ),
                'kategori' => 'auto',
            ], [
                'Accept' => 'application/json',
                'X-Requested-With' => 'XMLHttpRequest',
            ]);

            $response->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('pending', true);

            $submission = FileSubmission::query()->sole();
            $storedName = $submission->stored_name;

            $this->assertSame('pending', $submission->status);
            Storage::disk('local')->assertExists('pending/' . $storedName);
            $this->assertDatabaseHas('notifications', [
                'user_id' => $superadmin->id,
                'submission_id' => $submission->id,
                'type' => 'new_upload',
            ]);

            $this->get(route('admin.submissions.index'))
                ->assertOk()
                ->assertSee('1 file berhasil dikirim dan menunggu verifikasi Superadmin.');
        } finally {
            if ($storedName) {
                Storage::disk('local')->delete('pending/' . $storedName);
            }

            if ($hadActivityLog) {
                File::put($activityLogPath, $originalActivityLog);
            } elseif (File::exists($activityLogPath)) {
                File::delete($activityLogPath);
            }
        }
    }
}
