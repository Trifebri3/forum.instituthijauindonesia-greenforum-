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
        $verifTable = $source->getSchemaBuilder()->hasTable('account_verifications')
            ? 'account_verifications'
            : ($source->getSchemaBuilder()->hasTable('user_verifications') ? 'user_verifications' : null);
        $verifiedUserIds = $verifTable
            ? $source->table($verifTable)->whereIn('user_id', $userIds)->whereIn('status', ['verified', 'approved'])->pluck('user_id')->flip()
            : collect();

        $spatieRolesByUser = collect();
        if ($source->getSchemaBuilder()->hasTable('model_has_roles') && $source->getSchemaBuilder()->hasTable('roles')) {
            $spatieRolesByUser = $source->table('model_has_roles')
                ->join('roles', 'model_has_roles.role_id', '=', 'roles.id')
                ->whereIn('model_has_roles.model_id', $userIds)
                ->select('model_has_roles.model_id as user_id', 'roles.name as role_name')
                ->get()
                ->groupBy('user_id');
        }

        $alumniByUser = collect();
        if ($source->getSchemaBuilder()->hasTable('user_alumni') && $source->getSchemaBuilder()->hasTable('alumni_programs')) {
            $alumniByUser = $source->table('user_alumni')
                ->leftJoin('alumni_programs', 'user_alumni.alumni_program_id', '=', 'alumni_programs.id')
                ->leftJoin('programs', 'alumni_programs.program_id', '=', 'programs.id')
                ->whereIn('user_alumni.user_id', $userIds)
                ->where('user_alumni.verification_status', 'approved')
                ->select(
                    'user_alumni.user_id',
                    'programs.id as program_id',
                    DB::raw('COALESCE(programs.name, alumni_programs.name) as program_name'),
                    'programs.theme_color',
                    'alumni_programs.year as graduation_year'
                )
                ->get()
                ->groupBy('user_id');
        }

        $regsByUser = collect();
        if ($source->getSchemaBuilder()->hasTable('registrations') && $source->getSchemaBuilder()->hasTable('programs')) {
            $regsByUser = $source->table('registrations')
                ->join('programs', 'registrations.program_id', '=', 'programs.id')
                ->whereIn('registrations.user_id', $userIds)
                ->select('registrations.user_id', 'programs.id as program_id', 'programs.name as program_name', 'programs.theme_color', 'registrations.status')
                ->get()
                ->groupBy('user_id');
        }

        $piagamByUser = collect();
        if ($source->getSchemaBuilder()->hasTable('piagam_certificates') && $source->getSchemaBuilder()->hasTable('registrations')) {
            $piagamByUser = $source->table('piagam_certificates')
                ->join('registrations', 'piagam_certificates.participant_id', '=', 'registrations.id')
                ->whereIn('registrations.user_id', $userIds)
                ->where('piagam_certificates.status', 'published')
                ->select('registrations.user_id', 'piagam_certificates.program_id')
                ->get()
                ->groupBy('user_id');
        }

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
            $spatieRolesByUser,
            $alumniByUser,
            $regsByUser,
            $piagamByUser,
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

                $userRoles = $spatieRolesByUser->get($pu->id, collect())->pluck('role_name')->all();
                $role = $pu->status ?? 'Peserta';
                foreach (['Super Admin', 'Admin Program', 'Event Admin', 'Admin'] as $priorityRole) {
                    if (in_array($priorityRole, $userRoles, true)) {
                        $role = $priorityRole;
                        break;
                    }
                }
                $isAdminRole = in_array($role, ['Admin', 'Super Admin', 'Admin Program', 'Event Admin'], true);
                $isVerified = $verifiedUserIds->has($pu->id) || $isAdminRole;

                // Bangun program_badges (Alumni / Official Peserta / Pendaftar)
                $badges = [];
                $seen = [];
                foreach ($alumniByUser->get($pu->id, collect()) as $ar) {
                    if (empty($ar->program_name)) {
                        continue;
                    }
                    $key = strtolower(trim($ar->program_name));
                    $seen[$key] = true;
                    $badges[] = [
                        'program_id' => $ar->program_id ? (int) $ar->program_id : null,
                        'program_name' => $ar->program_name,
                        'theme_color' => $ar->theme_color ?: '#059669',
                        'role_label' => 'Alumni',
                        'is_alumni' => true,
                        'graduation_year' => $ar->graduation_year ? (string) $ar->graduation_year : null,
                    ];
                }
                $piagamProgramIds = $piagamByUser->get($pu->id, collect())->pluck('program_id')->flip();
                foreach ($regsByUser->get($pu->id, collect()) as $rr) {
                    $key = strtolower(trim($rr->program_name));
                    if (isset($seen[$key])) {
                        continue;
                    }
                    $seen[$key] = true;
                    $isProgAlumni = $piagamProgramIds->has($rr->program_id);
                    $badges[] = [
                        'program_id' => (int) $rr->program_id,
                        'program_name' => $rr->program_name,
                        'theme_color' => $rr->theme_color ?: '#059669',
                        'role_label' => $isProgAlumni ? 'Alumni' : ($rr->status === 'passed' ? 'Official Peserta' : 'Pendaftar'),
                        'is_alumni' => $isProgAlumni,
                        'graduation_year' => null,
                    ];
                }
                $isAlumni = collect($badges)->contains('is_alumni', true);

                $local = User::where('portal_user_id', $pu->id)->orWhere('email', $pu->email)->first();
                if (!$local) {
                    $local = User::create([
                        'portal_user_id' => $pu->id,
                        'name' => $pu->name,
                        'email' => $pu->email,
                        'avatar_url' => $avatarUrl,
                        'is_verified' => $isVerified,
                        'is_alumni' => $isAlumni,
                        'is_forum_restricted' => (bool) ($pu->is_forum_restricted ?? false),
                        'is_blocked' => (bool) ($pu->is_blocked ?? false),
                        'role' => $role,
                        'program_badges' => $badges,
                        'password' => Hash::make(Str::random(32)),
                    ]);
                } else {
                    $updateData = [
                        'portal_user_id' => $pu->id,
                        'name' => $pu->name,
                        'avatar_url' => $avatarUrl ?? $local->avatar_url,
                        'is_verified' => $isVerified || $local->is_verified,
                        'is_alumni' => $isAlumni,
                        'is_forum_restricted' => (bool) ($pu->is_forum_restricted ?? false),
                        'is_blocked' => (bool) ($pu->is_blocked ?? false),
                        'role' => $role,
                        'program_badges' => $badges,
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
