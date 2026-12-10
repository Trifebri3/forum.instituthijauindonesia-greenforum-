<?php

namespace App\Console\Commands;

use App\Models\Discussion;
use App\Models\DiscussionComment;
use App\Models\DiscussionFavorite;
use App\Models\DiscussionReaction;
use App\Models\DiscussionReport;
use App\Models\ForumNotification;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MigratePortalForumData extends Command
{
    protected $signature = 'forum:migrate-from-portal {--source=portal_mysql : Nama koneksi database Portal} {--dry-run : Simulasi tanpa menyimpan perubahan}';
    protected $description = 'Migrasi data historis Green Forum dari DB Portal ke DB terisolasi beserta verifikasi integritas.';

    public function handle(): int
    {
        $sourceConn = (string) $this->option('source');
        $dryRun = (bool) $this->option('dry-run');

        $this->info("Memulai migrasi data Green Forum dari koneksi [{$sourceConn}]" . ($dryRun ? ' (DRY-RUN)' : '') . '...');

        $source = DB::connection($sourceConn);

        $portalDiscussions = $source->table('discussions')->orderBy('id')->get();
        $portalComments = $source->table('discussion_comments')->orderBy('id')->get();
        $portalReactions = $source->table('discussion_reactions')->orderBy('id')->get();
        $portalFavorites = $source->table('discussion_favorites')->orderBy('id')->get();
        $portalReports = $source->table('discussion_reports')->orderBy('id')->get();

        // Tarik SELURUH akun terdaftar di Portal agar semua user otomatis ada & bisa diakses di Green Forum
        $portalUsers = $source->table('users')->orderBy('id')->get();
        $userIds = $portalUsers->pluck('id');
        $portalProfiles = $source->getSchemaBuilder()->hasTable('user_profiles')
            ? $source->table('user_profiles')->whereIn('user_id', $userIds)->pluck('profile_photo_path', 'user_id')
            : collect();
        $verifiedUserIds = $source->getSchemaBuilder()->hasTable('user_verifications')
            ? $source->table('user_verifications')->whereIn('user_id', $userIds)->where('status', 'approved')->pluck('user_id')->flip()
            : collect();
        $portalBaseUrl = rtrim((string) config('services.portal.url', 'https://program.instituthijauindonesia.or.id'), '/');

        if ($dryRun) {
            $this->table(['Entitas', 'Jumlah di Portal'], [
                ['Seluruh Akun Portal', $portalUsers->count()],
                ['Discussions', $portalDiscussions->count()],
                ['Comments', $portalComments->count()],
                ['Reactions', $portalReactions->count()],
                ['Favorites', $portalFavorites->count()],
                ['Reports', $portalReports->count()],
            ]);
            $this->info('Dry-run selesai. Tidak ada perubahan yang ditulis.');
            return self::SUCCESS;
        }

        \App\Http\Controllers\ForumController::ensureDefaultCommunities();
        $allCommunityIds = \App\Models\Community::pluck('id');

        $userMap = [];
        $discussionMap = [];
        $commentMap = [];

        DB::transaction(function () use (
            $portalUsers,
            $portalProfiles,
            $verifiedUserIds,
            $portalBaseUrl,
            $allCommunityIds,
            $portalDiscussions,
            $portalComments,
            $portalReactions,
            $portalFavorites,
            $portalReports,
            &$userMap,
            &$discussionMap,
            &$commentMap
        ) {
            foreach ($portalUsers as $pu) {
                $profilePhoto = $portalProfiles->get($pu->id);
                $avatarUrl = null;
                if (!empty($profilePhoto)) {
                    $avatarUrl = str_starts_with($profilePhoto, 'http')
                        ? $profilePhoto
                        : $portalBaseUrl . '/storage/' . ltrim($profilePhoto, '/');
                } elseif (!empty($pu->avatar)) {
                    $avatarUrl = str_starts_with($pu->avatar, 'http')
                        ? $pu->avatar
                        : $portalBaseUrl . '/storage/' . ltrim($pu->avatar, '/');
                }

                $role = $pu->status ?? 'Peserta';
                $isAdminRole = in_array($role, ['Admin', 'Super Admin', 'Admin Program'], true);
                $isVerified = $verifiedUserIds->has($pu->id) || $isAdminRole;

                $local = User::where('portal_user_id', $pu->id)->orWhere('email', $pu->email)->first();
                if (!$local) {
                    $local = User::create([
                        'portal_user_id' => $pu->id,
                        'name' => $pu->name,
                        'email' => $pu->email,
                        'avatar_url' => $avatarUrl,
                        'is_verified' => $isVerified,
                        'is_forum_restricted' => (bool) ($pu->is_forum_restricted ?? false),
                        'is_blocked' => (bool) ($pu->is_blocked ?? false),
                        'role' => $role,
                        'password' => Hash::make(Str::random(32)),
                    ]);
                } else {
                    $updateData = [
                        'portal_user_id' => $pu->id,
                        'name' => $pu->name,
                        'avatar_url' => $avatarUrl ?? $local->avatar_url,
                        'is_verified' => $isVerified || $local->is_verified,
                        'is_forum_restricted' => (bool) ($pu->is_forum_restricted ?? false),
                        'is_blocked' => (bool) ($pu->is_blocked ?? false),
                        'role' => $role,
                    ];
                    if (empty($local->username)) {
                        $base = substr(Str::slug((string) $pu->name, '') ?: 'user', 0, 24);
                        $candidate = $base;
                        $i = 1;
                        while (User::where('username', $candidate)->where('id', '!=', $local->id)->exists()) {
                            $candidate = $base . $i++;
                        }
                        $updateData['username'] = $candidate;
                    }
                    $local->update($updateData);
                }

                if ($local->isCommunityAdmin()) {
                    foreach ($allCommunityIds as $cid) {
                        $local->communities()->syncWithoutDetaching([$cid => ['role' => 'admin']]);
                    }
                }
                $userMap[$pu->id] = $local->id;
            }

            // Pass 1: discussions tanpa repost_of_id
            foreach ($portalDiscussions as $pd) {
                $localUserId = $userMap[$pd->user_id] ?? null;
                if (!$localUserId) {
                    continue;
                }
                $disc = Discussion::firstOrCreate(
                    ['slug' => $pd->slug ?: ('topik-' . $pd->id)],
                    [
                        'user_id' => $localUserId,
                        'title' => $pd->title,
                        'content' => $pd->content,
                        'shares_count' => (int) ($pd->shares_count ?? 0),
                        'created_at' => $pd->created_at,
                        'updated_at' => $pd->updated_at,
                    ]
                );
                $discussionMap[$pd->id] = $disc->id;
            }

            // Pass 2: tautkan repost_of_id
            foreach ($portalDiscussions as $pd) {
                if (!empty($pd->repost_of_id) && isset($discussionMap[$pd->id], $discussionMap[$pd->repost_of_id])) {
                    Discussion::where('id', $discussionMap[$pd->id])
                        ->update(['repost_of_id' => $discussionMap[$pd->repost_of_id]]);
                }
            }

            // Comments (Pass 1 root, Pass 2 parent_comment_id)
            foreach ($portalComments as $pc) {
                if (!isset($discussionMap[$pc->discussion_id], $userMap[$pc->user_id])) {
                    continue;
                }
                $c = DiscussionComment::create([
                    'discussion_id' => $discussionMap[$pc->discussion_id],
                    'user_id' => $userMap[$pc->user_id],
                    'content' => $pc->content,
                    'created_at' => $pc->created_at,
                    'updated_at' => $pc->updated_at,
                ]);
                $commentMap[$pc->id] = $c->id;
            }

            foreach ($portalComments as $pc) {
                if (!empty($pc->parent_comment_id) && isset($commentMap[$pc->id], $commentMap[$pc->parent_comment_id])) {
                    DiscussionComment::where('id', $commentMap[$pc->id])
                        ->update(['parent_comment_id' => $commentMap[$pc->parent_comment_id]]);
                }
            }

            foreach ($portalReactions as $pr) {
                if (!isset($discussionMap[$pr->discussion_id], $userMap[$pr->user_id])) {
                    continue;
                }
                DiscussionReaction::firstOrCreate([
                    'discussion_id' => $discussionMap[$pr->discussion_id],
                    'user_id' => $userMap[$pr->user_id],
                ], ['type' => $pr->type ?? 'like']);
            }

            foreach ($portalFavorites as $pf) {
                if (!isset($discussionMap[$pf->discussion_id], $userMap[$pf->user_id])) {
                    continue;
                }
                DiscussionFavorite::firstOrCreate([
                    'discussion_id' => $discussionMap[$pf->discussion_id],
                    'user_id' => $userMap[$pf->user_id],
                ]);
            }

            foreach ($portalReports as $prep) {
                if (!isset($discussionMap[$prep->discussion_id], $userMap[$prep->user_id])) {
                    continue;
                }
                DiscussionReport::create([
                    'discussion_id' => $discussionMap[$prep->discussion_id],
                    'user_id' => $userMap[$prep->user_id],
                    'reason' => $prep->reason,
                    'status' => $prep->status ?? 'pending',
                    'action_admin_id' => !empty($prep->action_admin_id) ? ($userMap[$prep->action_admin_id] ?? null) : null,
                    'admin_notes' => $prep->admin_notes ?? null,
                ]);
            }
        });

        // Verifikasi integritas pasca-migrasi
        $orphanComments = DiscussionComment::whereDoesntHave('discussion')->orWhereDoesntHave('user')->count();
        $this->table(['Entitas', 'Sumber Portal', 'Hasil Forum Standalone'], [
            ['Discussions', $portalDiscussions->count(), Discussion::count()],
            ['Comments', $portalComments->count(), DiscussionComment::count()],
            ['Reactions', $portalReactions->count(), DiscussionReaction::count()],
            ['Favorites', $portalFavorites->count(), DiscussionFavorite::count()],
            ['Reports', $portalReports->count(), DiscussionReport::count()],
        ]);

        if ($orphanComments > 0) {
            $this->error("Peringatan integritas: ditemukan {$orphanComments} komentar yatim!");
            return self::FAILURE;
        }

        $this->info('Migrasi dan verifikasi integritas data Green Forum selesai dengan sukses.');
        return self::SUCCESS;
    }
}
