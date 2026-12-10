<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscussionMedia extends Model
{
    protected $table = 'discussion_media';

    protected $fillable = ['discussion_id', 'file_path', 'media_type', 'sort_order'];
}
