<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class UserLocation extends Model
{
    protected $fillable = [
        'user_id',
        'is_radar_enabled',
        'visibility_scope',
        'consent_accepted_at',
        'city',
        'province',
        'encrypted_coordinates',
        'lat_rounded',
        'lng_rounded',
        'last_active_at',
    ];

    protected $hidden = [
        'encrypted_coordinates',
    ];

    protected $casts = [
        'is_radar_enabled' => 'boolean',
        'consent_accepted_at' => 'datetime',
        'last_active_at' => 'datetime',
        'lat_rounded' => 'float',
        'lng_rounded' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function setCoordinates(float $lat, float $lng): void
    {
        $this->encrypted_coordinates = Crypt::encryptString(json_encode([
            'lat' => $lat,
            'lng' => $lng,
        ], JSON_THROW_ON_ERROR));

        // Pembulatan 3 desimal (~110 meter) untuk indeks geospasial cepat tanpa membocorkan titik presisi rumah
        $this->lat_rounded = round($lat, 3);
        $this->lng_rounded = round($lng, 3);
    }

    /**
     * @return array{lat: float, lng: float}|null
     */
    public function getDecryptedCoordinates(): ?array
    {
        if (empty($this->encrypted_coordinates)) {
            return null;
        }

        try {
            $decoded = json_decode(Crypt::decryptString($this->encrypted_coordinates), true);
            if (is_array($decoded) && isset($decoded['lat'], $decoded['lng'])) {
                return ['lat' => (float) $decoded['lat'], 'lng' => (float) $decoded['lng']];
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    public static function haversineKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLng / 2) * sin($dLng / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
        return round($earthRadiusKm * $c, 2);
    }
}
