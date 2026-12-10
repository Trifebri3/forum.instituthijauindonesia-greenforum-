<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NearbyPeersRadarTest extends TestCase
{
    use RefreshDatabase;

    public function test_opt_in_location_is_encrypted_and_radius_query_returns_nearby_peers_only(): void
    {
        $me = User::create([
            'name' => 'Pengguna Jakarta',
            'email' => 'jkt1@instituthijauindonesia.or.id',
            'password' => Hash::make('secret123'),
        ]);
        $nearPeer = User::create([
            'name' => 'Rekan Dekat',
            'email' => 'jkt2@instituthijauindonesia.or.id',
            'is_verified' => true,
            'is_alumni' => true,
            'password' => Hash::make('secret123'),
        ]);
        $farPeer = User::create([
            'name' => 'Rekan Surabaya',
            'email' => 'sby@instituthijauindonesia.or.id',
            'password' => Hash::make('secret123'),
        ]);

        // Opt-in lokasi untuk $me (Monas Jakarta)
        $this->actingAs($me)->post(route('radar.location.update'), [
            'consent_accepted' => '1',
            'latitude' => -6.175392,
            'longitude' => 106.827153,
            'city' => 'Jakarta Pusat',
            'province' => 'DKI Jakarta',
        ])->assertRedirect();

        $myLoc = UserLocation::where('user_id', $me->id)->firstOrFail();
        $this->assertTrue($myLoc->is_radar_enabled);
        $this->assertNotNull($myLoc->encrypted_coordinates);
        $this->assertStringNotContainsString('-6.175392', $myLoc->encrypted_coordinates);

        // Simpan lokasi nearPeer (~2 km dari Monas) & farPeer (Surabaya ~660 km)
        $locNear = new UserLocation(['user_id' => $nearPeer->id, 'is_radar_enabled' => true, 'visibility_scope' => 'everyone', 'city' => 'Jakarta Pusat', 'last_active_at' => now()]);
        $locNear->setCoordinates(-6.192000, 106.823000);
        $locNear->save();

        $locFar = new UserLocation(['user_id' => $farPeer->id, 'is_radar_enabled' => true, 'visibility_scope' => 'everyone', 'city' => 'Surabaya', 'last_active_at' => now()]);
        $locFar->setCoordinates(-7.257472, 112.752088);
        $locFar->save();

        $res = $this->actingAs($me)->getJson('/api/v1/forum/radar/nearby?radius_km=10');
        $res->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('data.0.name', 'Rekan Dekat')
            ->assertJsonMissing(['name' => 'Rekan Surabaya'])
            ->assertJsonMissing(['encrypted_coordinates']);
    }

    public function test_privacy_controls_prevent_location_leaks_when_disabled_or_restricted(): void
    {
        $viewer = User::create([
            'name' => 'Viewer',
            'email' => 'viewer@instituthijauindonesia.or.id',
            'program_badges' => [['program_name' => 'Green Leadership Indonesia', 'is_alumni' => false]],
            'password' => Hash::make('secret123'),
        ]);
        $disabledUser = User::create([
            'name' => 'Disabled Radar',
            'email' => 'disabled@instituthijauindonesia.or.id',
            'password' => Hash::make('secret123'),
        ]);
        $followersOnlyUser = User::create([
            'name' => 'Followers Only',
            'email' => 'followers@instituthijauindonesia.or.id',
            'password' => Hash::make('secret123'),
        ]);
        $sameProgramUser = User::create([
            'name' => 'Same Program Peer',
            'email' => 'sameprog@instituthijauindonesia.or.id',
            'program_badges' => [['program_name' => 'Green Leadership Indonesia', 'is_alumni' => true]],
            'password' => Hash::make('secret123'),
        ]);

        // 1. Disabled user harus tidak pernah muncul & saat dimatikan koordinat dihapus
        $this->actingAs($disabledUser)->post(route('radar.location.update'), [
            'consent_accepted' => '1',
            'latitude' => -6.200,
            'longitude' => 106.820,
            'city' => 'Jakarta',
        ]);
        $this->actingAs($disabledUser)->post(route('radar.privacy.update'), [
            'is_radar_enabled' => '0',
            'visibility_scope' => 'hidden',
        ])->assertRedirect();

        $disabledLoc = UserLocation::where('user_id', $disabledUser->id)->firstOrFail();
        $this->assertFalse($disabledLoc->is_radar_enabled);
        $this->assertNull($disabledLoc->encrypted_coordinates);
        $this->assertNull($disabledLoc->lat_rounded);

        // 2. Followers-only user (belum difollow viewer) & Same-program user
        $locF = new UserLocation(['user_id' => $followersOnlyUser->id, 'is_radar_enabled' => true, 'visibility_scope' => 'followers', 'city' => 'Jakarta', 'last_active_at' => now()]);
        $locF->setCoordinates(-6.201, 106.821);
        $locF->save();

        $locSP = new UserLocation(['user_id' => $sameProgramUser->id, 'is_radar_enabled' => true, 'visibility_scope' => 'same_program', 'city' => 'Jakarta', 'last_active_at' => now()]);
        $locSP->setCoordinates(-6.202, 106.822);
        $locSP->save();

        $res = $this->actingAs($viewer)->getJson('/api/v1/forum/radar/nearby?lat=-6.200&lng=106.820&radius_km=10');
        $res->assertOk()
            ->assertJsonPath('count', 1)
            ->assertJsonPath('data.0.name', 'Same Program Peer');

        // Render halaman web /radar sukses
        $this->actingAs($viewer)->get(route('radar.index'))->assertOk()->assertSee('Pindai Rekan');
    }
}
