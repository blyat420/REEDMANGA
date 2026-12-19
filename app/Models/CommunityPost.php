<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityPost extends Model
{
    use HasFactory;

    public const MAX_LENGTH = 1000;

    public const STATUSES = ['published' => 'Published', 'pending' => 'Pending review', 'hidden' => 'Hidden'];

    protected $fillable = ['content', 'manga_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function manga(): BelongsTo
    {
        return $this->belongsTo(Manga::class)->withTrashed();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(CommunityComment::class, 'post_id')->orderBy('created_at');
    }

    public function visibleComments(): HasMany
    {
        return $this->comments()->where('status', 'published');
    }

    public function likers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_post_likes', 'post_id', 'user_id')->withTimestamps();
    }

    public function savers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_saved_posts', 'post_id', 'user_id')->withTimestamps();
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'published');
    }

    /** What a given visitor may see: everything published, plus their own pending posts. */
    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        return $q->where(function (Builder $w) use ($user) {
            $w->where('status', 'published');
            if ($user) {
                $w->orWhere(fn (Builder $o) => $o->where('user_id', $user->id)->where('status', 'pending'));
            }
        });
    }
}
