<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use LogicException;
use ZipArchive;

class GisUploadGuard
{
    public static function errorFor(UploadedFile $file): ?string
    {
        $maxUploadBytes = self::configuredBytes('gis.max_upload_size_mb');
        if ($file->getSize() > $maxUploadBytes) {
            return 'ukuran file melebihi batas maksimum ' . self::megabytes($maxUploadBytes) . ' MB';
        }

        if (strtolower($file->getClientOriginalExtension()) !== 'zip') {
            return null;
        }

        $zip = new ZipArchive();
        if ($zip->open($file->getRealPath()) !== true) {
            return 'file arsip ZIP tidak dapat dibuka';
        }

        $maxExpandedBytes = self::configuredBytes('gis.max_zip_expanded_size_mb');
        $expandedBytes = 0;

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $entry = $zip->statIndex($index);
            if (!is_array($entry) || !isset($entry['name'], $entry['size'])) {
                $zip->close();
                return 'struktur arsip ZIP tidak valid';
            }

            if (str_ends_with($entry['name'], '/')) {
                continue;
            }

            $entrySize = (int) $entry['size'];
            if ($entrySize < 0 || $expandedBytes > $maxExpandedBytes - $entrySize) {
                $zip->close();
                return 'total isi ZIP melebihi batas maksimum ' . self::megabytes($maxExpandedBytes) . ' MB';
            }

            $expandedBytes += $entrySize;
        }

        $zip->close();

        return null;
    }

    public static function safeFileName(string $name): string
    {
        $basename = basename(str_replace('\\', '/', $name));
        $safeName = preg_replace('/[^\pL\pN ._-]/u', '_', $basename);

        if (!is_string($safeName)) {
            $safeName = preg_replace('/[^A-Za-z0-9 ._-]/', '_', $basename) ?? '';
        }

        $safeName = trim($safeName, " .\t\n\r\0\x0B");

        return $safeName !== '' ? $safeName : 'spatial-data';
    }

    private static function configuredBytes(string $key): int
    {
        $megabytes = (int) config($key);
        if ($megabytes < 1) {
            throw new LogicException("Configuration [{$key}] must be at least 1 MB.");
        }

        return $megabytes * 1024 * 1024;
    }

    private static function megabytes(int $bytes): int
    {
        return (int) ceil($bytes / (1024 * 1024));
    }
}
