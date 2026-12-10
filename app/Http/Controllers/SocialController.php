<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\DirectMessage;
use App\Models\Discussion;
use App\Models\ForumNotification;
use App\Models\Hashtag;
use App\Models\User;
use Illuminate\Http\Request;

class SocialController extends Controller
{
    public function explore(Request $request)
    {
        ForumController::ensureDefaultCommunities();
        $q = trim((string) $request->query('q', ''));
        $programFilter = trim((string) $request->query('program', ''));

        $trendingHashtags = Hashtag::orderByDesc('posts_count')->take(10)->get();
        $popularDiscussions = Discussion::with(['user', 'community', 'hashtags'])
            ->withCount(['comments', 'reactions', 'reposts'])
            ->when($q !== '', fn ($query) => $query->where('title', 'like', "%{$q}%")->orWhere('content', 'like', "%{$q}%"))
            ->orderByRaw('(reactions_count * 2 + comments_count * 3 + shares_count * 2 + views_count) DESC')
            ->take(10)
            ->get();

        $allActiveUsers = User::where('is_blocked', false)
            ->when(auth()->check(), fn ($query) => $query->where('id', '!=', auth()->id()))
            ->when($q !== '', fn ($query) => $query->where(fn ($sub) => $sub->where('name', 'like', "%{$q}%")->orWhere('username', 'like', "%{$q}%")))
            ->orderByDesc('is_alumni')
            ->orderByDesc('is_verified')
            ->get();

        $availablePrograms = $allActiveUsers
            ->flatMap(fn (User $u) => collect($u->program_badges ?? [])->pluck('program_name'))
            ->filter()
            ->unique()
            ->sort()
            ->values();

        if ($programFilter !== '') {
            $suggestedUsers = $allActiveUsers->filter(function (User $u) use ($programFilter) {
                return collect($u->program_badges ?? [])->contains(function ($b) use ($programFilter) {
                    return strcasecmp((string) ($b['program_name'] ?? ''), $programFilter) === 0;
                });
            })->values();
        } else {
            $suggestedUsers = $allActiveUsers->take(8);
        }

        $communities = Community::withCount('members')->orderByDesc('members_count')->get();

        return view('social.explore', compact('q', 'programFilter', 'availablePrograms', 'trendingHashtags', 'popularDiscussions', 'suggestedUsers', 'communities'));
    }

    public function hashtag(string $slug)
    {
        $hashtag = Hashtag::where('slug', $slug)->firstOrFail();
        $discussions = $hashtag->discussions()
            ->with(['user', 'community', 'media', 'hashtags', 'poll.options', 'poll.votes', 'comments.user', 'reactions', 'favorites', 'reposts'])
            ->withCount(['comments', 'reactions', 'reposts'])
            ->latest()
            ->paginate(10);

        return view('social.hashtag', compact('hashtag', 'discussions'));
    }

    public function profile(string $username)
    {
        $profileUser = User::where('username', $username)
            ->when(is_numeric($username), fn ($q) => $q->orWhere('id', (int) $username))
            ->firstOrFail();

        $posts = Discussion::where('user_id', $profileUser->id)
            ->with(['user', 'community', 'media', 'hashtags', 'comments.user', 'reactions', 'favorites', 'reposts'])
            ->withCount(['comments', 'reactions', 'reposts'])
            ->latest()
            ->paginate(10);

        $followersCount = $profileUser->followers()->count();
        $followingCount = $profileUser->following()->count();
        $isFollowing = auth()->check() && auth()->user()->isFollowing($profileUser->id);

        return view('social.profile', compact('profileUser', 'posts', 'followersCount', 'followingCount', 'isFollowing'));
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'bio' => 'nullable|string|max:300',
            'location' => 'nullable|string|max:120',
        ]);

        auth()->user()->update($validated);
        return back()->with('success', 'Profil Green Forum Anda berhasil diperbarui.');
    }

    public function toggleFollow(Request $request, int $userId)
    {
        $me = auth()->user();
        if ($me->id === $userId) {
            return back()->with('error', 'Anda tidak dapat mengikuti akun Anda sendiri.');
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

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'following' => $following,
                'followers_count' => $target->followers()->count(),
            ]);
        }

        return back();
    }

    public function communities()
    {
        ForumController::ensureDefaultCommunities();
        $communities = Community::withCount(['members', 'discussions'])->orderByDesc('is_official')->orderBy('name')->get();

        return view('social.communities', compact('communities'));
    }

    public function storeCommunity(Request $request)
    {
        $user = auth()->user();
        if (!$user->isCommunityAdmin()) {
            abort(403, 'Hanya Admin Program atau Super Admin yang dapat membuat komunitas baru.');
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

        return redirect()->route('communities.show', $community->slug)
            ->with('success', 'Komunitas berhasil dibuat & Anda otomatis ditetapkan sebagai Admin Komunitas.');
    }

    public function showCommunity(string $slug)
    {
        $community = Community::withCount('members')->where('slug', $slug)->firstOrFail();
        $discussions = Discussion::where('community_id', $community->id)
            ->with(['user', 'community', 'media', 'hashtags', 'poll.options', 'poll.votes', 'comments.user', 'reactions', 'favorites', 'reposts'])
            ->withCount(['comments', 'reactions', 'reposts'])
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(10);

        return view('social.community_show', compact('community', 'discussions'));
    }

    public function toggleJoinCommunity(int $id)
    {
        $community = Community::findOrFail($id);
        $user = auth()->user();

        if ($community->hasMember($user->id)) {
            $community->members()->detach($user->id);
            $msg = 'Anda telah keluar dari komunitas ' . $community->name . '.';
        } else {
            $role = $user->isCommunityAdmin() ? 'admin' : 'member';
            $community->members()->syncWithoutDetaching([$user->id => ['role' => $role]]);
            $msg = 'Berhasil bergabung ke komunitas ' . $community->name . '!';
        }

        return back()->with('success', $msg);
    }

    public function messages(?int $peerId = null)
    {
        $me = auth()->user();

        $allUsers = User::where('id', '!=', $me->id)
            ->where('is_blocked', false)
            ->get();

        // Hitung pesan masuk belum dibaca & pesan terakhir per kontak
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

        // Urutkan: yang mengirim pesan masuk (unread) & percakapan terbaru di paling atas!
        $contacts = $allUsers->map(function (User $u) use ($unreadBySender, $lastMsgByPeer) {
            $u->unread_dm_count = (int) ($unreadBySender[$u->id] ?? 0);
            $u->last_dm = $lastMsgByPeer[$u->id] ?? null;
            return $u;
        })->sort(function (User $a, User $b) {
            if ($a->unread_dm_count !== $b->unread_dm_count) {
                return $b->unread_dm_count <=> $a->unread_dm_count;
            }
            $aTime = $a->last_dm?->created_at?->timestamp ?? 0;
            $bTime = $b->last_dm?->created_at?->timestamp ?? 0;
            if ($aTime !== $bTime) {
                return $bTime <=> $aTime;
            }
            return strcasecmp($a->name, $b->name);
        })->values()->take(50);

        $activePeer = $peerId ? User::findOrFail($peerId) : $contacts->first();
        $thread = collect();

        if ($activePeer) {
            DirectMessage::where('sender_id', $activePeer->id)
                ->where('recipient_id', $me->id)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);

            // Reset badge unread untuk activePeer setelah dibaca
            $contacts = $contacts->map(function (User $u) use ($activePeer) {
                if ($u->id === $activePeer->id) {
                    $u->unread_dm_count = 0;
                }
                return $u;
            });

            $thread = DirectMessage::where(function ($q) use ($me, $activePeer) {
                $q->where('sender_id', $me->id)->where('recipient_id', $activePeer->id);
            })->orWhere(function ($q) use ($me, $activePeer) {
                $q->where('sender_id', $activePeer->id)->where('recipient_id', $me->id);
            })->orderBy('created_at')->get();
        }

        $isThreadView = !is_null($peerId);
        return view('social.messages', compact('contacts', 'activePeer', 'thread', 'isThreadView'));
    }

    public function sendMessage(Request $request, int $peerId)
    {
        $validated = $request->validate(['body' => 'required|string|max:2000']);
        $peer = User::findOrFail($peerId);

        DirectMessage::create([
            'sender_id' => auth()->id(),
            'recipient_id' => $peer->id,
            'body' => $validated['body'],
        ]);

        ForumNotification::create([
            'user_id' => $peer->id,
            'actor_id' => auth()->id(),
            'type' => 'message',
        ]);

        return redirect()->route('messages.thread', $peer->id);
    }

    public function updateMessage(Request $request, int $messageId)
    {
        $validated = $request->validate(['body' => 'required|string|max:2000']);
        $msg = DirectMessage::findOrFail($messageId);
        if ($msg->sender_id !== auth()->id()) {
            abort(403, 'Anda hanya dapat mengedit pesan Anda sendiri.');
        }

        $msg->update([
            'body' => $validated['body'],
            'edited_at' => now(),
        ]);

        return redirect()->route('messages.thread', $msg->recipient_id)->with('success', 'Pesan berhasil diperbarui.');
    }

    public function deleteMessage(int $messageId)
    {
        $msg = DirectMessage::findOrFail($messageId);
        if ($msg->sender_id !== auth()->id()) {
            abort(403, 'Anda hanya dapat menghapus pesan Anda sendiri.');
        }

        $peerId = $msg->recipient_id;
        $msg->delete();

        return redirect()->route('messages.thread', $peerId)->with('success', 'Pesan berhasil dihapus.');
    }
}
