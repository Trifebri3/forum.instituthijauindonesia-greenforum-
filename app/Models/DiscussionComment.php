<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiscussionComment extends Model
{
    protected $fillable = ['discussion_id', 'parent_comment_id', 'user_id', 'content'];

    public function discussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(DiscussionComment::class, 'parent_comment_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(DiscussionComment::class, 'parent_comment_id')->oldest();
    }
}
