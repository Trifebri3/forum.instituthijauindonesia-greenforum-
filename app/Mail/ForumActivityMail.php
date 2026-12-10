<?php

namespace App\Mail;

use App\Models\ForumNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ForumActivityMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly ForumNotification $notification) {}

    public function envelope(): Envelope
    {
        $actorName = $this->notification->actor?->name ?? 'Pengguna Green Forum';
        $subject = match ($this->notification->type) {
            'comment' => "{$actorName} mengomentari topik Anda di Green Forum",
            'reply' => "{$actorName} membalas komentar Anda di Green Forum",
            'reaction' => "{$actorName} menyukai diskusi Anda di Green Forum",
            'repost' => "{$actorName} memposting ulang diskusi Anda di Green Forum",
            'mention' => "{$actorName} menyebut Anda di Green Forum",
            'follow' => "{$actorName} mulai mengikuti Anda di Green Forum",
            'message' => "Pesan baru dari {$actorName} di Green Forum",
            default => "Aktivitas baru di Green Forum IHI",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        $targetUrl = match ($this->notification->type) {
            'message' => route('messages.index'),
            'follow' => $this->notification->actor
                ? route('profile.show', $this->notification->actor->username ?: $this->notification->actor->id)
                : route('notifications.index'),
            default => $this->notification->discussion
                ? route('forum.public.show', $this->notification->discussion->slug)
                : route('notifications.index'),
        };

        return new Content(
            view: 'emails.forum_notification',
            with: [
                'notification' => $this->notification,
                'actorName' => $this->notification->actor?->name ?? 'Pengguna Green Forum',
                'recipientName' => $this->notification->user?->name ?? 'Anggota IHI',
                'messageText' => $this->notification->formatted_message,
                'targetUrl' => $targetUrl,
            ],
        );
    }
}
