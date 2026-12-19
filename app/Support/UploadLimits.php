<?php

namespace App\Support;

/**
 * Effective upload limits: REED's own config, capped by what this PHP
 * installation will actually accept (php.ini). PHP silently drops files
 * beyond max_file_uploads, so the uploader batches requests to stay inside it.
 */
class UploadLimits
{
    public static function bytes(string|false $iniValue): int
    {
        $v = trim((string) $iniValue);
        if ($v === '' || $v === '-1' || $v === '0') {
            return PHP_INT_MAX;
        }
        $unit = strtolower(substr($v, -1));
        $n = (float) $v;

        return (int) match ($unit) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    /** Largest single file in KB that both REED and PHP accept. */
    public static function perFileKb(int $configKb): int
    {
        return (int) min($configKb, floor(self::bytes(ini_get('upload_max_filesize')) / 1024));
    }

    /** Files per request: REED's limit, capped by PHP's max_file_uploads. */
    public static function filesPerRequest(): int
    {
        $php = (int) ini_get('max_file_uploads');

        return max(1, min((int) config('reed.uploads.pages_per_upload'), $php > 0 ? $php : PHP_INT_MAX));
    }

    /** Total request body PHP accepts, minus a margin for the other form fields. */
    public static function postMaxBytes(): int
    {
        $post = self::bytes(ini_get('post_max_size'));

        return $post === PHP_INT_MAX ? $post : max(1024 * 1024, $post - 256 * 1024);
    }
}
