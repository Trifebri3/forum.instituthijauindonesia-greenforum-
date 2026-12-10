<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\ForumController;
use App\Models\Community;
use App\Models\DirectMessage;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\DiscussionReaction;
use App\Models\ForumNotification;
use App\Models\Hashtag;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\User;
use App\Services\ForumJwtService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
                'username' => $user->username,
                'email' => $user->email,
                'avatar_url' => $user->avatar_url,
                'role' => $user->role,
                'is_verified' => $user->is_verified,
                'is_community_admin' => $user->isCommunityAdmin(),
            ],
        ]);
    }

    public function me()
    {
        $user = auth()->user();
        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $user->id,
                'portal_user_id' => $user->portal_user_id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'avatar_url' => $user->avatar_url,
                'bio' => $user->bio,
                'role' => $user->role,
                'is_verified' => $user->is_verified,
                'is_community_admin' => $user->isCommunityAdmin(),
                'followers_count' => $user->followers()->count(),
                'following_count' => $user->following()->count(),
                'unread_notifications' => $user->unreadNotificationsCount(),
                'unread_messages' => $user->unreadMessagesCount(),
            ],
        ]);
    }

    public function listDiscussions(Request $request)
    {
        $feed = $request->query('feed', 'for_you');
        $q = trim((string) $request->query('q', ''));
        $hashtag = trim((string) $request->query('hashtag', ''));
        $communityId = $request->query('community_id');

        $query = Discussion::with([
            'user:id,portal_user_id,name,username,avatar_url,is_verified,role',
            'community:id,name,slug',
            'hashtags:id,name,slug',
            'media:id,discussion_id,file_path,media_type',
            'poll.options',
        ])->withCount(['comments', 'reactions', 'reposts']);

        if ($q !== '') {
            $query->where(fn ($sub) => $sub->where('title', 'like', "%{$q}%")->orWhere('content', 'like', "%{$q}%"));
        }
        if ($hashtag !== '') {
            $query->whereHas('hashtags', fn ($h) => $h->where('slug', $hashtag));
        }
        if ($communityId) {
            $query->where('community_id', (int) $communityId);
        }
        if ($feed === 'trending') {
            $query->orderByRaw('(reactions_count * 2 + comments_count * 3 + shares_count * 2 + views_count) DESC');
        } elseif ($feed === 'following' && auth()->check()) {
            $ids = auth()->user()->following()->pluck('users.id');
            $query->whereIn('user_id', $ids)->latest();
        } else {
            $query->latest();
        }

        return response()->json([
            'status' => 'success',
            'data' => $query->paginate((int) $request->query('per_page', 15)),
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
            'community_id' => 'nullable|integer|exists:communities,id',
        ]);

        $discussion = Discussion::create([
            'user_id' => $user->id,
            'community_id' => $validated['community_id'] ?? null,
            'title' => $validated['title'],
            'content' => $validated['content'],
        ]);

        ForumController::syncHashtags($discussion, $validated['title'] . ' ' . $validated['content']);
        ForumController::notifyMentions($discussion, $validated['content'], $user->id);

        return response()->json([
            'status' => 'success',
            'data' => $discussion->load(['user:id,portal_user_id,name,username,avatar_url,is_verified,role', 'hashtags:id,name,slug']),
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

    public function toggleFollow(int $userId)
    {
        $me = auth()->user();
        if ($me->id === $userId) {
            return response()->json(['status' => 'error', 'message' => 'Tidak dapat follow diri sendiri.'], 422);
        }
        $target = User::findOrFail($userId);

        if ($me->isFollowing($target->id)) {
            $me->following()->detach($target->id);
            $following = false;
        } else {
            $me->following()->syncWithoutDetaching([$target->id]);
            $following = true;
        }

        return response()->json([
            'status' => 'success',
            'following' => $following,
            'followers_count' => $target->followers()->count(),
        ]);
    }

    public function listCommunities()
    {
        ForumController::ensureDefaultCommunities();
        return response()->json([
            'status' => 'success',
            'data' => Community::withCount(['members', 'discussions'])->orderBy('name')->get(),
        ]);
    }

    public function trendingHashtags()
    {
        return response()->json([
            'status' => 'success',
            'data' => Hashtag::orderByDesc('posts_count')->take(15)->get(),
        ]);
    }

    public function sendMessage(Request $request, int $peerId)
    {
        $validated = $request->validate(['body' => 'required|string|max:2000']);
        $peer = User::findOrFail($peerId);

        $msg = DirectMessage::create([
            'sender_id' => auth()->id(),
            'recipient_id' => $peer->id,
            'body' => $validated['body'],
        ]);

        ForumNotification::create([
            'user_id' => $peer->id,
            'actor_id' => auth()->id(),
            'type' => 'message',
        ]);

        return response()->json(['status' => 'success', 'data' => $msg], 201);
    }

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
            'avatar' => 'nullable|string',
            'is_verified' => 'nullable|boolean',
            'is_forum_restricted' => 'nullable|boolean',
            'is_blocked' => 'nullable|boolean',
            'role' => 'nullable|string|max:50',
            'managed_program_ids' => 'nullable|array',
            'program_badges' => 'nullable|array',
            'is_alumni' => 'nullable|boolean',
        ]);

        $user = AuthController::syncPortalUser($validated);

        return response()->json([
            'status' => 'success',
            'user_id' => $user->id,
            'is_community_admin' => $user->isCommunityAdmin(),
        ]);
    }
}
