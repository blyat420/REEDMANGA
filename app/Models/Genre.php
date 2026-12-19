<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Genre extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'description'];

    public function manga(): BelongsToMany
    {
        return $this->belongsToMany(Manga::class);
    }

    public function publishedManga(): BelongsToMany
    {
        return $this->belongsToMany(Manga::class)->published();
    }
}
