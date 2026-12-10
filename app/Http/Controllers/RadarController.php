<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class RadarController extends Controller
{
    public function index(Request $request)
    {
        $me = auth()->user();
        $myLocation = UserLocation::firstOrNew(['user_id' => $me->id]);

        $radiusKm = max(1, min(200, (int) $request->query('radius', 25)));
        $cityFilter = trim((string) $request->query('city', ''));

        $lat = $request->filled('lat') ? (float) $request->query('lat') : $myLocation->lat_rounded;
        $lng = $request->filled('lng') ? (float) $request->query('lng') : $myLocation->lng_rounded;

        $peers = $this->findNearbyPeers($me, $lat, $lng, $radiusKm, $cityFilter);

        $availableCities = UserLocation::where('is_radar_enabled', true)
            ->where('visibility_scope', '!=', 'hidden')
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        return view('social.radar', compact(
            'myLocation',
            'peers',
            'radiusKm',
            'cityFilter',
            'lat',
            'lng',
            'availableCities'
        ));
    }

    public function updateLocation(Request $request)
    {
        $validated = $request->validate([
            'consent_accepted' => 'required|accepted',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'city' => 'nullable|string|max:120',
            'province' => 'nullable|string|max:120',
            'visibility_scope' => 'nullable|in:everyone,followers,same_program,hidden',
        ]);

        $location = UserLocation::firstOrNew(['user_id' => auth()->id()]);
        $location->is_radar_enabled = true;
        $location->visibility_scope = $validated['visibility_scope'] ?? ($location->visibility_scope ?: 'everyone');
        $location->consent_accepted_at = $location->consent_accepted_at ?? now();
        $location->city = trim((string) ($validated['city'] ?? $location->city));
        $location->province = trim((string) ($validated['province'] ?? $location->province));
        $location->setCoordinates((float) $validated['latitude'], (float) $validated['longitude']);
        $location->last_active_at = now();
        $location->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Lokasi radar berhasil diperbarui secara terenkripsi.',
                'city' => $location->city,
                'is_radar_enabled' => true,
                'visibility_scope' => $location->visibility_scope,
            ]);
        }

        return back()->with('success', 'Lokasi Pindai Rekan berhasil diperbarui secara terenkripsi.');
    }

    public function updatePrivacy(Request $request)
    {
        $validated = $request->validate([
            'is_radar_enabled' => 'required|boolean',
            'visibility_scope' => 'required|in:everyone,followers,same_program,hidden',
        ]);

        $location = UserLocation::firstOrNew(['user_id' => auth()->id()]);
        $location->is_radar_enabled = (bool) $validated['is_radar_enabled'];
        $location->visibility_scope = $validated['visibility_scope'];

        if (!$location->is_radar_enabled || $location->visibility_scope === 'hidden') {
            $location->encrypted_coordinates = null;
            $location->lat_rounded = null;
            $location->lng_rounded = null;
        }

        $location->save();

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'is_radar_enabled' => $location->is_radar_enabled,
                'visibility_scope' => $location->visibility_scope,
            ]);
        }

        return back()->with('success', $location->is_radar_enabled
            ? 'Pengaturan privasi Pindai Rekan diperbarui.'
            : 'Radar lokasi dimatikan & koordinat Anda disembunyikan sepenuhnya.');
    }

    public function nearbyApi(Request $request)
    {
        $me = auth()->user();
        $myLocation = UserLocation::where('user_id', $me->id)->first();

        $radiusKm = max(1, min(200, (int) $request->query('radius_km', 25)));
        $cityFilter = trim((string) $request->query('city', ''));
        $lat = $request->filled('lat') ? (float) $request->query('lat') : $myLocation?->lat_rounded;
        $lng = $request->filled('lng') ? (float) $request->query('lng') : $myLocation?->lng_rounded;

        $peers = $this->findNearbyPeers($me, $lat, $lng, $radiusKm, $cityFilter);

        return response()->json([
            'status' => 'success',
            'radius_km' => $radiusKm,
            'count' => $peers->count(),
            'data' => $peers->values(),
        ]);
    }

    private function findNearbyPeers(User $viewer, ?float $lat, ?float $lng, int $radiusKm, string $cityFilter): Collection
    {
        $query = UserLocation::with('user')
            ->where('is_radar_enabled', true)
            ->where('visibility_scope', '!=', 'hidden')
            ->where('user_id', '!=', $viewer->id)
            ->whereHas('user', fn ($q) => $q->where('is_blocked', false));

        if ($cityFilter !== '') {
            $query->where('city', 'like', "%{$cityFilter}%");
        } elseif ($lat !== null && $lng !== null) {
            // Bounding box cepat menggunakan indeks idx_radar_geo sebelum kalkulasi Haversine
            $latDelta = $radiusKm / 111.0;
            $lngDelta = $radiusKm / max(1.0, 111.0 * abs(cos(deg2rad($lat))));
            $query->whereNotNull('lat_rounded')
                ->whereNotNull('lng_rounded')
                ->whereBetween('lat_rounded', [$lat - $latDelta, $lat + $latDelta])
                ->whereBetween('lng_rounded', [$lng - $lngDelta, $lng + $lngDelta]);
        }

        $viewerFollowerIds = $viewer->followers()->pluck('users.id')->flip();
        $viewerFollowingIds = $viewer->following()->pluck('users.id')->flip();
        $viewerPrograms = collect($viewer->program_badges ?? [])
            ->pluck('program_name')
            ->map(fn ($p) => strtolower(trim((string) $p)))
            ->filter()
            ->flip();

        return $query->limit(100)->get()->map(function (UserLocation $loc) use (
            $lat,
            $lng,
            $radiusKm,
            $cityFilter,
            $viewerFollowerIds,
            $viewerFollowingIds,
            $viewerPrograms
        ) {
            $target = $loc->user;
            if (!$target) {
                return null;
            }

            // Kontrol privasi granular
            if ($loc->visibility_scope === 'followers') {
                $isConnected = $viewerFollowerIds->has($target->id) || $viewerFollowingIds->has($target->id);
                if (!$isConnected) {
                    return null;
                }
            } elseif ($loc->visibility_scope === 'same_program') {
                $targetPrograms = collect($target->program_badges ?? [])
                    ->pluck('program_name')
                    ->map(fn ($p) => strtolower(trim((string) $p)))
                    ->filter();
                $sharesProgram = $targetPrograms->contains(fn ($p) => $viewerPrograms->has($p));
                if (!$sharesProgram) {
                    return null;
                }
            }

            $distanceKm = null;
            if ($lat !== null && $lng !== null && $loc->lat_rounded !== null && $loc->lng_rounded !== null) {
                $distanceKm = UserLocation::haversineKm($lat, $lng, $loc->lat_rounded, $loc->lng_rounded);
                if ($cityFilter === '' && $distanceKm > $radiusKm) {
                    return null;
                }
            }

            $isOnline = $loc->last_active_at && $loc->last_active_at->greaterThanOrEqualTo(now()->subMinutes(15));

            return [
                'user_id' => $target->id,
                'name' => $target->name,
                'username' => $target->username ?: $target->id,
                'avatar_url' => $target->avatar_url,
                'initials' => $target->initials(),
                'is_verified' => (bool) $target->is_verified,
                'is_alumni' => (bool) $target->is_alumni,
                'program_badges' => $target->program_badges ?? [],
                'city' => $loc->city,
                'province' => $loc->province,
                'lat_rounded' => $loc->lat_rounded,
                'lng_rounded' => $loc->lng_rounded,
                'distance_km' => $distanceKm,
                'is_online' => $isOnline,
                'last_active_human' => $loc->last_active_at?->diffForHumans() ?? 'Baru saja',
            ];
        })->filter()->sortBy(fn ($item) => $item['distance_km'] ?? 9999)->values();
    }
}
