<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeItem extends Model
{
    public const SECTIONS = [
        'hero' => 'Hero carousel',
        'picks' => "Editor's picks",
    ];

    protected $fillable = ['section', 'manga_id', 'position', 'is_active', 'blurb'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'position' => 'integer'];
    }

    public function manga(): BelongsTo
    {
        return $this->belongsTo(Manga::class);
    }
}
