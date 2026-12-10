<?php

namespace App\Services;

use App\Models\User;
use RuntimeException;

class ForumJwtService
{
    public function issueToken(User $user, ?int $ttlSeconds = null): string
    {
        $ttl = $ttlSeconds ?? (int) config('services.portal.jwt_ttl', 3600);
        $now = time();

        $header = $this->base64UrlEncode(json_encode([
            'typ' => 'JWT',
            'alg' => 'HS256',
        ], JSON_THROW_ON_ERROR));

        $payload = $this->base64UrlEncode(json_encode([
            'iss' => config('app.url'),
            'sub' => $user->id,
            'portal_user_id' => $user->portal_user_id,
            'email' => $user->email,
            'role' => $user->role,
            'iat' => $now,
            'exp' => $now + $ttl,
        ], JSON_THROW_ON_ERROR));

        $signature = $this->sign("{$header}.{$payload}");

        return "{$header}.{$payload}.{$signature}";
    }

    /**
     * @return array<string, mixed>
     */
    public function verifyToken(string $jwt): array
    {
        $parts = explode('.', trim($jwt));
        if (count($parts) !== 3) {
            throw new RuntimeException('Format JWT tidak valid.');
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;
        $expectedSig = $this->sign("{$headerB64}.{$payloadB64}");

        if (!hash_equals($expectedSig, $sigB64)) {
            throw new RuntimeException('Signature JWT tidak valid.');
        }

        $payload = json_decode($this->base64UrlDecode($payloadB64), true);
        if (!is_array($payload) || empty($payload['sub']) || empty($payload['exp'])) {
            throw new RuntimeException('Payload JWT tidak valid.');
        }

        if ((int) $payload['exp'] < time()) {
            throw new RuntimeException('Token JWT sudah kedaluwarsa.');
        }

        return $payload;
    }

    private function sign(string $data): string
    {
        $secret = (string) config('services.portal.jwt_secret', config('app.key'));
        return $this->base64UrlEncode(hash_hmac('sha256', $data, $secret, true));
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return (string) base64_decode(strtr($data, '-_', '+/'));
    }
}
