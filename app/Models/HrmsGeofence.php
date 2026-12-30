<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HrmsGeofence extends Model
{
    use HasFactory;

    protected $table = 'hrms_geofences';

    protected $fillable = [
        'name',
        'latitude',
        'longitude',
        'radius_meters',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'radius_meters' => 'integer',
        'is_active' => 'boolean',
    ];

    /**
     * Compute Haversine distance in meters to a given point.
     */
    public function distanceTo(float $lat, float $lng): float
    {
        $earthRadius = 6371000; // in meters
        $latFrom = deg2rad($this->latitude);
        $lonFrom = deg2rad($this->longitude);
        $latTo = deg2rad($lat);
        $lonTo = deg2rad($lng);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(
            pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)
        ));

        return round($angle * $earthRadius, 2);
    }

    /**
     * Check if a given GPS coordinate is within the permitted radius.
     */
    public function isPointWithin(float $lat, float $lng): bool
    {
        return $this->distanceTo($lat, $lng) <= (float) $this->radius_meters;
    }

    /**
     * Verify whether a set of coordinates falls within any active geofence perimeter.
     */
    public static function verifyCoordinates(float $lat, float $lng): ?self
    {
        $activeGeofences = self::where('is_active', true)->get();

        foreach ($activeGeofences as $geofence) {
            if ($geofence->isPointWithin($lat, $lng)) {
                return $geofence;
            }
        }

        return null;
    }

    /**
     * Ensure at least one default office geofence exists.
     */
    public static function ensureDefaultGeofenceExist(): void
    {
        if (self::count() === 0) {
            self::create([
                'name' => 'Corporate HQ & Plant Site',
                'latitude' => 12.9715987,
                'longitude' => 77.5945627,
                'radius_meters' => 300,
                'is_active' => true,
            ]);
        }
    }
}
