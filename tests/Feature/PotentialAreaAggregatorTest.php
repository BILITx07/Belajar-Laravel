<?php

namespace Tests\Feature;

use App\Helpers\PotentialAreaAggregator;
use Tests\TestCase;

class PotentialAreaAggregatorTest extends TestCase
{
    public function test_potential_area_uses_the_geojson_luas_ha_property_and_sums_features(): void
    {
        $file = public_path('geojson/Potensial_Kubu_Komplek____Overlap_Hutan_Lindung.json');
        $geoJson = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        $areas = ['Ketapang' => 0.0, 'Kubu Raya' => 0.0, 'Sambas' => 0.0];

        PotentialAreaAggregator::addFeatures(
            $areas,
            $geoJson['features'],
            'Kubu Raya',
            basename($file)
        );

        $this->assertEqualsWithDelta(6532.0955526246, $areas['Kubu Raya'], 0.0000001);
        $this->assertSame(0.0, $areas['Ketapang']);
    }

    public function test_blank_geojson_district_uses_the_district_resolved_from_its_file_name(): void
    {
        $file = public_path('geojson/Potensial_Sungai_Kinjil____OVERLAP.json');
        $geoJson = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        $areas = ['Ketapang' => 0.0, 'Kubu Raya' => 0.0, 'Sambas' => 0.0];

        PotentialAreaAggregator::addFeatures(
            $areas,
            $geoJson['features'],
            'Ketapang',
            basename($file)
        );

        $this->assertEqualsWithDelta(2778.56863941, $areas['Ketapang'], 0.0000001);
    }

    public function test_dashboard_totals_match_all_available_potential_geojson_files(): void
    {
        $files = glob(public_path('geojson/Potensial_*.json'));
        $this->assertNotEmpty($files);

        $areas = ['Ketapang' => 0.0, 'Kubu Raya' => 0.0, 'Sambas' => 0.0];
        foreach ($files as $file) {
            $geoJson = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
            $fallbackKabupaten = str_contains($file, 'Sungai_Kinjil') ? 'Ketapang' : '';

            PotentialAreaAggregator::addFeatures(
                $areas,
                $geoJson['features'],
                $fallbackKabupaten,
                basename($file)
            );
        }

        $this->assertEqualsWithDelta(7812.01863941, $areas['Ketapang'], 0.0000001);
        $this->assertEqualsWithDelta(20211.5065605746, $areas['Kubu Raya'], 0.0000001);
        $this->assertEqualsWithDelta(23858.06829288, $areas['Sambas'], 0.0000001);
    }
}
