<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscussionReport extends Model
{
    protected $fillable = ['discussion_id', 'user_id', 'reason', 'status', 'action_admin_id', 'admin_notes'];

    public function discussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actionAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'action_admin_id');
    }
}
