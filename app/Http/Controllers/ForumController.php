<?php

namespace App\Http\Controllers;

use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\DiscussionFavorite;
use App\Models\DiscussionReaction;
use App\Models\DiscussionReport;
use App\Models\ForumNotification;
use Illuminate\Http\Request;

class ForumController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'latest');

        $query = Discussion::with([
            'user',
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

        if ($filter === 'trending') {
            $query->orderByRaw('(reactions_count * 2 + comments_count * 3 + shares_count * 2) DESC');
        } elseif ($filter === 'bookmarked' && auth()->check()) {
            $query->whereHas('favorites', fn ($q) => $q->where('user_id', auth()->id()));
        } elseif ($filter === 'mine' && auth()->check()) {
            $query->where('user_id', auth()->id())->latest();
        } else {
            $query->latest();
        }

        $discussions = $query->paginate(10)->withQueryString();

        return view('forum.index', compact('discussions', 'search', 'filter'));
    }

    public function showPublicTopic(string $slugOrId)
    {
        $discussion = Discussion::with([
            'user',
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
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('forum_media', 'public');
        }

        Discussion::create([
            'user_id' => $user->id,
            'title' => $validated['title'],
            'content' => $validated['content'],
            'image_path' => $imagePath,
        ]);

        return back()->with('success', 'Topik diskusi berhasil dipublikasikan.');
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

    public function destroyDiscussion(int $discussionId)
    {
        $discussion = Discussion::findOrFail($discussionId);
        $user = auth()->user();

        if ($discussion->user_id !== $user->id && !$user->isAdmin()) {
            abort(403, 'Anda tidak berhak menghapus topik ini.');
        }

        $discussion->delete();
        return back()->with('success', 'Topik diskusi berhasil dihapus.');
    }
}
