<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ChapterPage extends Model
{
    protected $fillable = ['image_path', 'page_number', 'original_filename', 'width', 'height', 'size_bytes'];

    protected function casts(): array
    {
        return ['page_number' => 'integer', 'width' => 'integer', 'height' => 'integer', 'size_bytes' => 'integer'];
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(Chapter::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }
}
