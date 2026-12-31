<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\ForumController;
use App\Models\Community;
use App\Models\DirectMessage;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\DiscussionFavorite;
use App\Models\DiscussionMedia;
use App\Models\DiscussionReaction;
use App\Models\DiscussionReport;
use App\Models\ForumNotification;
use App\Models\Hashtag;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\User;
use App\Services\ForumJwtService;
use App\Services\SpamGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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

    public function ssoUrls()
    {
        $portalUrl = rtrim((string) config('services.portal.url'), '/');
        $inUrl = rtrim((string) config('services.in_portal.url', 'https://in.instituthijauindonesia.or.id'), '/');

        return response()->json([
            'status' => 'success',
            'data' => [
                'portal_sso_url' => $portalUrl . '/sso/forum',
                'google_sso_url' => $portalUrl . '/auth/google?intended=forum',
                'in_portal_sso_url' => $inUrl . '/sso/forum',
                'callback_prefix' => rtrim((string) config('app.url'), '/') . '/sso/callback',
            ],
        ]);
    }

    public function login(Request $request, ForumJwtService $jwtService)
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $validated['email'])->first();
        if (!$user || !Hash::check($validated['password'], (string) $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Email atau kata sandi tidak sesuai.',
            ], 401);
        }

        if ($user->is_blocked) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda sedang ditangguhkan oleh administrator.',
            ], 403);
        }

        $jwt = $jwtService->issueToken($user);

        return response()->json([
            'status' => 'success',
            'access_token' => $jwt,
            'token_type' => 'Bearer',
            'expires_in' => (int) config('services.portal.jwt_ttl', 3600),
            'user' => $this->formatUser($user),
        ]);
    }

    public function ssoExchange(Request $request, ForumJwtService $jwtService)
    {
        $validated = $request->validate([
            'token' => 'required|string',
            'issuer' => 'nullable|string',
        ]);

        $isInPortal = ($validated['issuer'] ?? '') === 'in';
        $portalUrl = $isInPortal
            ? rtrim((string) config('services.in_portal.url', 'https://in.instituthijauindonesia.or.id'), '/')
            : config('services.portal.url');
        $apiKey = $isInPortal
            ? (string) config('services.in_portal.api_key', '')
            : config('services.portal.api_key');

        $response = Http::timeout(10)
            ->withHeaders([
                'Accept' => 'application/json',
                'X-LMS-API-KEY' => $apiKey,
                'X-IN-API-KEY' => $apiKey,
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
            'user' => $this->formatUser($user),
        ]);
    }

    public function me()
    {
        $user = auth()->user();

        return response()->json([
            'status' => 'success',
            'data' => $this->formatUser($user, true),
        ]);
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:120',
            'bio' => 'nullable|string|max:300',
            'location' => 'nullable|string|max:120',
        ]);

        $user = auth()->user();
        $update = [];
        if (array_key_exists('name', $validated) && trim((string) $validated['name']) !== '') {
            $update['name'] = trim((string) $validated['name']);
        }
        if (array_key_exists('bio', $validated)) {
            $update['bio'] = $validated['bio'];
        }
        if (array_key_exists('location', $validated)) {
            $update['location'] = $validated['location'];
        }
        if (!empty($update)) {
            $user->update($update);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Profil Green Forum Anda berhasil diperbarui.',
            'data' => $this->formatUser($user->fresh(), true),
        ]);
    }

    public function listDiscussions(Request $request)
    {
        ForumController::ensureDefaultCommunities();

        $feed = $request->query('feed', 'for_you');
        $q = trim((string) $request->query('q', ''));
        $hashtag = trim((string) $request->query('hashtag', ''));
        $communityId = $request->query('community_id');
        $viewerId = auth()->id();

        $query = Discussion::with([
            'user:id,portal_user_id,name,username,avatar_url,is_verified,is_alumni,role',
            'community:id,name,slug,category',
            'hashtags:id,name,slug',
            'media:id,discussion_id,file_path,media_type,sort_order',
            'poll.options',
            'poll.votes',
            'originalDiscussion.user:id,portal_user_id,name,username,avatar_url,is_verified,is_alumni,role',
            'reactions',
            'favorites',
            'reposts',
        ])->withCount(['comments', 'reactions', 'reposts']);

        if ($q !== '') {
            $query->where(fn ($sub) => $sub->where('title', 'like', "%{$q}%")->orWhere('content', 'like', "%{$q}%"));
        }
        if ($viewerId) {
            $blockedIds = auth()->user()->blockedUsers()->pluck('users.id');
            if ($blockedIds->isNotEmpty()) {
                $query->whereNotIn('user_id', $blockedIds);
            }
        }
        if ($hashtag !== '') {
            $query->whereHas('hashtags', fn ($h) => $h->where('slug', $hashtag));
        }
        if ($communityId) {
            $query->where('community_id', (int) $communityId);
        }

        if ($feed === 'trending') {
            $query->orderByRaw('(reactions_count * 2 + comments_count * 3 + shares_count * 2 + views_count) DESC');
        } elseif ($feed === 'following' && $viewerId) {
            $userIds = auth()->user()->following()->pluck('users.id');
            $communityIds = auth()->user()->communities()->pluck('communities.id');
            $query->where(function ($sub) use ($userIds, $communityIds, $viewerId) {
                $sub->whereIn('user_id', $userIds)
                    ->orWhereIn('community_id', $communityIds)
                    ->orWhere('user_id', $viewerId);
            })->latest();
        } elseif ($feed === 'bookmarked' && $viewerId) {
            $query->whereHas('favorites', fn ($sub) => $sub->where('user_id', $viewerId))->latest();
        } elseif ($feed === 'mine' && $viewerId) {
            $query->where('user_id', $viewerId)->latest();
        } else {
            $query->orderByDesc('is_pinned')->latest();
        }

        $paginated = $query->paginate((int) $request->query('per_page', 15));
        $paginated->setCollection(
            $paginated->getCollection()->map(fn (Discussion $d) => $this->formatDiscussion($d, $viewerId))
        );

        return response()->json([
            'status' => 'success',
            'data' => $paginated,
        ]);
    }

    public function showDiscussion(string $idOrSlug)
    {
        $viewerId = auth()->id();

        $discussion = Discussion::with([
            'user:id,portal_user_id,name,username,avatar_url,is_verified,is_alumni,role',
            'community:id,name,slug,category',
            'hashtags:id,name,slug',
            'media:id,discussion_id,file_path,media_type,sort_order',
            'poll.options',
            'poll.votes',
            'originalDiscussion.user:id,portal_user_id,name,username,avatar_url,is_verified,is_alumni,role',
            'comments' => fn ($q) => $q->whereNull('parent_comment_id')->with(['user:id,name,username,avatar_url,is_verified,is_alumni,role', 'replies.user:id,name,username,avatar_url,is_verified,is_alumni,role'])->latest(),
            'reactions',
            'favorites',
            'reposts',
        ])->withCount(['comments', 'reactions', 'reposts'])
            ->where('slug', $idOrSlug)
            ->when(is_numeric($idOrSlug), fn ($q) => $q->orWhere('id', (int) $idOrSlug))
            ->firstOrFail();

        $discussion->increment('views_count');

        $payload = $this->formatDiscussion($discussion, $viewerId);
        $payload['comments'] = $discussion->comments->map(fn (DiscussionComment $c) => $this->formatComment($c))->values();

        return response()->json([
            'status' => 'success',
            'data' => $payload,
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
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'images' => 'nullable|array|max:4',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:3072',
            'poll_question' => 'nullable|string|max:255',
            'poll_options' => 'nullable|array|max:4',
            'poll_options.*' => 'nullable|string|max:160',
        ]);

        if ($spamError = SpamGuard::validateDiscussion($user, $validated['title'], $validated['content'])) {
            return response()->json(['status' => 'error', 'message' => $spamError], 422);
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('forum_media', 'public');
        }

        $discussion = Discussion::create([
            'user_id' => $user->id,
            'community_id' => $validated['community_id'] ?? null,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'image_path' => $imagePath,
        ]);

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $idx => $file) {
                $path = $file->store('forum_media', 'public');
                DiscussionMedia::create([
                    'discussion_id' => $discussion->id,
                    'file_path' => $path,
                    'media_type' => 'image',
                    'sort_order' => $idx,
                ]);
                if ($idx === 0 && !$discussion->image_path) {
                    $discussion->update(['image_path' => $path]);
                }
            }
        }

        ForumController::syncHashtags($discussion, $validated['title'] . ' ' . $validated['content']);
        ForumController::notifyMentions($discussion, $validated['content'], $user->id);

        $pollOpts = array_values(array_filter(array_map('trim', $validated['poll_options'] ?? [])));
        if (!empty($validated['poll_question']) && count($pollOpts) >= 2) {
            $poll = Poll::create([
                'discussion_id' => $discussion->id,
                'question' => trim($validated['poll_question']),
                'ends_at' => now()->addDays(7),
            ]);
            foreach ($pollOpts as $label) {
                PollOption::create([
                    'poll_id' => $poll->id,
                    'label' => $label,
                ]);
            }
        }

        $discussion->load([
            'user:id,portal_user_id,name,username,avatar_url,is_verified,is_alumni,role',
            'community:id,name,slug,category',
            'hashtags:id,name,slug',
            'media:id,discussion_id,file_path,media_type,sort_order',
            'poll.options',
            'poll.votes',
        ])->loadCount(['comments', 'reactions', 'reposts']);

        return response()->json([
            'status' => 'success',
            'data' => $this->formatDiscussion($discussion, $user->id),
        ], 201);
    }

    public function updateDiscussion(Request $request, int $id)
    {
        $discussion = Discussion::findOrFail($id);
        $user = auth()->user();

        if ($discussion->user_id !== $user->id && !$user->isCommunityAdmin()) {
            return response()->json(['status' => 'error', 'message' => 'Tidak diizinkan mengubah topik ini.'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:10000',
        ]);

        $discussion->update([
            'title' => $validated['title'],
            'content' => $validated['content'],
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Topik diskusi diperbarui.',
            'data' => $this->formatDiscussion($discussion->fresh(), $user->id),
        ]);
    }

    public function destroyDiscussion(int $id)
    {
        $discussion = Discussion::findOrFail($id);
        $user = auth()->user();

        if ($discussion->user_id !== $user->id && !$user->isCommunityAdmin()) {
            return response()->json(['status' => 'error', 'message' => 'Tidak diizinkan menghapus topik ini.'], 403);
        }

        $discussion->delete();

        return response()->json(['status' => 'success', 'message' => 'Topik diskusi dihapus.']);
    }

    public function destroyComment(int $id)
    {
        $comment = DiscussionComment::findOrFail($id);
        $user = auth()->user();

        if ($comment->user_id !== $user->id && !$user->isCommunityAdmin()) {
            return response()->json(['status' => 'error', 'message' => 'Tidak diizinkan menghapus komentar ini.'], 403);
        }

        $comment->delete();

        return response()->json(['status' => 'success', 'message' => 'Komentar dihapus.']);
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

        if ($discussion->user_id !== $user->id) {
            ForumNotification::create([
                'user_id' => $discussion->user_id,
                'actor_id' => $user->id,
                'type' => 'comment',
                'discussion_id' => $discussion->id,
            ]);
        }

        ForumController::notifyMentions($discussion, $validated['content'], $user->id);
        $comment->load('user:id,name,username,avatar_url,is_verified,is_alumni,role');

        return response()->json([
            'status' => 'success',
            'data' => $this->formatComment($comment),
        ], 201);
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

            if ($discussion->user_id !== $user->id) {
                ForumNotification::create([
                    'user_id' => $discussion->user_id,
                    'actor_id' => $user->id,
                    'type' => 'reaction',
                    'discussion_id' => $discussion->id,
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'active' => $active,
            'reactions_count' => $discussion->reactions()->count(),
        ]);
    }

    public function repostDiscussion(Request $request, int $id)
    {
        $user = auth()->user();
        if ($user->isForumRestricted() || $user->is_blocked) {
            return response()->json(['status' => 'error', 'message' => 'Akun dibatasi.'], 403);
        }

        $original = Discussion::findOrFail($id);
        $note = trim((string) $request->input('note', ''));

        $existing = Discussion::where('user_id', $user->id)
            ->where('repost_of_id', $original->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $reposted = false;
        } else {
            Discussion::create([
                'user_id' => $user->id,
                'repost_of_id' => $original->id,
                'community_id' => $original->community_id,
                'title' => 'Repost: ' . $original->title,
                'content' => $note !== '' ? $note : $original->content,
            ]);
            $reposted = true;

            if ($original->user_id !== $user->id) {
                ForumNotification::create([
                    'user_id' => $original->user_id,
                    'actor_id' => $user->id,
                    'type' => 'repost',
                    'discussion_id' => $original->id,
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'reposted' => $reposted,
            'reposts_count' => $original->reposts()->count(),
        ]);
    }

    public function toggleFavorite(int $id)
    {
        $user = auth()->user();
        $discussion = Discussion::findOrFail($id);

        $existing = DiscussionFavorite::where('discussion_id', $discussion->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $favorited = false;
        } else {
            DiscussionFavorite::create([
                'discussion_id' => $discussion->id,
                'user_id' => $user->id,
            ]);
            $favorited = true;
        }

        return response()->json([
            'status' => 'success',
            'favorited' => $favorited,
        ]);
    }

    public function reportDiscussion(Request $request, int $id)
    {
        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $discussion = Discussion::findOrFail($id);
        DiscussionReport::create([
            'discussion_id' => $discussion->id,
            'reporter_id' => auth()->id(),
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Laporan Anda telah dikirim ke tim moderasi.',
        ]);
    }

    public function shareDiscussion(int $id)
    {
        $discussion = Discussion::findOrFail($id);
        $discussion->increment('shares_count');

        return response()->json([
            'status' => 'success',
            'shares_count' => $discussion->fresh()->shares_count,
        ]);
    }

    public function votePoll(Request $request, int $pollId)
    {
        $validated = $request->validate([
            'option_id' => 'required|integer|exists:poll_options,id',
        ]);

        $poll = Poll::findOrFail($pollId);
        if ($poll->ends_at && $poll->ends_at->isPast()) {
            return response()->json(['status' => 'error', 'message' => 'Polling telah berakhir.'], 422);
        }

        $option = PollOption::where('poll_id', $poll->id)->findOrFail($validated['option_id']);

        $existingVote = PollVote::where('poll_id', $poll->id)
            ->where('user_id', auth()->id())
            ->first();

        if ($existingVote) {
            PollOption::where('id', $existingVote->poll_option_id)->decrement('votes_count');
            $existingVote->update(['poll_option_id' => $option->id]);
        } else {
            PollVote::create([
                'poll_id' => $poll->id,
                'poll_option_id' => $option->id,
                'user_id' => auth()->id(),
            ]);
        }

        $option->increment('votes_count');
        $poll->load(['options', 'votes']);

        return response()->json([
            'status' => 'success',
            'data' => $this->formatPoll($poll, auth()->id()),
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

            ForumNotification::create([
                'user_id' => $target->id,
                'actor_id' => $me->id,
                'type' => 'follow',
            ]);
        }

        return response()->json([
            'status' => 'success',
            'following' => $following,
            'followers_count' => $target->followers()->count(),
        ]);
    }

    public function toggleBlockUser(int $userId)
    {
        $me = auth()->user();
        if ($me->id === $userId) {
            return response()->json(['status' => 'error', 'message' => 'Tidak dapat memblokir diri sendiri.'], 422);
        }

        $target = User::findOrFail($userId);
        if ($me->hasBlocked($target->id)) {
            $me->blockedUsers()->detach($target->id);
            $blocked = false;
        } else {
            $me->blockedUsers()->syncWithoutDetaching([$target->id]);
            $me->following()->detach($target->id);
            $blocked = true;
        }

        return response()->json([
            'status' => 'success',
            'blocked' => $blocked,
            'message' => $blocked ? 'Pengguna telah diblokir.' : 'Blokir pengguna dibuka.',
        ]);
    }

    public function adminToggleBlockUser(int $userId)
    {
        $me = auth()->user();
        if (!$me->isCommunityAdmin()) {
            return response()->json(['status' => 'error', 'message' => 'Khusus Admin Green Forum.'], 403);
        }
        if ($me->id === $userId) {
            return response()->json(['status' => 'error', 'message' => 'Tidak dapat memblokir diri sendiri.'], 422);
        }

        $target = User::findOrFail($userId);
        $target->is_blocked = !$target->is_blocked;
        $target->save();

        return response()->json([
            'status' => 'success',
            'is_blocked' => (bool) $target->is_blocked,
            'message' => $target->is_blocked ? "Akun {$target->name} telah diblokir oleh Admin." : "Blokir akun {$target->name} dibuka.",
        ]);
    }

    public function adminToggleRestrictUser(int $userId)
    {
        $me = auth()->user();
        if (!$me->isCommunityAdmin()) {
            return response()->json(['status' => 'error', 'message' => 'Khusus Admin Green Forum.'], 403);
        }

        $target = User::findOrFail($userId);
        $target->is_forum_restricted = !$target->is_forum_restricted;
        $target->save();

        return response()->json([
            'status' => 'success',
            'is_forum_restricted' => (bool) $target->is_forum_restricted,
            'message' => $target->is_forum_restricted ? "Akun {$target->name} dibatasi di forum." : "Pembatasan akun {$target->name} dicabut.",
        ]);
    }

    public function deleteAccount(Request $request)
    {
        $user = auth()->user();
        $user->update([
            'is_blocked' => true,
            'bio' => null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Akun Anda telah dinonaktifkan dan dijadwalkan untuk penghapusan permanen.',
        ]);
    }

    public function listCommunities()
    {
        ForumController::ensureDefaultCommunities();
        $viewer = auth()->user();
        $joinedIds = $viewer ? $viewer->communities()->pluck('communities.id')->all() : [];

        $communities = Community::withCount(['members', 'discussions'])
            ->orderByDesc('is_official')
            ->orderBy('name')
            ->get()
            ->map(function (Community $c) use ($joinedIds) {
                return [
                    'id' => $c->id,
                    'name' => $c->name,
                    'slug' => $c->slug,
                    'category' => $c->category,
                    'description' => $c->description,
                    'is_official' => (bool) $c->is_official,
                    'members_count' => $c->members_count,
                    'discussions_count' => $c->discussions_count,
                    'is_member' => in_array($c->id, $joinedIds, true),
                ];
            });

        return response()->json([
            'status' => 'success',
            'data' => $communities,
        ]);
    }

    public function showCommunity(string $slug)
    {
        $viewerId = auth()->id();
        $community = Community::withCount(['members', 'discussions'])->where('slug', $slug)->firstOrFail();

        $discussions = Discussion::where('community_id', $community->id)
            ->with([
                'user:id,portal_user_id,name,username,avatar_url,is_verified,is_alumni,role',
                'community:id,name,slug,category',
                'hashtags:id,name,slug',
                'media:id,discussion_id,file_path,media_type,sort_order',
                'poll.options',
                'poll.votes',
                'reactions',
                'favorites',
                'reposts',
            ])
            ->withCount(['comments', 'reactions', 'reposts'])
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(15);

        $discussions->setCollection(
            $discussions->getCollection()->map(fn (Discussion $d) => $this->formatDiscussion($d, $viewerId))
        );

        return response()->json([
            'status' => 'success',
            'data' => [
                'community' => [
                    'id' => $community->id,
                    'name' => $community->name,
                    'slug' => $community->slug,
                    'category' => $community->category,
                    'description' => $community->description,
                    'is_official' => (bool) $community->is_official,
                    'members_count' => $community->members_count,
                    'discussions_count' => $community->discussions_count,
                    'is_member' => $viewerId ? $community->hasMember($viewerId) : false,
                ],
                'discussions' => $discussions,
            ],
        ]);
    }

    public function storeCommunity(Request $request)
    {
        $user = auth()->user();
        if (!$user->isCommunityAdmin()) {
            return response()->json(['status' => 'error', 'message' => 'Hanya Admin Program atau Super Admin yang dapat membuat komunitas baru.'], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:120',
            'category' => 'required|string|max:80',
            'description' => 'nullable|string|max:600',
        ]);

        $community = Community::create([
            'name' => $validated['name'],
            'category' => $validated['category'],
            'description' => $validated['description'] ?? null,
            'created_by' => $user->id,
            'is_official' => true,
        ]);

        $community->members()->syncWithoutDetaching([$user->id => ['role' => 'admin']]);

        return response()->json([
            'status' => 'success',
            'data' => $community,
        ], 201);
    }

    public function toggleJoinCommunity(int $id)
    {
        $community = Community::findOrFail($id);
        $user = auth()->user();

        if ($community->hasMember($user->id)) {
            $community->members()->detach($user->id);
            $joined = false;
        } else {
            $role = $user->isCommunityAdmin() ? 'admin' : 'member';
            $community->members()->syncWithoutDetaching([$user->id => ['role' => $role]]);
            $joined = true;
        }

        return response()->json([
            'status' => 'success',
            'is_member' => $joined,
            'members_count' => $community->members()->count(),
        ]);
    }

    public function trendingHashtags()
    {
        return response()->json([
            'status' => 'success',
            'data' => Hashtag::orderByDesc('posts_count')->take(15)->get(),
        ]);
    }

    public function explore(Request $request)
    {
        ForumController::ensureDefaultCommunities();
        $q = trim((string) $request->query('q', ''));
        $viewerId = auth()->id();

        $trendingHashtags = Hashtag::orderByDesc('posts_count')->take(10)->get();

        $popularDiscussions = Discussion::with([
            'user:id,portal_user_id,name,username,avatar_url,is_verified,is_alumni,role',
            'community:id,name,slug,category',
            'hashtags:id,name,slug',
            'media:id,discussion_id,file_path,media_type,sort_order',
            'poll.options',
            'poll.votes',
            'reactions',
            'favorites',
            'reposts',
        ])
            ->withCount(['comments', 'reactions', 'reposts'])
            ->when($q !== '', fn ($query) => $query->where('title', 'like', "%{$q}%")->orWhere('content', 'like', "%{$q}%"))
            ->orderByRaw('(reactions_count * 2 + comments_count * 3 + shares_count * 2 + views_count) DESC')
            ->take(10)
            ->get()
            ->map(fn (Discussion $d) => $this->formatDiscussion($d, $viewerId));

        $suggestedUsers = User::where('is_blocked', false)
            ->when($viewerId, fn ($query) => $query->where('id', '!=', $viewerId))
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('username', 'like', "%{$q}%")))
            ->orderByDesc('is_alumni')
            ->orderByDesc('is_verified')
            ->take(12)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'avatar_url' => $u->avatar_url,
                'role' => $u->role,
                'is_verified' => (bool) $u->is_verified,
                'is_alumni' => (bool) $u->is_alumni,
                'bio' => $u->bio,
                'is_following' => $viewerId ? auth()->user()->isFollowing($u->id) : false,
            ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'trending_hashtags' => $trendingHashtags,
                'popular_discussions' => $popularDiscussions,
                'suggested_users' => $suggestedUsers,
            ],
        ]);
    }

    public function profile(string $username)
    {
        $viewerId = auth()->id();
        $profileUser = User::where('username', $username)
            ->when(is_numeric($username), fn ($q) => $q->orWhere('id', (int) $username))
            ->firstOrFail();

        $posts = Discussion::where('user_id', $profileUser->id)
            ->with([
                'user:id,portal_user_id,name,username,avatar_url,is_verified,is_alumni,role',
                'community:id,name,slug,category',
                'hashtags:id,name,slug',
                'media:id,discussion_id,file_path,media_type,sort_order',
                'poll.options',
                'poll.votes',
                'reactions',
                'favorites',
                'reposts',
            ])
            ->withCount(['comments', 'reactions', 'reposts'])
            ->latest()
            ->paginate(15);

        $posts->setCollection(
            $posts->getCollection()->map(fn (Discussion $d) => $this->formatDiscussion($d, $viewerId))
        );

        return response()->json([
            'status' => 'success',
            'data' => [
                'user' => array_merge($this->formatUser($profileUser, true), [
                    'is_following' => $viewerId ? auth()->user()->isFollowing($profileUser->id) : false,
                    'is_blocked_by_me' => $viewerId ? auth()->user()->hasBlocked($profileUser->id) : false,
                ]),
                'posts' => $posts,
            ],
        ]);
    }

    public function listMessages()
    {
        $me = auth()->user();

        $allUsers = User::where('id', '!=', $me->id)
            ->where('is_blocked', false)
            ->get();

        $unreadBySender = DirectMessage::where('recipient_id', $me->id)
            ->whereNull('read_at')
            ->selectRaw('sender_id, COUNT(*) as cnt')
            ->groupBy('sender_id')
            ->pluck('cnt', 'sender_id');

        $recentMsgs = DirectMessage::where('sender_id', $me->id)
            ->orWhere('recipient_id', $me->id)
            ->orderByDesc('created_at')
            ->get();

        $lastMsgByPeer = [];
        foreach ($recentMsgs as $m) {
            $otherId = $m->sender_id === $me->id ? $m->recipient_id : $m->sender_id;
            if (!isset($lastMsgByPeer[$otherId])) {
                $lastMsgByPeer[$otherId] = $m;
            }
        }

        $contacts = $allUsers->map(function (User $u) use ($unreadBySender, $lastMsgByPeer) {
            $last = $lastMsgByPeer[$u->id] ?? null;
            return [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'avatar_url' => $u->avatar_url,
                'role' => $u->role,
                'is_verified' => (bool) $u->is_verified,
                'unread_count' => (int) ($unreadBySender[$u->id] ?? 0),
                'last_message' => $last ? [
                    'id' => $last->id,
                    'body' => $last->body,
                    'sender_id' => $last->sender_id,
                    'created_at' => $last->created_at?->toIso8601String(),
                ] : null,
            ];
        })->sort(function ($a, $b) {
            if ($a['unread_count'] !== $b['unread_count']) {
                return $b['unread_count'] <=> $a['unread_count'];
            }
            $aTime = isset($a['last_message']['created_at']) ? strtotime($a['last_message']['created_at']) : 0;
            $bTime = isset($b['last_message']['created_at']) ? strtotime($b['last_message']['created_at']) : 0;
            if ($aTime !== $bTime) {
                return $bTime <=> $aTime;
            }
            return strcasecmp($a['name'], $b['name']);
        })->values()->take(50);

        return response()->json([
            'status' => 'success',
            'data' => $contacts,
        ]);
    }

    public function messageThread(int $peerId)
    {
        $me = auth()->user();
        $peer = User::findOrFail($peerId);

        DirectMessage::where('sender_id', $peer->id)
            ->where('recipient_id', $me->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = DirectMessage::where(function ($q) use ($me, $peer) {
            $q->where('sender_id', $me->id)->where('recipient_id', $peer->id);
        })->orWhere(function ($q) use ($me, $peer) {
            $q->where('sender_id', $peer->id)->where('recipient_id', $me->id);
        })->orderBy('created_at')->get()->map(fn (DirectMessage $m) => [
            'id' => $m->id,
            'sender_id' => $m->sender_id,
            'recipient_id' => $m->recipient_id,
            'body' => $m->body,
            'read_at' => $m->read_at?->toIso8601String(),
            'created_at' => $m->created_at?->toIso8601String(),
        ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'peer' => [
                    'id' => $peer->id,
                    'name' => $peer->name,
                    'username' => $peer->username,
                    'avatar_url' => $peer->avatar_url,
                    'role' => $peer->role,
                    'is_verified' => (bool) $peer->is_verified,
                ],
                'messages' => $messages,
            ],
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

    public function updateMessage(Request $request, int $messageId)
    {
        $validated = $request->validate(['body' => 'required|string|max:2000']);
        $msg = DirectMessage::where('id', $messageId)->where('sender_id', auth()->id())->firstOrFail();
        $msg->update(['body' => $validated['body']]);

        return response()->json(['status' => 'success', 'data' => $msg]);
    }

    public function deleteMessage(int $messageId)
    {
        $msg = DirectMessage::where('id', $messageId)->where('sender_id', auth()->id())->firstOrFail();
        $msg->delete();

        return response()->json(['status' => 'success', 'message' => 'Pesan dihapus.']);
    }

    public function listNotifications()
    {
        $notifs = ForumNotification::where('user_id', auth()->id())
            ->with(['actor', 'discussion'])
            ->latest()
            ->take(30)
            ->get()
            ->map(fn (ForumNotification $n) => [
                'id' => $n->id,
                'type' => $n->type,
                'actor_id' => $n->actor_id,
                'actor_name' => $n->actor?->name ?? 'Pengguna',
                'actor_avatar' => $n->actor?->avatar_url,
                'discussion_id' => $n->discussion_id,
                'discussion_slug' => $n->discussion?->slug,
                'message' => $n->formatted_message,
                'is_read' => !is_null($n->read_at),
                'created_at' => $n->created_at?->toIso8601String(),
                'created_human' => $n->created_at?->diffForHumans(),
            ]);

        return response()->json([
            'status' => 'success',
            'unread_count' => auth()->user()->unreadNotificationsCount(),
            'data' => $notifs,
        ]);
    }

    public function unreadNotificationsCount()
    {
        return response()->json([
            'status' => 'success',
            'unread_count' => auth()->user()->unreadNotificationsCount(),
        ]);
    }

    public function markAllNotificationsRead()
    {
        ForumNotification::where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['status' => 'success', 'unread_count' => 0]);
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

    private function formatUser(User $user, bool $withCounts = false): array
    {
        $base = [
            'id' => $user->id,
            'portal_user_id' => $user->portal_user_id,
            'name' => $user->name,
            'username' => $user->username,
            'email' => $user->email,
            'avatar_url' => $user->avatar_url,
            'bio' => $user->bio,
            'location' => $user->location,
            'role' => $user->role,
            'is_verified' => (bool) $user->is_verified,
            'is_alumni' => (bool) $user->is_alumni,
            'is_community_admin' => $user->isCommunityAdmin(),
        ];

        if ($withCounts) {
            $base['followers_count'] = $user->followers()->count();
            $base['following_count'] = $user->following()->count();
            $base['posts_count'] = $user->discussions()->count();
            $base['unread_notifications'] = $user->unreadNotificationsCount();
            $base['unread_messages'] = $user->unreadMessagesCount();
        }

        return $base;
    }

    private function formatDiscussion(Discussion $d, ?int $viewerId): array
    {
        $baseUrl = rtrim((string) config('app.url'), '/');
        $mediaUrls = $d->media->map(function ($m) use ($baseUrl) {
            $path = (string) $m->file_path;
            return str_starts_with($path, 'http') ? $path : $baseUrl . '/storage/' . ltrim($path, '/');
        })->values()->all();

        if (empty($mediaUrls) && !empty($d->image_path)) {
            $path = (string) $d->image_path;
            $mediaUrls[] = str_starts_with($path, 'http') ? $path : $baseUrl . '/storage/' . ltrim($path, '/');
        }

        return [
            'id' => $d->id,
            'title' => $d->title,
            'slug' => $d->slug,
            'content' => $d->content,
            'is_pinned' => (bool) $d->is_pinned,
            'shares_count' => (int) $d->shares_count,
            'views_count' => (int) $d->views_count,
            'comments_count' => (int) ($d->comments_count ?? $d->comments()->count()),
            'reactions_count' => (int) ($d->reactions_count ?? $d->reactions()->count()),
            'reposts_count' => (int) ($d->reposts_count ?? $d->reposts()->count()),
            'is_liked' => $viewerId ? $d->reactions->contains('user_id', $viewerId) : false,
            'is_favorited' => $viewerId ? $d->favorites->contains('user_id', $viewerId) : false,
            'is_reposted' => $viewerId ? $d->reposts->contains('user_id', $viewerId) : false,
            'media_urls' => $mediaUrls,
            'user' => $d->user ? [
                'id' => $d->user->id,
                'name' => $d->user->name,
                'username' => $d->user->username,
                'avatar_url' => $d->user->avatar_url,
                'role' => $d->user->role,
                'is_verified' => (bool) $d->user->is_verified,
                'is_alumni' => (bool) $d->user->is_alumni,
            ] : null,
            'community' => $d->community ? [
                'id' => $d->community->id,
                'name' => $d->community->name,
                'slug' => $d->community->slug,
                'category' => $d->community->category,
            ] : null,
            'hashtags' => $d->hashtags->map(fn ($h) => [
                'id' => $h->id,
                'name' => $h->name,
                'slug' => $h->slug,
            ])->values(),
            'poll' => $d->poll ? $this->formatPoll($d->poll, $viewerId) : null,
            'original_discussion' => $d->originalDiscussion ? [
                'id' => $d->originalDiscussion->id,
                'title' => $d->originalDiscussion->title,
                'slug' => $d->originalDiscussion->slug,
                'content' => $d->originalDiscussion->content,
                'user' => $d->originalDiscussion->user ? [
                    'id' => $d->originalDiscussion->user->id,
                    'name' => $d->originalDiscussion->user->name,
                    'username' => $d->originalDiscussion->user->username,
                    'avatar_url' => $d->originalDiscussion->user->avatar_url,
                ] : null,
            ] : null,
            'created_at' => $d->created_at?->toIso8601String(),
            'created_human' => $d->created_at?->diffForHumans(),
        ];
    }

    private function formatPoll(Poll $poll, ?int $viewerId): array
    {
        $totalVotes = (int) $poll->options->sum('votes_count');
        $userVote = $viewerId ? $poll->votes->firstWhere('user_id', $viewerId) : null;

        return [
            'id' => $poll->id,
            'question' => $poll->question,
            'ends_at' => $poll->ends_at?->toIso8601String(),
            'is_ended' => $poll->ends_at ? $poll->ends_at->isPast() : false,
            'total_votes' => $totalVotes,
            'user_voted_option_id' => $userVote?->poll_option_id,
            'options' => $poll->options->map(fn (PollOption $opt) => [
                'id' => $opt->id,
                'label' => $opt->label,
                'votes_count' => (int) $opt->votes_count,
                'percentage' => $totalVotes > 0 ? round(($opt->votes_count / $totalVotes) * 100, 1) : 0,
            ])->values(),
        ];
    }

    private function formatComment(DiscussionComment $c): array
    {
        return [
            'id' => $c->id,
            'discussion_id' => $c->discussion_id,
            'parent_comment_id' => $c->parent_comment_id,
            'content' => $c->content,
            'created_at' => $c->created_at?->toIso8601String(),
            'created_human' => $c->created_at?->diffForHumans(),
            'user' => $c->user ? [
                'id' => $c->user->id,
                'name' => $c->user->name,
                'username' => $c->user->username,
                'avatar_url' => $c->user->avatar_url,
                'role' => $c->user->role,
                'is_verified' => (bool) $c->user->is_verified,
                'is_alumni' => (bool) $c->user->is_alumni,
            ] : null,
            'replies' => $c->relationLoaded('replies')
                ? $c->replies->map(fn (DiscussionComment $r) => $this->formatComment($r))->values()
                : [],
        ];
    }
}
