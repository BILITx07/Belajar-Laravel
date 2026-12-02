<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Log;

class PotentialAreaAggregator
{
    public static function addFeatures(
        array &$areasByKabupaten,
        array $features,
        string $fallbackKabupaten,
        string $sourceFile
    ): void {
        foreach ($features as $feature) {
            $properties = $feature['properties'] ?? [];
            $area = $properties['Luas_Ha'] ?? null;

            if (!is_array($properties) || !is_numeric($area) || !is_finite((float) $area) || (float) $area < 0) {
                Log::warning('Fitur GeoJSON potensial tidak memiliki Luas_Ha yang valid.', [
                    'file' => $sourceFile,
                ]);
                continue;
            }

            $propertyKabupaten = trim((string) ($properties['KABUPATEN'] ?? ''));
            $kabupaten = self::matchKabupaten($areasByKabupaten, $propertyKabupaten);

            if ($kabupaten === null) {
                $kabupaten = self::matchKabupaten($areasByKabupaten, $fallbackKabupaten);

                if ($propertyKabupaten !== '') {
                    Log::warning('Kabupaten GeoJSON potensial tidak dikenali; menggunakan kabupaten dari nama file.', [
                        'file' => $sourceFile,
                        'kabupaten' => $propertyKabupaten,
                    ]);
                }
            }

            if ($kabupaten === null) {
                Log::warning('Kabupaten GeoJSON potensial tidak dapat dipetakan.', [
                    'file' => $sourceFile,
                    'kabupaten' => $propertyKabupaten ?: $fallbackKabupaten,
                ]);
                continue;
            }

            $areasByKabupaten[$kabupaten] += (float) $area;
        }
    }

    private static function matchKabupaten(array $areasByKabupaten, string $candidate): ?string
    {
        $candidate = trim($candidate);
        if ($candidate === '') {
            return null;
        }

        foreach (array_keys($areasByKabupaten) as $kabupaten) {
            if (strcasecmp($kabupaten, $candidate) === 0) {
                return $kabupaten;
            }
        }

        return null;
    }
}
