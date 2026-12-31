<?php

namespace App\Http\Controllers;

use App\Models\Community;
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
use App\Services\SpamGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ForumController extends Controller
{
    public static function ensureDefaultCommunities(): void
    {
        if (Community::count() > 0) {
            return;
        }

        $defaults = [
            ['name' => 'Climate & Environment', 'category' => 'Climate Change & Sustainability', 'description' => 'Diskusi aksi iklim, pelestarian ekosistem, dan krisis lingkungan.'],
            ['name' => 'Green Technology', 'category' => 'Environmental Technology', 'description' => 'Inovasi teknologi ramah lingkungan, AI untuk alam, dan solusi digital hijau.'],
            ['name' => 'Sustainable Agriculture', 'category' => 'Agriculture & Food Security', 'description' => 'Pertanian regeneratif, ketahanan pangan, dan agroekologi.'],
            ['name' => 'Youth Movement', 'category' => 'Education & Youth Development', 'description' => 'Ruang kolaborasi pemuda, kepemimpinan hijau, dan gerakan kampus/daerah.'],
            ['name' => 'Renewable Energy', 'category' => 'Energy & Renewable Resources', 'description' => 'Transisi energi bersih, surya, hidro, dan efisiensi energi.'],
            ['name' => 'Circular Economy', 'category' => 'Innovation & Entrepreneurship', 'description' => 'Zero waste, daur ulang kreatif, dan kewirausahaan sosial hijau.'],
            ['name' => 'Environmental Education', 'category' => 'Policy & Governance', 'description' => 'Edukasi publik, advokasi kebijakan hijau, dan literasi lingkungan.'],
        ];

        foreach ($defaults as $item) {
            Community::firstOrCreate(
                ['slug' => Str::slug($item['name'])],
                array_merge($item, ['is_official' => true])
            );
        }
    }

    public function index(Request $request)
    {
        self::ensureDefaultCommunities();

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'for_you');

        $query = Discussion::with([
            'user',
            'community',
            'media',
            'hashtags',
            'poll.options',
            'poll.votes',
            'originalDiscussion.user',
            'comments.user',
            'comments.replies.user',
            'reactions',
            'favorites',
            'reposts',
        ])->withCount(['comments', 'reactions', 'reposts']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%");
            });
        }

        if ($filter === 'following' && auth()->check()) {
            $followingIds = auth()->user()->following()->pluck('users.id');
            $communityIds = auth()->user()->communities()->pluck('communities.id');
            $query->where(function ($q) use ($followingIds, $communityIds) {
                $q->whereIn('user_id', $followingIds)
                    ->orWhereIn('community_id', $communityIds)
                    ->orWhere('user_id', auth()->id());
            })->latest();
        } elseif ($filter === 'trending') {
            $query->orderByRaw('(reactions_count * 2 + comments_count * 3 + shares_count * 2 + views_count) DESC');
        } elseif ($filter === 'bookmarked' && auth()->check()) {
            $query->whereHas('favorites', fn ($q) => $q->where('user_id', auth()->id()))->latest();
        } elseif ($filter === 'mine' && auth()->check()) {
            $query->where('user_id', auth()->id())->latest();
        } else {
            // For You: gabungkan diskusi terbaru dengan skor interaksi
            $query->orderByDesc('is_pinned')->latest();
        }

        $discussions = $query->paginate(10)->withQueryString();

        $trendingHashtags = Hashtag::orderByDesc('posts_count')->take(5)->get();
        $suggestedCommunities = Community::withCount('members')->take(5)->get();
        $suggestedUsers = User::where('is_blocked', false)
            ->when(auth()->check(), fn ($q) => $q->where('id', '!=', auth()->id()))
            ->orderByDesc('is_verified')
            ->take(5)
            ->get();
        $communities = Community::orderBy('name')->get();

        return view('forum.index', compact(
            'discussions',
            'search',
            'filter',
            'trendingHashtags',
            'suggestedCommunities',
            'suggestedUsers',
            'communities'
        ));
    }

    public function showPublicTopic(string $slugOrId)
    {
        $discussion = Discussion::with([
            'user',
            'community',
            'media',
            'hashtags',
            'poll.options',
            'poll.votes',
            'originalDiscussion.user',
            'comments.user',
            'comments.replies.user',
            'reactions',
            'favorites',
            'reposts',
        ])
            ->where('slug', $slugOrId)
            ->when(is_numeric($slugOrId), fn ($q) => $q->orWhere('id', (int) $slugOrId))
            ->firstOrFail();

        $discussion->increment('views_count');

        return view('forum.show', compact('discussion'));
    }

    public function storeDiscussion(Request $request)
    {
        $user = auth()->user();
        if ($user->isForumRestricted() || $user->is_blocked) {
            return back()->with('error', 'Akun Anda sedang dibatasi dari membuat topik baru di Green Forum.');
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
            return back()->with('error', $spamError)->withInput();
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

        // Simpan multi-gambar bila ada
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

        // Ekstrak #hashtag otomatis
        self::syncHashtags($discussion, $validated['title'] . ' ' . $validated['content']);

        // Deteksi @mention & kirim notifikasi
        self::notifyMentions($discussion, $validated['content'], $user->id);

        // Buat Polling bila diisi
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

        return back()->with('success', 'Topik diskusi berhasil dipublikasikan.');
    }

    public static function syncHashtags(Discussion $discussion, string $text): void
    {
        preg_match_all('/#([A-Za-z0-9_]{2,50})/u', $text, $matches);
        $tags = array_unique($matches[1] ?? []);
        $tagIds = [];

        foreach ($tags as $rawTag) {
            $slug = Str::slug($rawTag);
            if ($slug === '') {
                continue;
            }
            $tag = Hashtag::firstOrCreate(
                ['slug' => $slug],
                ['name' => $rawTag, 'posts_count' => 0]
            );
            $tagIds[] = $tag->id;
        }

        if (!empty($tagIds)) {
            $discussion->hashtags()->syncWithoutDetaching($tagIds);
            Hashtag::whereIn('id', $tagIds)->each(function (Hashtag $h) {
                $h->update(['posts_count' => $h->discussions()->count()]);
            });
        }
    }

    public static function notifyMentions(Discussion $discussion, string $text, int $actorId): void
    {
        preg_match_all('/@([A-Za-z0-9_.-]{2,40})/u', $text, $matches);
        $usernames = array_unique($matches[1] ?? []);
        if (empty($usernames)) {
            return;
        }

        $mentionedUsers = User::whereIn('username', $usernames)
            ->where('id', '!=', $actorId)
            ->get();

        foreach ($mentionedUsers as $mu) {
            ForumNotification::create([
                'user_id' => $mu->id,
                'actor_id' => $actorId,
                'discussion_id' => $discussion->id,
                'type' => 'mention',
            ]);
        }
    }

    public function votePoll(Request $request, int $pollId)
    {
        $request->validate(['poll_option_id' => 'required|integer|exists:poll_options,id']);
        $poll = Poll::with('options')->findOrFail($pollId);
        $option = PollOption::where('poll_id', $poll->id)->findOrFail((int) $request->poll_option_id);

        $already = PollVote::where('poll_id', $poll->id)->where('user_id', auth()->id())->first();
        if ($already) {
            return back()->with('error', 'Anda sudah memberikan suara pada polling ini.');
        }

        DB::transaction(function () use ($poll, $option) {
            PollVote::create([
                'poll_id' => $poll->id,
                'poll_option_id' => $option->id,
                'user_id' => auth()->id(),
            ]);
            $option->increment('votes_count');
        });

        return back()->with('success', 'Suara polling Anda tercatat!');
    }

    public function togglePin(int $discussionId)
    {
        $user = auth()->user();
        if (!$user->isCommunityAdmin()) {
            abort(403, 'Hanya Admin Komunitas / Admin Program yang dapat menyematkan topik.');
        }

        $discussion = Discussion::findOrFail($discussionId);
        $discussion->update(['is_pinned' => !$discussion->is_pinned]);

        return back()->with('success', $discussion->is_pinned ? 'Topik disematkan!' : 'Sematkan topik dilepas.');
    }

    public function storeComment(Request $request, int $discussionId)
    {
        $user = auth()->user();
        if ($user->isForumRestricted() || $user->is_blocked) {
            return back()->with('error', 'Akun Anda sedang dibatasi dari mengirim komentar.');
        }

        $validated = $request->validate([
            'content' => 'required|string|max:3000',
            'parent_comment_id' => 'nullable|integer|exists:discussion_comments,id',
        ]);

        $discussion = Discussion::findOrFail($discussionId);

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
                'discussion_id' => $discussion->id,
                'comment_id' => $comment->id,
                'type' => 'comment',
            ]);
        }

        if ($comment->parent_comment_id) {
            $parent = DiscussionComment::find($comment->parent_comment_id);
            if ($parent && $parent->user_id !== $user->id && $parent->user_id !== $discussion->user_id) {
                ForumNotification::create([
                    'user_id' => $parent->user_id,
                    'actor_id' => $user->id,
                    'discussion_id' => $discussion->id,
                    'comment_id' => $comment->id,
                    'type' => 'reply',
                ]);
            }
        }

        return back()->with('success', 'Komentar berhasil ditambahkan.');
    }

    public function toggleReaction(Request $request, int $discussionId)
    {
        $user = auth()->user();
        $type = $request->input('type', 'like');
        $discussion = Discussion::findOrFail($discussionId);

        $existing = DiscussionReaction::where('discussion_id', $discussion->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            if ($existing->type === $type) {
                $existing->delete();
                $active = false;
            } else {
                $existing->update(['type' => $type]);
                $active = true;
            }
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
                    'discussion_id' => $discussion->id,
                    'type' => 'reaction',
                ]);
            }
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'active' => $active,
                'reactions_count' => $discussion->reactions()->count(),
            ]);
        }

        return back();
    }

    public function repostDiscussion(Request $request, int $discussionId)
    {
        $user = auth()->user();
        if ($user->isForumRestricted() || $user->is_blocked) {
            return back()->with('error', 'Akun Anda sedang dibatasi.');
        }

        $original = Discussion::findOrFail($discussionId);

        Discussion::create([
            'user_id' => $user->id,
            'repost_of_id' => $original->id,
            'community_id' => $original->community_id,
            'title' => 'Repost: ' . $original->title,
            'content' => trim((string) $request->input('quote', '')) ?: $original->content,
        ]);

        if ($original->user_id !== $user->id) {
            ForumNotification::create([
                'user_id' => $original->user_id,
                'actor_id' => $user->id,
                'discussion_id' => $original->id,
                'type' => 'repost',
            ]);
        }

        return back()->with('success', 'Diskusi berhasil diposting ulang.');
    }

    public function toggleFavorite(Request $request, int $discussionId)
    {
        $user = auth()->user();
        $discussion = Discussion::findOrFail($discussionId);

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

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['status' => 'success', 'favorited' => $favorited]);
        }

        return back();
    }

    public function reportDiscussion(Request $request, int $discussionId)
    {
        $validated = $request->validate([
            'reason' => 'required|string|min:5|max:1000',
        ]);

        $discussion = Discussion::findOrFail($discussionId);

        DiscussionReport::create([
            'discussion_id' => $discussion->id,
            'user_id' => auth()->id(),
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Laporan konten telah dikirim ke tim moderator.');
    }

    public function recordShare(int $discussionId)
    {
        $discussion = Discussion::findOrFail($discussionId);
        $discussion->increment('shares_count');

        return response()->json([
            'status' => 'success',
            'shares_count' => $discussion->shares_count,
        ]);
    }

    public function updateDiscussion(Request $request, int $discussionId)
    {
        $discussion = Discussion::findOrFail($discussionId);
        $user = auth()->user();

        if ($discussion->user_id !== $user->id && !$user->isCommunityAdmin()) {
            abort(403, 'Anda tidak berhak mengubah topik ini.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string|max:10000',
        ]);

        $discussion->update($validated);
        return back()->with('success', 'Topik diskusi berhasil diperbarui.');
    }

    public function destroyDiscussion(int $discussionId)
    {
        $discussion = Discussion::findOrFail($discussionId);
        $user = auth()->user();

        if ($discussion->user_id !== $user->id && !$user->isCommunityAdmin()) {
            abort(403, 'Anda tidak berhak menghapus topik ini.');
        }

        $discussion->delete();
        return back()->with('success', 'Topik diskusi berhasil dihapus.');
    }

    public function destroyComment(int $commentId)
    {
        $comment = DiscussionComment::findOrFail($commentId);
        $user = auth()->user();

        if ($comment->user_id !== $user->id && !$user->isCommunityAdmin()) {
            abort(403, 'Anda tidak berhak menghapus komentar ini.');
        }

        $comment->delete();
        return back()->with('success', 'Komentar berhasil dihapus.');
    }
}
