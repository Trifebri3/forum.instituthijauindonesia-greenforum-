<?php

namespace Tests\Feature;

use App\Models\Discussion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ForumStandaloneTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_health_and_sso_jwt_contract(): void
    {
        $this->getJson('/api/v1/forum/health')
            ->assertOk()
            ->assertJson([
                'service' => 'green-forum-standalone',
                'status' => 'healthy',
            ]);

        Http::fake([
            '*/api/sso/validate' => Http::response([
                'status' => 'success',
                'user' => [
                    'id' => 99,
                    'name' => 'Peserta SSO Forum',
                    'email' => 'peserta.sso@instituthijauindonesia.or.id',
                    'is_verified' => true,
                    'role' => 'Peserta',
                ],
            ], 200),
        ]);

        $exchange = $this->postJson('/api/v1/forum/sso-exchange', [
            'token' => 'one-time-sso-token-123',
        ]);

        $exchange->assertOk()
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'user']);

        $jwt = $exchange->json('access_token');

        // Gunakan JWT untuk membuat topik via API
        $createRes = $this->withHeader('Authorization', 'Bearer ' . $jwt)
            ->postJson('/api/v1/forum/discussions', [
                'title' => 'Topik API Standalone',
                'content' => 'Konten diskusi melalui kontrak API JWT.',
            ]);

        $createRes->assertCreated()
            ->assertJsonPath('data.title', 'Topik API Standalone');

        $this->getJson('/api/v1/forum/discussions')
            ->assertOk()
            ->assertJsonPath('data.data.0.title', 'Topik API Standalone');
    }

    public function test_web_sso_callback_and_e2e_forum_interaction(): void
    {
        Http::fake([
            '*/api/sso/validate' => Http::response([
                'status' => 'success',
                'user' => [
                    'id' => 101,
                    'name' => 'Moderator Forum',
                    'email' => 'mod@instituthijauindonesia.or.id',
                    'is_verified' => true,
                    'role' => 'Super Admin',
                ],
            ], 200),
        ]);

        $this->get('/sso/callback?token=valid-web-sso-token')
            ->assertRedirect(route('forum.index'));

        $this->assertAuthenticated();

        // Buat topik via web
        $this->post(route('forum.discussion.store'), [
            'title' => 'Gerakan Hijau 2026',
            'content' => 'Mari berdiskusi tentang aksi iklim.',
        ])->assertRedirect();

        $discussion = Discussion::firstOrFail();

        // Komentar, reaksi, favorit, dan laporan
        $this->post(route('forum.comment.store', $discussion->id), [
            'content' => 'Sangat mendukung program ini!',
        ])->assertRedirect();

        $this->post(route('forum.discussion.reaction', $discussion->id))->assertRedirect();
        $this->post(route('forum.discussion.favorite', $discussion->id))->assertRedirect();
        $this->post(route('forum.discussion.report', $discussion->id), [
            'reason' => 'Uji pelaporan moderasi.',
        ])->assertRedirect();

        $this->assertDatabaseHas('discussion_comments', ['discussion_id' => $discussion->id]);
        $this->assertDatabaseHas('discussion_reactions', ['discussion_id' => $discussion->id]);
        $this->assertDatabaseHas('discussion_favorites', ['discussion_id' => $discussion->id]);
        $this->assertDatabaseHas('discussion_reports', ['discussion_id' => $discussion->id, 'status' => 'pending']);

        // Akses halaman moderasi sebagai Super Admin
        $this->get(route('moderation.index'))
            ->assertOk()
            ->assertSee('Gerakan Hijau 2026');
    }

    public function test_admin_program_auto_becomes_community_admin_and_social_features_work(): void
    {
        \App\Http\Controllers\ForumController::ensureDefaultCommunities();

        Http::fake([
            '*/api/sso/validate' => Http::response([
                'status' => 'success',
                'user' => [
                    'id' => 202,
                    'name' => 'Admin Program Hijau',
                    'email' => 'admin.program@instituthijauindonesia.or.id',
                    'avatar' => 'https://program.instituthijauindonesia.or.id/storage/profile_photos/admin.webp',
                    'is_verified' => true,
                    'role' => 'Admin Program',
                    'managed_program_ids' => [1, 2],
                ],
            ], 200),
        ]);

        $this->get('/sso/callback?token=admin-program-sso-token')
            ->assertRedirect(route('forum.index'));

        $adminProgram = User::where('email', 'admin.program@instituthijauindonesia.or.id')->firstOrFail();
        $this->assertTrue($adminProgram->isCommunityAdmin());
        $this->assertTrue($adminProgram->is_verified);
        $this->assertNotEmpty($adminProgram->avatar_url);

        // Admin Program bisa langsung membuat komunitas baru
        $this->post(route('communities.store'), [
            'name' => 'Komunitas Aksi Pesisir',
            'category' => 'Climate & Environment',
            'description' => 'Kolaborasi rehabilitasi mangrove.',
        ])->assertRedirect();

        $this->assertDatabaseHas('communities', ['name' => 'Komunitas Aksi Pesisir']);

        // Posting topik dengan #hashtag dan Polling
        $this->post(route('forum.discussion.store'), [
            'title' => 'Bebas Plastik Kampus',
            'content' => 'Mari dukung gerakan #ZeroWaste dan #ClimateAction.',
            'poll_question' => 'Setuju kampus bebas plastik sekali pakai?',
            'poll_options' => ['Sangat Setuju', 'Setuju Bertahap'],
        ])->assertRedirect();

        $this->assertDatabaseHas('hashtags', ['slug' => 'zerowaste']);
        $this->assertDatabaseHas('hashtags', ['slug' => 'climateaction']);
        $this->assertDatabaseHas('polls', ['question' => 'Setuju kampus bebas plastik sekali pakai?']);

        // Follow & DM ke user lain (otomatis memicu notifikasi aplikasi & email)
        \Illuminate\Support\Facades\Mail::fake();

        $peer = User::create([
            'name' => 'Peserta Biasa',
            'email' => 'peer@instituthijauindonesia.or.id',
            'password' => Hash::make('secret123'),
        ]);

        $this->post(route('users.follow', $peer->id))->assertRedirect();
        $this->assertTrue($adminProgram->isFollowing($peer->id));

        $this->post(route('messages.send', $peer->id), [
            'body' => 'Halo, mari kolaborasi di komunitas!',
        ])->assertRedirect();
        $this->assertDatabaseHas('direct_messages', ['recipient_id' => $peer->id]);

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\ForumActivityMail::class, 2);

        // Halaman Explore, Communities, Profile & Messages tampil sukses
        $this->get(route('explore'))->assertOk();
        $this->get(route('communities.index'))->assertOk();
        $this->get(route('profile.show', $adminProgram->username))->assertOk();
        $this->get(route('messages.index'))->assertOk();
    }

    public function test_alumni_and_program_badges_display_and_same_program_search(): void
    {
        $alumniUser = User::create([
            'name' => 'Alumni GLI Hebat',
            'email' => 'alumni.gli@instituthijauindonesia.or.id',
            'is_verified' => true,
            'is_alumni' => true,
            'role' => 'Alumni',
            'program_badges' => [
                [
                    'program_id' => 11,
                    'program_name' => 'Green Leadership Indonesia',
                    'theme_color' => '#059669',
                    'role_label' => 'Alumni',
                    'is_alumni' => true,
                    'graduation_year' => '2025',
                ],
            ],
            'password' => Hash::make('secret123'),
        ]);

        $plainUser = User::create([
            'name' => 'User Tanpa Program',
            'email' => 'plain@example.com',
            'is_verified' => false,
            'is_alumni' => false,
            'program_badges' => [],
            'password' => Hash::make('secret123'),
        ]);

        $this->get(route('profile.show', $alumniUser->username))
            ->assertOk()
            ->assertSee('Alumni Program IHI')
            ->assertSee('Green Leadership Indonesia');

        $this->get(route('profile.show', $plainUser->username))
            ->assertOk()
            ->assertDontSee('Alumni Program IHI')
            ->assertDontSee('Keanggotaan &amp; Lulusan Program', false);

        $this->get(route('explore', ['program' => 'Green Leadership Indonesia']))
            ->assertOk()
            ->assertSee('Alumni GLI Hebat')
            ->assertDontSee('User Tanpa Program');
    }
}
