<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Controller;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\DiscussionReaction;
use App\Services\ForumJwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ForumApiController extends Controller
{
    public function health()
    {
        return response()->json([
            'service' => 'green-forum-standalone',
            'status' => 'healthy',
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Tukar one-time SSO token dari Portal menjadi JWT Bearer token untuk API/SPA client.
     */
    public function ssoExchange(Request $request, ForumJwtService $jwtService)
    {
        $validated = $request->validate([
            'token' => 'required|string',
        ]);

        $portalUrl = config('services.portal.url');
        $apiKey = config('services.portal.api_key');

        $response = Http::timeout(10)
            ->withHeaders([
                'Accept' => 'application/json',
                'X-LMS-API-KEY' => $apiKey,
            ])
            ->post($portalUrl . '/api/sso/validate', [
                'token' => $validated['token'],
            ]);

        if (!$response->successful()) {
            return response()->json(['status' => 'error', 'message' => 'Token SSO tidak valid.'], 401);
        }

        $data = $response->json();
        $portalUser = $data['user'] ?? $data['data']['user'] ?? $data;
        if (empty($portalUser['email'])) {
            return response()->json(['status' => 'error', 'message' => 'Payload user SSO tidak lengkap.'], 422);
        }

        $user = AuthController::syncPortalUser($portalUser);
        if ($user->is_blocked) {
            return response()->json(['status' => 'error', 'message' => 'Akun diblokir.'], 403);
        }

        $jwt = $jwtService->issueToken($user);

        return response()->json([
            'status' => 'success',
            'access_token' => $jwt,
            'token_type' => 'Bearer',
            'expires_in' => (int) config('services.portal.jwt_ttl', 3600),
            'user' => [
                'id' => $user->id,
                'portal_user_id' => $user->portal_user_id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_verified' => $user->is_verified,
            ],
        ]);
    }

    public function listDiscussions(Request $request)
    {
        $discussions = Discussion::with(['user:id,portal_user_id,name,avatar_url,is_verified,role'])
            ->withCount(['comments', 'reactions', 'reposts'])
            ->latest()
            ->paginate((int) $request->query('per_page', 15));

        return response()->json([
            'status' => 'success',
            'data' => $discussions,
        ]);
    }

    public function storeDiscussion(Request $request)
    {
        $user = auth()->user();
        if ($user->isForumRestricted() || $user->is_blocked) {
            return response()->json(['status' => 'error', 'message' => 'Akun dibatasi di forum.'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:5000',
        ]);

        $discussion = Discussion::create([
            'user_id' => $user->id,
            'title' => $validated['title'],
            'content' => $validated['content'],
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $discussion->load('user:id,portal_user_id,name,avatar_url,is_verified,role'),
        ], 201);
    }

    public function storeComment(Request $request, int $id)
    {
        $user = auth()->user();
        if ($user->isForumRestricted() || $user->is_blocked) {
            return response()->json(['status' => 'error', 'message' => 'Akun dibatasi.'], 403);
        }

        $validated = $request->validate([
            'content' => 'required|string|max:3000',
            'parent_comment_id' => 'nullable|integer|exists:discussion_comments,id',
        ]);

        $discussion = Discussion::findOrFail($id);
        $comment = DiscussionComment::create([
            'discussion_id' => $discussion->id,
            'parent_comment_id' => $validated['parent_comment_id'] ?? null,
            'user_id' => $user->id,
            'content' => $validated['content'],
        ]);

        return response()->json(['status' => 'success', 'data' => $comment], 201);
    }

    public function toggleReaction(Request $request, int $id)
    {
        $user = auth()->user();
        $discussion = Discussion::findOrFail($id);
        $type = $request->input('type', 'like');

        $existing = DiscussionReaction::where('discussion_id', $discussion->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $active = false;
        } else {
            DiscussionReaction::create([
                'discussion_id' => $discussion->id,
                'user_id' => $user->id,
                'type' => $type,
            ]);
            $active = true;
        }

        return response()->json([
            'status' => 'success',
            'active' => $active,
            'reactions_count' => $discussion->reactions()->count(),
        ]);
    }

    /**
     * Webhook / Internal API dari Portal untuk sinkronisasi status user (blokir/restrict/verifikasi).
     */
    public function syncUserFromPortal(Request $request)
    {
        $apiKey = (string) config('services.portal.api_key');
        if ($apiKey !== '' && !hash_equals($apiKey, (string) $request->header('X-LMS-API-KEY'))) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'id' => 'nullable|integer',
            'name' => 'required|string|max:255',
            'email' => 'required|email',
            'avatar_url' => 'nullable|string',
            'is_verified' => 'nullable|boolean',
            'is_forum_restricted' => 'nullable|boolean',
            'is_blocked' => 'nullable|boolean',
            'role' => 'nullable|string|max:50',
        ]);

        $user = AuthController::syncPortalUser($validated);

        return response()->json(['status' => 'success', 'user_id' => $user->id]);
    }
}
