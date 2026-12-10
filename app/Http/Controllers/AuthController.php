<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('forum.index');
        }

        return view('auth.login', [
            'portalSsoUrl' => config('services.portal.url') . '/sso/forum',
            'googleSsoUrl' => config('services.portal.url') . '/auth/google?intended=forum',
        ]);
    }

    public function redirectToPortalSso()
    {
        return redirect()->away(config('services.portal.url') . '/sso/forum');
    }

    public function redirectToGoogle()
    {
        return redirect()->away(config('services.portal.url') . '/auth/google?intended=forum');
    }

    /**
     * Handshake SSO dari Portal Utama (program.instituthijauindonesia.or.id).
     */
    public function ssoCallback(Request $request)
    {
        $token = trim((string) $request->query('token', ''));
        if ($token === '') {
            return redirect()->route('login')->with('error', 'Token SSO tidak ditemukan.');
        }

        $portalUrl = config('services.portal.url');
        $apiKey = config('services.portal.api_key');

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-LMS-API-KEY' => $apiKey,
                ])
                ->post($portalUrl . '/api/sso/validate', [
                    'token' => $token,
                ]);

            if (!$response->successful()) {
                return redirect()->route('login')->with('error', 'Token SSO tidak valid atau sudah kedaluwarsa.');
            }

            $data = $response->json();
            $portalUser = $data['user'] ?? $data['data']['user'] ?? $data;

            if (empty($portalUser['email'])) {
                return redirect()->route('login')->with('error', 'Respons SSO Portal tidak menyertakan identitas pengguna.');
            }

            $user = self::syncPortalUser($portalUser);

            if ($user->is_blocked) {
                return redirect()->route('login')->with('error', 'Akun Anda sedang ditangguhkan oleh administrator.');
            }

            Auth::login($user, true);
            $request->session()->regenerate();

            return redirect()->route('forum.index')->with('success', 'Berhasil masuk ke Green Forum melalui SSO Portal IHI.');
        } catch (\Throwable $e) {
            return redirect()->route('login')->with('error', 'Gagal menghubungkan ke layanan SSO Portal: ' . $e->getMessage());
        }
    }

    /**
     * Sinkronisasi & upsert profil user dari Portal ke database terisolasi Green Forum.
     *
     * @param array<string, mixed> $portalUser
     */
    public static function syncPortalUser(array $portalUser): User
    {
        $portalId = isset($portalUser['id']) ? (int) $portalUser['id'] : null;
        $email = (string) $portalUser['email'];

        $user = $portalId
            ? User::where('portal_user_id', $portalId)->orWhere('email', $email)->first()
            : User::where('email', $email)->first();

        $attributes = [
            'portal_user_id' => $portalId ?? $user?->portal_user_id,
            'name' => (string) ($portalUser['name'] ?? 'Pengguna IHI'),
            'email' => $email,
            'avatar_url' => $portalUser['avatar_url'] ?? $portalUser['avatar'] ?? $user?->avatar_url,
            'is_verified' => (bool) ($portalUser['is_verified'] ?? $portalUser['verified'] ?? false),
            'is_forum_restricted' => (bool) ($portalUser['is_forum_restricted'] ?? false),
            'is_blocked' => (bool) ($portalUser['is_blocked'] ?? false),
            'role' => (string) ($portalUser['role'] ?? $portalUser['status'] ?? 'Peserta'),
        ];

        if ($user) {
            $user->update($attributes);
            return $user->fresh();
        }

        $attributes['password'] = Hash::make(Str::random(32));
        return User::create($attributes);
    }

    public function processLocalLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->with('error', 'Email atau kata sandi tidak sesuai.')->withInput($request->only('email'));
        }

        if (Auth::user()->is_blocked) {
            Auth::logout();
            return back()->with('error', 'Akun Anda sedang ditangguhkan.');
        }

        $request->session()->regenerate();
        return redirect()->intended(route('forum.index'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('forum.index');
    }
}
