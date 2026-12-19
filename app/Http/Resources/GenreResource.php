<?php

namespace App\Http\Resources;

use App\Models\Genre;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Genre */
class GenreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->when(isset($this->description), $this->description),
            'manga_count' => $this->when(isset($this->published_count), fn () => (int) $this->published_count),
            'url' => route('genres.show', $this->slug),
        ];
    }
}
