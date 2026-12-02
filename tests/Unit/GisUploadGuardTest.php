<?php

namespace Tests\Unit;

use App\Support\GisUploadGuard;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
use ZipArchive;

class GisUploadGuardTest extends TestCase
{
    public function test_rejects_a_file_that_exceeds_the_configured_upload_limit(): void
    {
        config(['gis.max_upload_size_mb' => 1]);
        $file = UploadedFile::fake()->createWithContent('large.geojson', str_repeat('x', 1024 * 1024 + 1));

        $this->assertStringContainsString('batas maksimum', GisUploadGuard::errorFor($file));
    }

    public function test_rejects_a_zip_that_exceeds_the_expanded_size_limit(): void
    {
        config([
            'gis.max_upload_size_mb' => 1,
            'gis.max_zip_expanded_size_mb' => 1,
        ]);
        $path = tempnam(sys_get_temp_dir(), 'gis-upload-');
        $zip = new ZipArchive();
        $this->assertSame(true, $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE));
        $zip->addFromString('large.geojson', str_repeat('x', 1024 * 1024 + 1));
        $zip->close();

        try {
            $file = new UploadedFile($path, 'large.zip', 'application/zip', null, true);

            $this->assertStringContainsString('isi ZIP', GisUploadGuard::errorFor($file));
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }

    public function test_file_names_cannot_escape_their_storage_directory(): void
    {
        $this->assertSame('irigasi.geojson', GisUploadGuard::safeFileName('..\\..\\irigasi.geojson'));
    }
}
