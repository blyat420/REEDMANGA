<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Central place for storing and deleting uploaded images on the "public" disk.
 *
 * - File names are generated (UUID); the user-supplied name is never used as a path.
 * - The extension is derived from the detected MIME type, not from the client.
 * - Deletion only touches paths inside the folders REED owns, so a crafted path
 *   stored in the database can never remove anything outside them.
 */
class ImageStore
{
    private const ALLOWED_ROOTS = ['manga/', 'avatars/', 'site/'];

    private const EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /** Validation rules shared by every image field. */
    public static function rules(int $maxKb, bool $required = false): array
    {
        $max = (int) config('reed.uploads.max_dimension', 12000);

        return [
            $required ? 'required' : 'nullable',
            'file',
            'image',
            'mimes:'.implode(',', config('reed.uploads.mimes')),
            'mimetypes:'.implode(',', config('reed.uploads.mimetypes')),
            'max:'.$maxKb,
            'dimensions:max_width='.$max.',max_height='.$max,
        ];
    }

    /**
     * @return array{path:string,width:?int,height:?int,size:int,original:string}
     */
    public static function store(UploadedFile $file, string $directory): array
    {
        $directory = self::cleanDirectory($directory);
        $mime = $file->getMimeType();
        $ext = self::EXTENSIONS[$mime] ?? null;
        if ($ext === null) {
            throw new InvalidArgumentException('Unsupported image type.');
        }

        $size = @getimagesize($file->getRealPath()) ?: [null, null];

        $name = Str::uuid()->toString().'.'.$ext;
        $path = $file->storeAs($directory, $name, 'public');
        if ($path === false) {
            throw new \RuntimeException('The image could not be saved.');
        }

        return [
            'path' => $path,
            'width' => $size[0] ? min((int) $size[0], 65535) : null,
            'height' => $size[1] ? min((int) $size[1], 65535) : null,
            'size' => (int) $file->getSize(),
            'original' => mb_substr(basename(str_replace('\\', '/', $file->getClientOriginalName())), 0, 255),
        ];
    }

    public static function delete(?string $path): void
    {
        if (! $path || ! self::isManaged($path)) {
            return;
        }
        try {
            Storage::disk('public')->delete($path);
        } catch (\Throwable $e) {
            Log::warning('Image delete failed', ['path' => $path, 'error' => $e->getMessage()]);
        }
    }

    public static function deleteDirectory(string $directory): void
    {
        $directory = trim(str_replace('\\', '/', $directory), '/');
        if (! self::isManaged($directory.'/')) {
            return;
        }
        Storage::disk('public')->deleteDirectory($directory);
    }

    public static function isManaged(string $path): bool
    {
        $path = str_replace('\\', '/', $path);
        if (str_contains($path, '..') || str_starts_with($path, '/') || preg_match('/^[a-z]+:/i', $path)) {
            return false;
        }
        foreach (self::ALLOWED_ROOTS as $root) {
            if (str_starts_with($path, $root)) {
                return true;
            }
        }

        return false;
    }

    private static function cleanDirectory(string $directory): string
    {
        $directory = trim(str_replace('\\', '/', $directory), '/');
        if (! self::isManaged($directory.'/') || ! preg_match('#^[a-z0-9/_-]+$#i', $directory)) {
            throw new InvalidArgumentException('Invalid upload directory.');
        }

        return $directory;
    }
}
