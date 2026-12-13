<?php

namespace Tests\Feature;

use App\Models\FileSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class GisUploadDeduplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_upload_skips_geojson_with_existing_content(): void
    {
        $existingContent = '{"type":"FeatureCollection","name":"duplicate-test","features":[]}';
        $duplicateContent = "{\n  \"features\": [], \"name\": \"duplicate-test\", \"type\": \"FeatureCollection\"\n}";

        $this->withActiveGeoJson($existingContent, function () use ($duplicateContent): void {
            $superadmin = User::factory()->create(['role' => 'superadmin']);
            $response = $this->actingAs($superadmin)->postJson(route('admin.upload'), [
                'file_geojson' => [
                    UploadedFile::fake()->createWithContent('copy.geojson', $duplicateContent),
                ],
                'kategori' => 'auto',
            ]);

            $response->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonCount(0, 'uploaded')
                ->assertJsonCount(1, 'skipped')
                ->assertJsonPath('message', 'Tidak ada file baru untuk ditambahkan. 1 file duplikat dilewati.');
        });
    }

    public function test_superadmin_upload_preserves_existing_file_when_new_content_has_same_name(): void
    {
        $directory = public_path('geojson');
        File::ensureDirectoryExists($directory);
        $baseName = 'dedupe-name-' . Str::uuid();
        $existingPath = $directory . DIRECTORY_SEPARATOR . $baseName . '.geojson';
        $newPath = $directory . DIRECTORY_SEPARATOR . $baseName . '_2.geojson';
        $existingContent = '{"type":"FeatureCollection","name":"before","features":[]}';
        $newContent = '{"type":"FeatureCollection","name":"after","features":[]}';
        $activityLogPath = storage_path('app/activity_logs.json');
        $hadActivityLog = File::exists($activityLogPath);
        $originalActivityLog = $hadActivityLog ? File::get($activityLogPath) : null;

        File::put($existingPath, $existingContent);

        try {
            $superadmin = User::factory()->create(['role' => 'superadmin']);
            $response = $this->actingAs($superadmin)->postJson(route('admin.upload'), [
                'file_geojson' => [
                    UploadedFile::fake()->createWithContent($baseName . '.geojson', $newContent),
                ],
                'kategori' => 'auto',
            ]);

            $response->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('uploaded.0', $baseName . '_2.geojson');

            $this->assertSame($existingContent, File::get($existingPath));
            $this->assertSame($newContent, File::get($newPath));
        } finally {
            File::delete([$existingPath, $newPath]);
            if ($hadActivityLog) {
                File::put($activityLogPath, $originalActivityLog);
            } elseif (File::exists($activityLogPath)) {
                File::delete($activityLogPath);
            }
        }
    }

    public function test_staff_submission_skips_geojson_already_active_on_the_map(): void
    {
        $content = '{"type":"FeatureCollection","name":"active-layer-test","features":[]}';
        Storage::fake('local');

        $this->withActiveGeoJson($content, function () use ($content): void {
            $staff = User::factory()->create(['role' => 'admin']);
            $response = $this->actingAs($staff)->postJson(route('admin.submissions.store'), [
                'file_geojson' => UploadedFile::fake()->createWithContent('active-layer.geojson', $content),
                'kategori' => 'auto',
            ]);

            $response->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('pending', true)
                ->assertJsonCount(0, 'submitted')
                ->assertJsonCount(1, 'skipped');

            $this->assertSame(0, FileSubmission::query()->count());
        });
    }

    private function withActiveGeoJson(string $content, callable $callback): mixed
    {
        $directory = public_path('geojson');
        File::ensureDirectoryExists($directory);

        $path = $directory . DIRECTORY_SEPARATOR . 'dedupe-test-' . Str::uuid() . '.geojson';
        File::put($path, $content);

        try {
            return $callback();
        } finally {
            File::delete($path);
        }
    }
}
