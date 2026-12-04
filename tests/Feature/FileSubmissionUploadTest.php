<?php

namespace Tests\Feature;

use App\Models\FileSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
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

        try {
            $user = User::factory()->create(['role' => 'admin']);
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
            $this->assertFileExists(storage_path('app/pending/' . $storedName));

            $this->get(route('admin.submissions.index'))
                ->assertOk()
                ->assertSee('1 file berhasil dikirim dan menunggu verifikasi Superadmin.');
        } finally {
            if ($storedName && File::exists(storage_path('app/pending/' . $storedName))) {
                File::delete(storage_path('app/pending/' . $storedName));
            }

            if ($hadActivityLog) {
                File::put($activityLogPath, $originalActivityLog);
            } elseif (File::exists($activityLogPath)) {
                File::delete($activityLogPath);
            }
        }
    }
}
