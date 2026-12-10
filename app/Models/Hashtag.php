<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Hashtag extends Model
{
    protected $fillable = ['name', 'slug', 'posts_count'];

    public function discussions(): BelongsToMany
    {
        return $this->belongsToMany(Discussion::class, 'discussion_hashtags');
    }
}
