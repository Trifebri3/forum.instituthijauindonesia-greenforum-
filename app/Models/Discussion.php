<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Discussion extends Model
{
    protected $fillable = [
        'user_id', 'repost_of_id', 'community_id', 'title', 'slug',
        'content', 'image_path', 'is_pinned', 'shares_count', 'views_count',
    ];

    protected $casts = [
        'is_pinned' => 'boolean',
        'shares_count' => 'integer',
        'views_count' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Discussion $discussion) {
            if (empty($discussion->slug)) {
                $base = Str::slug($discussion->title) ?: 'topik';
                $slug = $base;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base . '-' . Str::random(5);
                }
                $discussion->slug = $slug;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    public function originalDiscussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class, 'repost_of_id');
    }

    public function reposts(): HasMany
    {
        return $this->hasMany(Discussion::class, 'repost_of_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(DiscussionComment::class)->latest();
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(DiscussionReaction::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(DiscussionFavorite::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(DiscussionReport::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(DiscussionMedia::class)->orderBy('sort_order');
    }

    public function hashtags(): BelongsToMany
    {
        return $this->belongsToMany(Hashtag::class, 'discussion_hashtags');
    }

    public function poll(): HasOne
    {
        return $this->hasOne(Poll::class);
    }

    public function isFavoritedBy(?int $userId = null): bool
    {
        $userId = $userId ?? auth()->id();
        if (!$userId) {
            return false;
        }

        return $this->favorites->contains('user_id', $userId);
    }

    public function isRepostedBy(?int $userId = null): bool
    {
        $userId = $userId ?? auth()->id();
        if (!$userId) {
            return false;
        }

        return $this->reposts->contains('user_id', $userId);
    }

    public function userReaction(?int $userId = null): ?string
    {
        $userId = $userId ?? auth()->id();
        if (!$userId) {
            return null;
        }

        $reaction = $this->reactions->firstWhere('user_id', $userId);
        return $reaction?->type;
    }
}
