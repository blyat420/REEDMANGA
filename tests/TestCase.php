<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Never write to the real storage/app/public: seeders copy banner images and the
        // upload tests store files, and both must land on a throwaway disk.
        Storage::fake('public');
    }

    /**
     * A real image from tests/Fixtures/images as an upload. Real files are used instead of
     * UploadedFile::fake()->image() because that needs the GD extension, which XAMPP and
     * many shared hosts don't enable. The fixtures are generated test patterns, not artwork.
     */
    protected function fixtureUpload(string $file, ?string $clientName = null): UploadedFile
    {
        $source = __DIR__.'/Fixtures/images/'.$file;
        $tmp = tempnam(sys_get_temp_dir(), 'reed');
        copy($source, $tmp);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: 'application/octet-stream';

        return new UploadedFile($tmp, $clientName ?? $file, $mime, null, true);
    }
}
