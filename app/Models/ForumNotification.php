<?php

namespace App\Models;

use App\Mail\ForumActivityMail;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ForumNotification extends Model
{
    protected $fillable = ['user_id', 'actor_id', 'discussion_id', 'comment_id', 'type', 'read_at'];

    protected $casts = [
        'read_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(function (ForumNotification $notification) {
            try {
                $notification->loadMissing(['user', 'actor', 'discussion']);
                $recipient = $notification->user;
                if ($recipient && !empty($recipient->email)) {
                    Mail::to($recipient->email)->send(new ForumActivityMail($notification));
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim email notifikasi forum: ' . $e->getMessage(), [
                    'notification_id' => $notification->id,
                ]);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function discussion(): BelongsTo
    {
        return $this->belongsTo(Discussion::class);
    }

    public function getFormattedMessageAttribute(): string
    {
        $title = $this->discussion?->title ?? 'topik diskusi';
        return match ($this->type) {
            'comment' => "mengomentari topik Anda: \"{$title}\"",
            'reply' => "membalas komentar Anda di: \"{$title}\"",
            'reaction' => "menyukai diskusi Anda: \"{$title}\"",
            'repost' => "memposting ulang diskusi Anda: \"{$title}\"",
            'mention' => "menyebut Anda dalam diskusi: \"{$title}\"",
            'follow' => "mulai mengikuti Anda di Green Forum",
            'message' => "mengirimkan pesan langsung baru kepada Anda",
            default => "berinteraksi di \"{$title}\"",
        };
    }
}
