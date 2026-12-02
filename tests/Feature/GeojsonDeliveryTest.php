<?php

namespace Tests\Feature;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class GeojsonDeliveryTest extends TestCase
{
    public function test_geojson_file_is_served_from_the_laravel_public_directory(): void
    {
        $response = $this->get('/geojson-data/Baku_DIR_SEBANGKAU.json');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/geo+json');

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
}
