<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Poll extends Model
{
    protected $fillable = ['discussion_id', 'question', 'ends_at'];

    protected $casts = ['ends_at' => 'datetime'];

    public function discussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    public function userVotedOptionId(?int $userId = null): ?int
    {
        $userId = $userId ?? auth()->id();
        if (!$userId) {
            return null;
        }

        return $this->votes->firstWhere('user_id', $userId)?->poll_option_id;
    }
}
