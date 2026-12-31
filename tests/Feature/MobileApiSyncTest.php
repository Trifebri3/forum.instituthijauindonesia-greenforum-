<?php

namespace Tests\Feature;

use App\Models\Community;
use App\Models\Discussion;
use App\Models\User;
use App\Services\ForumJwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MobileApiSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_login_and_full_web_sync_flow(): void
    {
        $user = User::create([
            'name' => 'Rizky Hijau',
            'email' => 'rizky@instituthijauindonesia.or.id',
            'password' => Hash::make('secret123'),
            'role' => 'Peserta',
            'is_verified' => true,
        ]);

        $peer = User::create([
            'name' => 'Siti Lestari',
            'email' => 'siti@instituthijauindonesia.or.id',
            'password' => Hash::make('secret123'),
            'role' => 'Peserta',
        ]);

        // 1. Login via API
        $loginRes = $this->postJson('/api/v1/forum/login', [
            'email' => 'rizky@instituthijauindonesia.or.id',
            'password' => 'secret123',
        ]);
        $loginRes->assertOk()->assertJsonPath('status', 'success');
        $token = $loginRes->json('access_token');
        $this->assertNotEmpty($token);

        $headers = ['Authorization' => 'Bearer ' . $token];

        // 2. Communities & Join
        $communitiesRes = $this->withHeaders($headers)->getJson('/api/v1/forum/communities');
        $communitiesRes->assertOk()->assertJsonPath('status', 'success');
        $communityId = $communitiesRes->json('data.0.id');
        $communitySlug = $communitiesRes->json('data.0.slug');

        $this->withHeaders($headers)->postJson("/api/v1/forum/communities/{$communityId}/join")
            ->assertOk()
            ->assertJsonPath('is_member', true);

        $this->withHeaders($headers)->getJson("/api/v1/forum/communities/{$communitySlug}")
            ->assertOk()
            ->assertJsonPath('data.community.is_member', true);

        // 3. Create Discussion with Poll & Hashtag
        $createRes = $this->withHeaders($headers)->postJson('/api/v1/forum/discussions', [
            'title' => 'Aksi Tanam Mangrove #HijaukanNusantara',
            'content' => 'Mari bergabung dalam aksi tanam mangrove minggu ini! #Konservasi',
            'community_id' => $communityId,
            'poll_question' => 'Pilih lokasi tanam?',
            'poll_options' => ['Muara Angke', 'Pantai Indah Kapuk'],
        ]);
        $createRes->assertCreated()->assertJsonPath('data.title', 'Aksi Tanam Mangrove #HijaukanNusantara');
        $discussionId = $createRes->json('data.id');
        $pollId = $createRes->json('data.poll.id');
        $optionId = $createRes->json('data.poll.options.0.id');

        // 4. Vote Poll, Like, Favorite, Repost, Comment, Share
        $this->withHeaders($headers)->postJson("/api/v1/forum/poll/{$pollId}/vote", [
            'option_id' => $optionId,
        ])->assertOk()->assertJsonPath('data.user_voted_option_id', $optionId);

        $this->withHeaders($headers)->postJson("/api/v1/forum/discussions/{$discussionId}/reactions")
            ->assertOk()->assertJsonPath('active', true);

        $this->withHeaders($headers)->postJson("/api/v1/forum/discussions/{$discussionId}/favorite")
            ->assertOk()->assertJsonPath('favorited', true);

        $this->withHeaders($headers)->postJson("/api/v1/forum/discussions/{$discussionId}/repost")
            ->assertOk()->assertJsonPath('reposted', true);

        $this->withHeaders($headers)->postJson("/api/v1/forum/discussions/{$discussionId}/comments", [
            'content' => 'Siap ikut hadir!',
        ])->assertCreated();

        $this->postJson("/api/v1/forum/discussions/{$discussionId}/share")
            ->assertOk()->assertJsonPath('shares_count', 1);

        // 5. Detail Discussion reflects all synced state
        $this->withHeaders($headers)->getJson("/api/v1/forum/discussions/{$discussionId}")
            ->assertOk()
            ->assertJsonPath('data.is_liked', true)
            ->assertJsonPath('data.is_favorited', true)
            ->assertJsonPath('data.is_reposted', true)
            ->assertJsonPath('data.comments.0.content', 'Siap ikut hadir!');

        // 6. Explore, Profile, Messages, Notifications
        $this->withHeaders($headers)->getJson('/api/v1/forum/explore')
            ->assertOk()->assertJsonPath('status', 'success');

        $this->withHeaders($headers)->postJson('/api/v1/forum/profile', [
            'bio' => 'Aktivis Lingkungan',
            'location' => 'Jakarta',
        ])->assertOk()->assertJsonPath('data.bio', 'Aktivis Lingkungan');

        $this->withHeaders($headers)->postJson("/api/v1/forum/messages/{$peer->id}", [
            'body' => 'Halo Siti!',
        ])->assertCreated();

        $this->withHeaders($headers)->getJson("/api/v1/forum/messages/{$peer->id}")
            ->assertOk()->assertJsonPath('data.messages.0.body', 'Halo Siti!');

        $this->withHeaders($headers)->getJson('/api/v1/forum/notifications')
            ->assertOk()->assertJsonPath('status', 'success');

        // 7. Google Play Compliance: Legal Pages, Block User, & Account Deletion
        $this->get('/privacy-policy')->assertOk();
        $this->get('/terms')->assertOk();
        $this->get('/delete-account')->assertOk();
        $this->getJson('/.well-known/assetlinks.json')
            ->assertOk()
            ->assertJsonPath('0.target.package_name', 'id.or.instituthijauindonesia.forum');

        $this->withHeaders($headers)->postJson("/api/v1/forum/users/{$peer->id}/block")
            ->assertOk()->assertJsonPath('blocked', true);

        $this->withHeaders($headers)->postJson('/api/v1/forum/account/delete')
            ->assertOk()->assertJsonPath('status', 'success');
        $this->assertTrue($user->fresh()->is_blocked);
    }

    public function test_spam_guard_blocks_scam_posts(): void
    {
        $spammer = User::create([
            'name' => 'Form Polda',
            'email' => 'spammer@example.com',
            'password' => Hash::make('secret123'),
            'role' => 'Peserta',
        ]);

        $spamLogin = $this->postJson('/api/v1/forum/login', [
            'email' => 'spammer@example.com',
            'password' => 'secret123',
        ])->json('access_token');

        $this->withHeaders(['Authorization' => 'Bearer ' . $spamLogin])
            ->postJson('/api/v1/forum/discussions', [
                'title' => 'Cs bantuan ovo online 24 jam',
                'content' => 'Layanan Call Center WA 0821733-10469 beroperasi 24/7',
            ])
            ->assertStatus(422);
    }
}
