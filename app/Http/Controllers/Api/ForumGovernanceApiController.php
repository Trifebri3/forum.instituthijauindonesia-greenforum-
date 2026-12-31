<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\DiscussionReaction;
use App\Models\DiscussionReport;
use App\Models\User;
use Illuminate\Http\Request;

class ForumGovernanceApiController extends Controller
{
    private function authorizePortal(Request $request)
    {
        $apiKey = (string) config('services.portal.api_key');
        if ($apiKey !== '' && ! hash_equals($apiKey, (string) $request->header('X-LMS-API-KEY'))) {
            abort(403, 'Unauthorized Portal Governance Key.');
        }
    }

    public static function detectAnomalies(Discussion $d, array $duplicateKeys = []): array
    {
        $reasons = [];
        $score = 0;

        $text = trim(($d->title ?? '') . ' ' . ($d->content ?? ''));
        $lower = mb_strtolower($text);

        if (($d->reports_count ?? 0) > 0) {
            $reasons[] = "Dilaporkan {$d->reports_count}x";
            $score += 40 + ((int) $d->reports_count * 10);
        }

        if (preg_match('/\b(slot|gacor|judi|togel|maxwin|zeus|pinjol|bokep|porn|sex|judol|scatter)\b/i', $lower)) {
            $reasons[] = 'Kata Terindikasi Spam / Terlarang';
            $score += 50;
        }

        if (preg_match('/(https?:\/\/|bit\.ly|tinyurl|wa\.me\/|t\.me\/)/i', $lower)) {
            $reasons[] = 'Mengandung Tautan Eksternal';
            $score += 20;
        }

        $letters = preg_replace('/[^a-zA-Z]/', '', $text) ?? '';
        if (strlen($letters) >= 20) {
            $upper = preg_replace('/[^A-Z]/', '', $letters) ?? '';
            if ((strlen($upper) / strlen($letters)) >= 0.65) {
                $reasons[] = 'Kapital Berlebihan';
                $score += 15;
            }
        }

        if (preg_match('/(.)\1{5,}/u', $text)) {
            $reasons[] = 'Karakter Berulang Tidak Wajar';
            $score += 15;
        }

        $dupKey = ($d->user_id ?? 0) . ':' . md5(mb_strtolower(trim((string) $d->content)));
        if (($duplicateKeys[$dupKey] ?? 0) > 1 && mb_strlen(trim((string) $d->content)) >= 10) {
            $reasons[] = 'Postingan Duplikat Berulang';
            $score += 30;
        }

        return [
            'reasons' => $reasons,
            'score' => $score,
            'is_anomalous' => ! empty($reasons),
        ];
    }

    public function overview(Request $request)
    {
        $this->authorizePortal($request);

        $search = trim((string) $request->query('search_discussion', ''));
        $reportStatus = (string) $request->query('report_status', 'all');

        $allForAnomaly = Discussion::with('user:id,portal_user_id,name,username,email,avatar_url,is_forum_restricted,is_blocked')
            ->withCount(['reactions', 'comments', 'reports', 'reposts'])
            ->latest()
            ->take(200)
            ->get();

        $duplicateKeys = [];
        foreach ($allForAnomaly as $item) {
            $k = ($item->user_id ?? 0) . ':' . md5(mb_strtolower(trim((string) $item->content)));
            $duplicateKeys[$k] = ($duplicateKeys[$k] ?? 0) + 1;
        }

        $mappedAll = $allForAnomaly->map(function (Discussion $d) use ($duplicateKeys) {
            $anomaly = self::detectAnomalies($d, $duplicateKeys);
            $engagement = ($d->reactions_count * 2)
                + ($d->comments_count * 3)
                + ($d->reposts_count * 3)
                + ((int) $d->shares_count * 2);

            return [
                'id' => $d->id,
                'title' => $d->title,
                'slug' => $d->slug,
                'content' => $d->content,
                'shares_count' => (int) $d->shares_count,
                'views_count' => (int) $d->views_count,
                'comments_count' => (int) $d->comments_count,
                'reactions_count' => (int) $d->reactions_count,
                'reports_count' => (int) $d->reports_count,
                'reposts_count' => (int) $d->reposts_count,
                'engagement_score' => $engagement,
                'anomaly_reasons' => $anomaly['reasons'],
                'anomaly_score' => $anomaly['score'],
                'is_anomalous' => $anomaly['is_anomalous'],
                'created_at' => optional($d->created_at)->toIso8601String(),
                'created_at_human' => optional($d->created_at)->diffForHumans(),
                'url' => url('/forum/topic/' . ($d->slug ?: $d->id)),
                'user' => $d->user ? [
                    'id' => $d->user->id,
                    'portal_user_id' => $d->user->portal_user_id,
                    'name' => $d->user->name,
                    'username' => $d->user->username,
                    'email' => $d->user->email,
                    'avatar_url' => $d->user->avatar_url,
                    'is_forum_restricted' => (bool) $d->user->is_forum_restricted,
                    'is_blocked' => (bool) $d->user->is_blocked,
                ] : null,
            ];
        });

        $anomalousDiscussions = $mappedAll
            ->where('is_anomalous', true)
            ->sortByDesc('anomaly_score')
            ->values()
            ->take(15)
            ->all();

        $trendingDiscussions = $mappedAll
            ->sortByDesc('engagement_score')
            ->values()
            ->take(5)
            ->all();

        $discussionsQuery = Discussion::with('user:id,portal_user_id,name,username,email,avatar_url,is_forum_restricted,is_blocked')
            ->withCount(['comments', 'reactions', 'reports', 'reposts'])
            ->latest();

        if ($search !== '') {
            $discussionsQuery->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('content', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $discussions = $discussionsQuery->take(20)->get()->map(function (Discussion $d) use ($duplicateKeys) {
            $anomaly = self::detectAnomalies($d, $duplicateKeys);
            return [
                'id' => $d->id,
                'title' => $d->title,
                'slug' => $d->slug,
                'content' => $d->content,
                'shares_count' => (int) $d->shares_count,
                'comments_count' => (int) $d->comments_count,
                'reactions_count' => (int) $d->reactions_count,
                'reports_count' => (int) $d->reports_count,
                'reposts_count' => (int) $d->reposts_count,
                'anomaly_reasons' => $anomaly['reasons'],
                'is_anomalous' => $anomaly['is_anomalous'],
                'created_at' => optional($d->created_at)->toIso8601String(),
                'created_at_human' => optional($d->created_at)->diffForHumans(),
                'url' => url('/forum/topic/' . ($d->slug ?: $d->id)),
                'user' => $d->user ? [
                    'id' => $d->user->id,
                    'portal_user_id' => $d->user->portal_user_id,
                    'name' => $d->user->name,
                    'email' => $d->user->email,
                    'is_forum_restricted' => (bool) $d->user->is_forum_restricted,
                    'is_blocked' => (bool) $d->user->is_blocked,
                ] : null,
            ];
        })->values()->all();

        $reportsQuery = DiscussionReport::with([
            'user:id,name,email',
            'discussion:id,title,slug,user_id',
            'discussion.user:id,name,email',
            'actionAdmin:id,name',
        ])->latest();

        if ($reportStatus !== 'all') {
            $reportsQuery->where('status', $reportStatus);
        }

        $reports = $reportsQuery->take(20)->get()->map(fn (DiscussionReport $r) => [
            'id' => $r->id,
            'reason' => $r->reason,
            'status' => $r->status,
            'action_taken' => $r->admin_notes,
            'created_at_human' => optional($r->created_at)->diffForHumans(),
            'reporter' => $r->user ? ['id' => $r->user->id, 'name' => $r->user->name, 'email' => $r->user->email] : null,
            'discussion' => $r->discussion ? [
                'id' => $r->discussion->id,
                'title' => $r->discussion->title,
                'url' => url('/forum/topic/' . ($r->discussion->slug ?: $r->discussion->id)),
                'author' => $r->discussion->user ? ['id' => $r->discussion->user->id, 'name' => $r->discussion->user->name] : null,
            ] : null,
            'action_admin' => $r->actionAdmin ? ['name' => $r->actionAdmin->name] : null,
        ])->values()->all();

        $recentComments = DiscussionComment::with(['user:id,name,email', 'discussion:id,title,slug'])
            ->latest()
            ->take(10)
            ->get()
            ->map(fn (DiscussionComment $c) => [
                'id' => $c->id,
                'content' => $c->content,
                'created_at_human' => optional($c->created_at)->diffForHumans(),
                'user' => $c->user ? ['id' => $c->user->id, 'name' => $c->user->name] : null,
                'discussion' => $c->discussion ? [
                    'id' => $c->discussion->id,
                    'title' => $c->discussion->title,
                    'url' => url('/forum/topic/' . ($c->discussion->slug ?: $c->discussion->id)),
                ] : null,
            ])->values()->all();

        $moderatedUsers = User::where('is_forum_restricted', true)
            ->orWhere('is_blocked', true)
            ->latest()
            ->take(15)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'portal_user_id' => $u->portal_user_id,
                'name' => $u->name,
                'email' => $u->email,
                'is_forum_restricted' => (bool) $u->is_forum_restricted,
                'is_blocked' => (bool) $u->is_blocked,
            ])->values()->all();

        return response()->json([
            'status' => 'success',
            'data' => [
                'kpis' => [
                    'total_discussions' => Discussion::count(),
                    'total_comments' => DiscussionComment::count(),
                    'total_reactions' => DiscussionReaction::count(),
                    'total_shares' => (int) Discussion::sum('shares_count'),
                    'pending_reports' => DiscussionReport::where('status', 'pending')->count(),
                    'restricted_users_count' => User::where('is_forum_restricted', true)->count(),
                    'blocked_users_count' => User::where('is_blocked', true)->count(),
                    'anomalous_count' => count($anomalousDiscussions),
                ],
                'trending_discussions' => $trendingDiscussions,
                'anomalous_discussions' => $anomalousDiscussions,
                'reports' => $reports,
                'discussions' => $discussions,
                'recent_comments' => $recentComments,
                'moderated_users' => $moderatedUsers,
            ],
        ]);
    }

    public function takedownDiscussion(Request $request, int $id)
    {
        $this->authorizePortal($request);
        $discussion = Discussion::findOrFail($id);
        $title = $discussion->title;

        DiscussionReport::where('discussion_id', $discussion->id)->update([
            'status' => 'action_taken',
            'admin_notes' => 'Diskusi di-takedown oleh Super Admin Portal',
        ]);

        $discussion->delete();

        return response()->json(['status' => 'success', 'message' => "Diskusi '{$title}' berhasil di-takedown dari Green Forum."]);
    }

    public function takedownComment(Request $request, int $id)
    {
        $this->authorizePortal($request);
        $comment = DiscussionComment::findOrFail($id);
        $comment->delete();

        return response()->json(['status' => 'success', 'message' => 'Komentar berhasil di-takedown dari Green Forum.']);
    }

    public function resolveReport(Request $request, int $id)
    {
        $this->authorizePortal($request);
        $report = DiscussionReport::findOrFail($id);
        $report->update([
            'status' => $request->input('status', 'resolved'),
            'admin_notes' => $request->input('action_taken', 'Laporan ditinjau oleh Super Admin Portal'),
        ]);

        return response()->json(['status' => 'success', 'message' => 'Laporan Green Forum berhasil diperbarui.']);
    }

    public function toggleRestrictUser(Request $request, int $id)
    {
        $this->authorizePortal($request);
        $user = User::findOrFail($id);
        $user->is_forum_restricted = ! $user->is_forum_restricted;
        $user->save();

        return response()->json([
            'status' => 'success',
            'is_forum_restricted' => (bool) $user->is_forum_restricted,
            'message' => "Status pembatasan akun {$user->name} di Green Forum diperbarui.",
        ]);
    }

    public function toggleBlockUser(Request $request, int $id)
    {
        $this->authorizePortal($request);
        $user = User::findOrFail($id);
        $user->is_blocked = ! $user->is_blocked;
        $user->save();

        return response()->json([
            'status' => 'success',
            'is_blocked' => (bool) $user->is_blocked,
            'message' => "Status blokir akun {$user->name} di Green Forum diperbarui.",
        ]);
    }
}
