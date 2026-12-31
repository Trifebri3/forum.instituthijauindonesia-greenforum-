<?php

namespace App\Services;

use App\Models\Discussion;
use App\Models\User;

class SpamGuard
{
    /**
     * Keywords commonly abused in Indonesian spam/scam posts (fake CS, gambling, etc.).
     */
    private const SCAM_KEYWORDS = [
        'cs bantuan',
        'call center',
        'pusat bantuan ovo',
        'bantuan ovo',
        'ovo online',
        'dana kaget',
        'slot gacor',
        'situs gacor',
        'judi online',
        'togel',
        'maxwin',
        'zeus',
        'pragmatic',
        'pinjol cepat',
    ];

    /**
     * Returns an error message if content looks like spam/scam or exceeds rate limit, or null if clean.
     */
    public static function validateDiscussion(User $user, string $title, string $content): ?string
    {
        if ($user->isAdmin() || $user->is_verified) {
            return null;
        }

        $combined = mb_strtolower($title . ' ' . $content);

        foreach (self::SCAM_KEYWORDS as $kw) {
            if (str_contains($combined, $kw)) {
                return 'Konten terdeteksi mengandung pola spam/penipuan dan ditolak otomatis oleh sistem.';
            }
        }

        // Detect fake customer service + phone/WhatsApp number pattern
        $hasWaOrCs = preg_match('/\b(wa|whatsapp|cs|hubungi|layanan|bantuan)\b/i', $combined) === 1;
        $hasPhone = preg_match('/(\+62|62|08)[0-9\-\s]{7,15}/', $combined) === 1;
        if ($hasWaOrCs && $hasPhone && (str_contains($combined, '24 jam') || str_contains($combined, '24/7'))) {
            return 'Konten terdeteksi sebagai iklan/penipuan layanan CS dan ditolak otomatis.';
        }

        // Rate limit: max 5 discussions per 15 minutes for regular users
        $recentCount = Discussion::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subMinutes(15))
            ->count();

        if ($recentCount >= 5) {
            return 'Terlalu banyak topik dibuat dalam waktu singkat. Silakan tunggu beberapa menit.';
        }

        return null;
    }
}
