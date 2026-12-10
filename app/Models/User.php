<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'portal_user_id',
    'name',
    'email',
    'avatar_url',
    'is_verified',
    'is_forum_restricted',
    'is_blocked',
    'role',
    'password',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_verified' => 'boolean',
            'is_forum_restricted' => 'boolean',
            'is_blocked' => 'boolean',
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

    public function isAdmin(): bool
    {
        return in_array($this->role, ['Super Admin', 'Admin Program', 'Admin'], true);
    }

    public function isForumRestricted(): bool
    {
        return (bool) $this->is_forum_restricted;
    }

    public function unreadNotificationsCount(): int
    {
        return $this->forumNotifications()->whereNull('read_at')->count();
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name));
        $first = strtoupper(substr($parts[0] ?? 'U', 0, 1));
        $second = strtoupper(substr($parts[1] ?? '', 0, 1));

        return $first . ($second ?: '');
    }
}
