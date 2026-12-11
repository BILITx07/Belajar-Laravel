<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class GeojsonDeliveryTest extends TestCase
{
    public function test_geojson_file_is_served_from_the_laravel_public_directory(): void
    {
        $response = $this->get('/geojson-data/Baku_DIR_SEBANGKAU.json');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/json');

        $this->assertInstanceOf(BinaryFileResponse::class, $response->baseResponse);
        $this->assertSame(
            realpath(public_path('geojson/Baku_DIR_SEBANGKAU.json')),
            $response->baseResponse->getFile()->getRealPath()
        );
    }

    public function test_geojson_endpoint_rejects_missing_files_and_other_extensions(): void
    {
        $this->get('/geojson-data/missing.json')->assertNotFound();
        $this->get('/geojson-data/not-a-map.txt')->assertNotFound();
    }

    public function test_every_building_and_channel_feature_has_dir_attributes(): void
    {
        $dirNames = [
            'KK' => 'DIR KUBU KOMPLEK',
            'KRW' => 'DIR KERAWANG KOMPLEK',
            'PGI' => 'DIR PEMATANG GADUNG I',
            'PGII' => 'DIR PEMATANG GADUNG II',
            'PMK' => 'DIR PEMANGKAT KOMPLEK',
            'PPK' => 'DIR PIMPINAN KOMPLEK',
            'SBB' => 'DIR SEBUBUS',
            'SBK' => 'DIR SARANG BURUNG',
            'SBU' => 'DIR SEBANGKAU',
            'SBW' => 'DIR SEBAWI',
            'SKJ' => 'DIR SUNGAI KINJIL',
            'SLK' => 'DIR SELAKAU KOMPLEK',
            'SML' => 'DIR SEMELAGI KOMPLEK',
            'TB' => 'DIR TELUK BAYUR',
        ];
        $files = array_filter(File::files(public_path('geojson')), function ($file) {
            return preg_match('/^(Bangunan|Saluran)_/i', $file->getFilename()) === 1
                && in_array(strtolower($file->getExtension()), ['json', 'geojson'], true);
        });

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $data = json_decode(File::get($file->getPathname()), true, 512, JSON_THROW_ON_ERROR);
            $fileCode = strtoupper(explode('_', pathinfo($file->getFilename(), PATHINFO_FILENAME))[1]);
            $expectedCode = $fileCode === 'SAMALAGI' ? 'SML' : $fileCode;

            $this->assertNotEmpty($data['features'], $file->getFilename());
            $this->assertArrayHasKey($expectedCode, $dirNames, $file->getFilename());

            foreach ($data['features'] as $feature) {
                $this->assertSame($expectedCode, $feature['properties']['ID_DIR'] ?? null, $file->getFilename());
                $this->assertSame($dirNames[$expectedCode], $feature['properties']['NOMENKLATUR'] ?? null, $file->getFilename());
            }
        }
    }
}
