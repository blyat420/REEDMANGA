<?php

namespace Tests\Unit;

use App\Models\Chapter;
use App\Support\ImageStore;
use App\Support\UploadLimits;
use PHPUnit\Framework\TestCase;

class SupportTest extends TestCase
{
    public function test_image_store_only_manages_its_own_folders(): void
    {
        $this->assertTrue(ImageStore::isManaged('manga/1/cover/a.jpg'));
        $this->assertTrue(ImageStore::isManaged('avatars/3/b.png'));
        $this->assertTrue(ImageStore::isManaged('site/logo.webp'));
        foreach (['../.env', 'manga/../../.env', '/etc/passwd', 'C:\\Windows\\win.ini', 'c:/x', 'storage/app/x', '', 'mangas/x'] as $bad) {
            $this->assertFalse(ImageStore::isManaged($bad), $bad);
        }
    }

    public function test_upload_limit_parsing(): void
    {
        $this->assertSame(2 * 1024 * 1024, UploadLimits::bytes('2M'));
        $this->assertSame(512 * 1024, UploadLimits::bytes('512k'));
        $this->assertSame(1024 ** 3, UploadLimits::bytes('1G'));
        $this->assertSame(PHP_INT_MAX, UploadLimits::bytes('-1'));
    }

    public function test_chapter_number_formatting(): void
    {
        $this->assertSame('12', Chapter::formatNumber('12.00'));
        $this->assertSame('12.5', Chapter::formatNumber('12.50'));
        $this->assertSame('0.25', Chapter::formatNumber(0.25));
    }
}
