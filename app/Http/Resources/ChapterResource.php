<?php

namespace App\Http\Resources;

use App\Models\Chapter;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Chapter */
class ChapterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $slug = $this->relationLoaded('manga') ? $this->manga->slug : $request->route('slug');

        return [
            'number' => $this->displayNumber(),
            'label' => $this->label(),
            'title' => $this->title,
            'synopsis' => $this->synopsis,
            'release_date' => $this->release_date?->toDateString(),
            'page_count' => (int) $this->page_count,
            'published_at' => $this->published_at?->toIso8601String(),
            'url' => $slug ? route('reader', [$slug, $this->displayNumber()]) : null,
            'pages' => $this->whenLoaded('pages', fn () => $this->pages->map(fn ($p) => [
                'page_number' => $p->page_number,
                'url' => MangaResource::absolute($p->url()),
                'width' => $p->width,
                'height' => $p->height,
            ])->values()),
        ];
    }
}
