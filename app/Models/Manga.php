<?php

namespace App\Models;

use App\Support\Like;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Manga extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'manga';

    public const STATUSES = ['draft' => 'Draft', 'published' => 'Published'];

    public const PUBLICATION_STATUSES = [
        'ongoing' => 'Ongoing',
        'completed' => 'Completed',
        'hiatus' => 'On hiatus',
        'cancelled' => 'Cancelled',
        'unknown' => 'Unknown',
    ];

    public const VERIFICATION_STATUSES = [
        'verified' => 'Verified',
        'partial' => 'Partly verified',
        'unverified' => 'Unverified',
    ];

    protected $fillable = [
        'title', 'slug', 'alternative_titles', 'synopsis', 'author', 'artist', 'format',
        'release_year', 'status', 'publication_status', 'metadata_source',
        'metadata_verification_status', 'metadata_notes',
    ];

    protected function casts(): array
    {
        return [
            'alternative_titles' => 'array',
            'release_year' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /* ---------------- relationships ---------------- */

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class)->orderBy('name');
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->orderBy('number');
    }

    public function publishedChapters(): HasMany
    {
        return $this->hasMany(Chapter::class)->published()->orderBy('number');
    }

    public function latestPublishedChapter(): HasOne
    {
        return $this->hasOne(Chapter::class)->ofMany(['number' => 'max'], fn ($q) => $q->published());
    }

    public function communityPosts(): HasMany
    {
        return $this->hasMany(CommunityPost::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function homeItems(): HasMany
    {
        return $this->hasMany(HomeItem::class);
    }

    /* ---------------- scopes ---------------- */

    /** Visible to the public: published and with a publish time that has passed. */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    /**
     * Case-insensitive search across the display title and the alternative titles.
     *
     * % and _ in the term are matched literally ("!" is the LIKE escape character, which works the
     * same on SQLite, MySQL and PostgreSQL). Alternative titles are a JSON column: SQLite keeps the
     * text Laravel wrote, where non-Latin characters are \uXXXX escapes, while MySQL stores them as
     * plain UTF-8. Both spellings of the term are matched, so 전지적 or ワンパンマン work on either.
     */
    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = mb_strtolower(trim((string) $term));
        if ($term === '') {
            return $q;
        }
        $plain = Like::pattern($term);
        $encoded = Like::pattern(substr((string) $this->asJson($term), 1, -1)); // the JSON string without its quotes

        return $q->where(function (Builder $w) use ($plain, $encoded) {
            $w->whereRaw("LOWER(title) LIKE ? ESCAPE '!'", [$plain])
                ->orWhereRaw("LOWER(COALESCE(alternative_titles, '')) LIKE ? ESCAPE '!'", [$plain]);
            if ($encoded !== $plain) {
                $w->orWhereRaw("LOWER(COALESCE(alternative_titles, '')) LIKE ? ESCAPE '!'", [$encoded]);
            }
        });
    }

    /* ---------------- presentation helpers ---------------- */

    public function isPublic(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->lte(now()) && ! $this->trashed();
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image ? Storage::disk('public')->url($this->cover_image) : null;
    }

    public function bannerUrl(): ?string
    {
        return $this->banner_image ? Storage::disk('public')->url($this->banner_image) : null;
    }

    /** Best available artwork for a card: cover first, otherwise the banner. */
    public function artUrl(): ?string
    {
        return $this->coverUrl() ?? $this->bannerUrl();
    }

    public function publicationLabel(): string
    {
        return self::PUBLICATION_STATUSES[$this->publication_status] ?? 'Unknown';
    }

    public function verificationLabel(): string
    {
        return self::VERIFICATION_STATUSES[$this->metadata_verification_status] ?? 'Unverified';
    }

    /** Deterministic hue (0-359) for the typographic fallback cover, so each title keeps its own tint. */
    public function fallbackHue(): int
    {
        return crc32($this->slug ?: $this->title) % 360;
    }

    public function initials(): string
    {
        $words = preg_split('/[\s:\-]+/u', trim($this->title)) ?: [];
        $letters = '';
        foreach ($words as $w) {
            if ($w !== '' && preg_match('/\p{L}|\p{N}/u', $w)) {
                $letters .= mb_substr($w, 0, 1);
            }
            if (mb_strlen($letters) >= 3) {
                break;
            }
        }

        return mb_strtoupper($letters ?: mb_substr($this->title, 0, 2));
    }

    public function alternativeTitleList(): array
    {
        return array_values(array_filter((array) $this->alternative_titles, fn ($t) => is_string($t) && trim($t) !== ''));
    }
}
