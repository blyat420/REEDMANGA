<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Chapter extends Model
{
    use HasFactory;

    public const STATUSES = ['draft' => 'Draft', 'published' => 'Published'];

    protected $fillable = ['number', 'title', 'synopsis', 'release_date', 'status'];

    protected function casts(): array
    {
        return [
            'number' => 'decimal:2',
            'release_date' => 'date',
            'published_at' => 'datetime',
            'page_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Chapter $chapter) {
            $chapter->slug = 'chapter-'.str_replace('.', '-', self::formatNumber($chapter->number));
        });
    }

    public function manga(): BelongsTo
    {
        return $this->belongsTo(Manga::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(ChapterPage::class)->orderBy('page_number');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('chapters.status', 'published')
            ->whereNotNull('chapters.published_at')
            ->where('chapters.published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->lte(now());
    }

    /** "12.00" -> "12", "12.50" -> "12.5". */
    public static function formatNumber($number): string
    {
        $s = number_format((float) $number, 2, '.', '');

        return rtrim(rtrim($s, '0'), '.');
    }

    public function displayNumber(): string
    {
        return self::formatNumber($this->number);
    }

    public function label(): string
    {
        return 'Chapter '.$this->displayNumber();
    }

    /** Storage folder for this chapter's pages (relative to the public disk). */
    public function storageDirectory(): string
    {
        return 'manga/'.$this->manga_id.'/chapters/'.$this->id;
    }

    /** Re-sync the cached page_count column after page changes. */
    public function refreshPageCount(): void
    {
        $this->forceFill(['page_count' => $this->pages()->count()])->saveQuietly();
    }
}
