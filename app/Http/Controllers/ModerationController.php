<?php

namespace App\Http\Controllers;

use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\DiscussionReaction;
use App\Models\DiscussionReport;
use App\Models\User;
use Illuminate\Http\Request;

class ModerationController extends Controller
{
    private function ensureAdmin(): void
    {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            abort(403, 'Akses khusus moderator / administrator Green Forum.');
        }
    }

    public function index(Request $request)
    {
        $this->ensureAdmin();

        $totalDiscussions = Discussion::count();
        $totalComments = DiscussionComment::count();
        $totalReactions = DiscussionReaction::count();
        $totalShares = (int) Discussion::sum('shares_count');
        $pendingReports = DiscussionReport::where('status', 'pending')->count();
        $restrictedUsersCount = User::where('is_forum_restricted', true)->count();

        $trendingDiscussions = Discussion::with('user')
            ->withCount(['reactions', 'comments', 'reposts'])
            ->get()
            ->map(function ($d) {
                $d->engagement_score = ($d->reactions_count * 2)
                    + ($d->comments_count * 3)
                    + ($d->reposts_count * 3)
                    + ((int) $d->shares_count * 2);
                return $d;
            })
            ->sortByDesc('engagement_score')
            ->take(5);

        $reportStatus = $request->get('report_status', 'all');
        $search = trim((string) $request->query('q', ''));

        $reportsQuery = DiscussionReport::with(['user', 'discussion.user', 'actionAdmin'])->latest();
        if ($reportStatus !== 'all') {
            $reportsQuery->where('status', $reportStatus);
        }
        $reports = $reportsQuery->paginate(8, ['*'], 'reports_page')->withQueryString();

        $discussionsQuery = Discussion::with(['user', 'community'])
            ->withCount(['comments', 'reactions', 'reports'])
            ->latest();

        if ($search !== '') {
            $discussionsQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $discussions = $discussionsQuery->paginate(15, ['*'], 'discussions_page')
            ->withQueryString();

        $usersQuery = User::withCount('discussions')->latest();
        if ($search !== '') {
            $usersQuery->where(fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")->orWhere('username', 'like', "%{$search}%"));
        }
        $recentUsers = $usersQuery->take(15)->get();

        $moderatedUsers = User::where('is_forum_restricted', true)
            ->orWhere('is_blocked', true)
            ->get();

        return view('moderation.index', compact(
            'totalDiscussions',
            'totalComments',
            'totalReactions',
            'totalShares',
            'pendingReports',
            'restrictedUsersCount',
            'trendingDiscussions',
            'reports',
            'reportStatus',
            'search',
            'discussions',
            'recentUsers',
            'moderatedUsers'
        ));
    }

    public function resolveReport(Request $request, int $id)
    {
        $this->ensureAdmin();

        $validated = $request->validate([
            'status' => 'required|in:resolved,dismissed',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $report = DiscussionReport::findOrFail($id);
        $report->update([
            'status' => $validated['status'],
            'action_admin_id' => auth()->id(),
            'admin_notes' => $validated['admin_notes'] ?? null,
        ]);

        return back()->with('success', 'Status laporan berhasil diperbarui.');
    }

    public function takedownDiscussion(int $id)
    {
        $this->ensureAdmin();
        Discussion::findOrFail($id)->delete();
        return back()->with('success', 'Topik diskusi berhasil ditakedown.');
    }

    public function takedownComment(int $id)
    {
        $this->ensureAdmin();
        DiscussionComment::findOrFail($id)->delete();
        return back()->with('success', 'Komentar berhasil ditakedown.');
    }

    public function toggleRestrictUser(int $id)
    {
        $this->ensureAdmin();
        $user = User::findOrFail($id);
        $user->update(['is_forum_restricted' => !$user->is_forum_restricted]);

        return back()->with('success', 'Status pembatasan forum pengguna berhasil diperbarui.');
    }

    public function toggleBlockUser(int $id)
    {
        $this->ensureAdmin();
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak dapat memblokir akun sendiri.');
        }
        $user->update(['is_blocked' => !$user->is_blocked]);

        return back()->with('success', $user->is_blocked ? 'Pengguna diblokir.' : 'Blokir pengguna dibuka.');
    }

    public function banAndPurgeUser(int $id)
    {
        $this->ensureAdmin();
        $user = User::findOrFail($id);
        if ($user->id === auth()->id() || $user->isAdmin()) {
            return back()->with('error', 'Tidak dapat memblokir/purge akun admin.');
        }

        Discussion::where('user_id', $user->id)->delete();
        DiscussionComment::where('user_id', $user->id)->delete();
        $user->update([
            'is_blocked' => true,
            'is_forum_restricted' => true,
        ]);

        return back()->with('success', "Akun {$user->name} diblokir permanen & seluruh postingan/komentarnya telah dihapus.");
    }
}
