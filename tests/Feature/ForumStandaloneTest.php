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
}
