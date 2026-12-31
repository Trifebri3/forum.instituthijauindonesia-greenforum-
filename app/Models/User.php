<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable([
    'portal_user_id',
    'name',
    'username',
    'email',
    'avatar_url',
    'bio',
    'location',
    'is_verified',
    'is_alumni',
    'is_forum_restricted',
    'is_blocked',
    'role',
    'managed_program_ids',
    'program_badges',
    'password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->username)) {
                $base = Str::slug((string) $user->name, '') ?: 'user';
                $base = substr($base, 0, 24);
                $candidate = $base;
                $i = 1;
                while (static::where('username', $candidate)->exists()) {
                    $candidate = $base . $i++;
                }
                $user->username = $candidate;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
            'is_alumni' => 'boolean',
            'is_forum_restricted' => 'boolean',
            'is_blocked' => 'boolean',
            'managed_program_ids' => 'array',
            'program_badges' => 'array',
        ];
    }

    public function discussions(): HasMany
    {
        return $this->hasMany(Discussion::class);
    }

    public function forumNotifications(): HasMany
    {
        return $this->hasMany(ForumNotification::class);
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'following_id', 'follower_id')->withTimestamps();
    }

    public function blockedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_blocks', 'blocker_id', 'blocked_id')->withTimestamps();
    }

    public function hasBlocked(int $userId): bool
    {
        return $this->blockedUsers()->where('blocked_id', $userId)->exists();
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'following_id')->withTimestamps();
    }

    public function isFollowing(?int $otherUserId): bool
    {
        if (!$otherUserId || $otherUserId === $this->id) {
            return false;
        }

        return $this->following()->where('users.id', $otherUserId)->exists();
    }

    public function communities(): BelongsToMany
    {
        return $this->belongsToMany(Community::class, 'community_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function isAdmin(): bool
    {
        return in_array(strtolower(trim((string) $this->role)), ['super admin', 'super_admin', 'admin', 'admin program', 'admin_program'], true);
    }

    public function isCommunityAdmin(): bool
    {
        return $this->isAdmin() || !empty($this->managed_program_ids);
    }

    public function isForumRestricted(): bool
    {
        return (bool) $this->is_forum_restricted;
    }

    public function unreadNotificationsCount(): int
    {
        return $this->forumNotifications()->whereNull('read_at')->count();
    }

    public function unreadMessagesCount(): int
    {
        return DirectMessage::where('recipient_id', $this->id)->whereNull('read_at')->count();
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name));
        $first = strtoupper(substr($parts[0] ?? 'U', 0, 1));
        $second = strtoupper(substr($parts[1] ?? '', 0, 1));

        return $first . ($second ?: '');
    }
}
