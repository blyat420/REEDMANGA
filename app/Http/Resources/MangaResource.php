<?php

namespace App\Http\Resources;

use App\Models\Manga;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Manga */
class MangaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $latest = $this->relationLoaded('latestPublishedChapter') ? $this->latestPublishedChapter : null;

        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'alternative_titles' => $this->alternativeTitleList(),
            'synopsis' => $this->synopsis,
            'author' => $this->author,
            'artist' => $this->artist,
            'format' => $this->format,
            'release_year' => $this->release_year,
            'publication_status' => [
                'value' => $this->publication_status,
                'label' => $this->publicationLabel(),
            ],
            'genres' => GenreResource::collection($this->whenLoaded('genres')),
            'images' => [
                'cover' => self::absolute($this->coverUrl()),
                'banner' => self::absolute($this->bannerUrl()),
                'card' => self::absolute($this->artUrl()),
            ],
            'fallback' => [
                'initials' => $this->initials(),
                'hue' => $this->fallbackHue(),
            ],
            'latest_chapter' => $this->when($this->relationLoaded('latestPublishedChapter'), fn () => $latest ? [
                'number' => $latest->displayNumber(),
                'label' => $latest->label(),
                'url' => route('reader', [$this->slug, $latest->displayNumber()]),
            ] : null),
            'chapters' => ChapterResource::collection($this->whenLoaded('publishedChapters')),
            'metadata' => [
                'source_url' => $this->metadata_source,
                'verification' => $this->metadata_verification_status,
            ],
            'url' => route('manga.show', $this->slug),
            'published_at' => $this->published_at?->toIso8601String(),
        ];
    }

    /** API consumers get absolute image URLs built from the current request host. */
    public static function absolute(?string $url): ?string
    {
        return $url === null ? null : url($url);
    }
}
