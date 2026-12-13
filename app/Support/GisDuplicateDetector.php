<?php

namespace App\Support;

use Illuminate\Support\Facades\File;

class GisDuplicateDetector
{
    public static function geoJsonHash(string $content): ?string
    {
        if (str_starts_with($content, "\xEF\xBB\xBF")) {
            $content = substr($content, 3);
        } elseif (str_starts_with($content, "\xFF\xFE")) {
            $content = mb_convert_encoding(substr($content, 2), 'UTF-8', 'UTF-16LE');
        } elseif (str_starts_with($content, "\xFE\xFF")) {
            $content = mb_convert_encoding(substr($content, 2), 'UTF-8', 'UTF-16BE');
        }

        $decoded = json_decode(trim($content));
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        $canonical = json_encode(
            self::canonicalize($decoded),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION
        );

        return $canonical === false ? null : hash('sha256', $canonical);
    }

    public static function hashesInDirectory(string $directory): array
    {
        $hashes = [];
        if (!File::isDirectory($directory)) {
            return $hashes;
        }

        foreach (File::files($directory) as $file) {
            if (!in_array(strtolower($file->getExtension()), ['json', 'geojson'], true)) {
                continue;
            }

            $hash = self::geoJsonHash(File::get($file->getPathname()));
            if ($hash !== null) {
                $hashes[$hash] = true;
            }
        }

        return $hashes;
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (is_object($value)) {
            $properties = get_object_vars($value);
            ksort($properties, SORT_STRING);
            foreach ($properties as $key => $property) {
                $properties[$key] = self::canonicalize($property);
            }

            return (object) $properties;
        }

        if (is_array($value)) {
            return array_map([self::class, 'canonicalize'], $value);
        }

        return $value;
    }
}
