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

    public function redirectToInPortal()
    {
        $inUrl = rtrim((string) config('services.in_portal.url', 'https://in.instituthijauindonesia.or.id'), '/');
        return redirect()->away($inUrl . '/sso/forum');
    }

    /**
     * Handshake SSO dari Portal Utama (program.instituthijauindonesia.or.id) atau IN Portal.
     */
    public function ssoCallback(Request $request)
    {
        $token = trim((string) $request->query('token', ''));
        $issuer = (string) $request->query('issuer', '');
        if ($token === '') {
            return redirect()->route('login')->with('error', 'Token SSO tidak ditemukan.');
        }

        $isInPortal = $issuer === 'in';
        $portalUrl = $isInPortal
            ? rtrim((string) config('services.in_portal.url', 'https://in.instituthijauindonesia.or.id'), '/')
            : config('services.portal.url');
        $apiKey = $isInPortal
            ? (string) config('services.in_portal.api_key', '')
            : config('services.portal.api_key');

        try {
            $response = Http::withoutVerifying()
                ->timeout(10)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'X-LMS-API-KEY' => $apiKey,
                    'X-IN-API-KEY' => $apiKey,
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

        $portalBase = rtrim((string) config('services.portal.url', 'https://program.instituthijauindonesia.or.id'), '/');
        $rawAvatar = $portalUser['avatar_url'] ?? $portalUser['avatar'] ?? null;
        if (!empty($rawAvatar) && !str_starts_with((string) $rawAvatar, 'http')) {
            $rawAvatar = $portalBase . '/storage/' . ltrim((string) $rawAvatar, '/');
        }

        $role = (string) ($portalUser['role'] ?? $portalUser['status'] ?? 'Peserta');
        $managedIds = isset($portalUser['managed_program_ids']) && is_array($portalUser['managed_program_ids'])
            ? $portalUser['managed_program_ids']
            : ($user?->managed_program_ids ?? []);

        $isAdminRole = in_array($role, ['Super Admin', 'Admin Program', 'Event Admin', 'Admin'], true);
        $programBadges = isset($portalUser['program_badges']) && is_array($portalUser['program_badges'])
            ? $portalUser['program_badges']
            : ($user?->program_badges ?? []);
        $isAlumni = collect($programBadges)->contains('is_alumni', true) || (bool) ($portalUser['is_alumni'] ?? false);

        $attributes = [
            'portal_user_id' => $portalId ?? $user?->portal_user_id,
            'name' => (string) ($portalUser['name'] ?? 'Pengguna IHI'),
            'email' => $email,
            'avatar_url' => $rawAvatar ?: $user?->avatar_url,
            'is_verified' => (bool) ($portalUser['is_verified'] ?? $portalUser['verified'] ?? $isAdminRole),
            'is_alumni' => $isAlumni,
            'is_forum_restricted' => (bool) ($portalUser['is_forum_restricted'] ?? false),
            'is_blocked' => (bool) ($portalUser['is_blocked'] ?? false),
            'role' => $role,
            'managed_program_ids' => $managedIds,
            'program_badges' => $programBadges,
        ];

        if ($user) {
            if (empty($user->username)) {
                $base = substr(Str::slug((string) ($portalUser['name'] ?? $user->name), '') ?: 'user', 0, 24);
                $candidate = $base;
                $i = 1;
                while (User::where('username', $candidate)->where('id', '!=', $user->id)->exists()) {
                    $candidate = $base . $i++;
                }
                $attributes['username'] = $candidate;
            }
            $user->update($attributes);
            $user = $user->fresh();
        } else {
            $attributes['password'] = Hash::make(Str::random(32));
            $user = User::create($attributes);
        }

        // Admin Program & Super Admin otomatis menjadi Admin Komunitas di Green Forum
        if ($user->isCommunityAdmin()) {
            $communityIds = \App\Models\Community::pluck('id');
            foreach ($communityIds as $cid) {
                $user->communities()->syncWithoutDetaching([$cid => ['role' => 'admin']]);
                \Illuminate\Support\Facades\DB::table('community_members')
                    ->where('community_id', $cid)
                    ->where('user_id', $user->id)
                    ->update(['role' => 'admin']);
            }
        }

        return $user;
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
