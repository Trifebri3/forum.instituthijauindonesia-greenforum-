<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Community extends Model
{
    protected $fillable = ['name', 'slug', 'category', 'description', 'created_by', 'is_official'];

    protected $casts = ['is_official' => 'boolean'];

    protected static function booted(): void
    {
        static::creating(function (Community $community) {
            if (empty($community->slug)) {
                $base = Str::slug($community->name) ?: 'komunitas';
                $slug = $base;
                $i = 2;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $community->slug = $slug;
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'community_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class)->orderByDesc('is_pinned')->latest();
    }

    public function hasMember(?int $userId = null): bool
    {
        $userId = $userId ?? auth()->id();
        if (!$userId) {
            return false;
        }

        return $this->members()->where('users.id', $userId)->exists();
    }
}
