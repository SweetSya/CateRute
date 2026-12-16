<?php

namespace App\Services\Reusable;

use Illuminate\Support\Facades\Http;

class CoordinateParserService
{
    private const float EARTH_RADIUS_KM = 6371.0;

    /**
     * Allow-listed short-link hosts for safe redirect resolution (SSRF protection).
     *
     * @var array<int, string>
     */
    private const array ALLOWED_SHORT_HOSTS = [
        'maps.app.goo.gl',
        'goo.gl',
    ];

    /**
     * Parse latitude and longitude from raw coordinates or WhatsApp/Google Maps URLs.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public function parse(string $input): ?array
    {
        $trimmed = trim($input);

        if ($trimmed === '') {
            return null;
        }

        $patterns = [
            // Direct "lat, lng" string
            '/^\s*(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)\s*$/',
            // Google Maps embedded place coordinates "!3d{lat}!4d{lng}"
            '/!3d(-?\d{1,2}\.\d+)!4d(-?\d{1,3}\.\d+)/',
            // Google Maps viewport "@lat,lng"
            '/@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/',
            // Query parameters: q=, ll=, query=, destination=
            '/[?&](?:q|ll|query|destination)=(-?\d{1,2}\.\d+)(?:%2C|,)\s*(-?\d{1,3}\.\d+)/i',
            // Google Maps /dir/ or /search/ path coordinates
            '/\/(?:search|place|dir)\/(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $trimmed, $matches) === 1) {
                $latitude = (float) $matches[1];
                $longitude = (float) $matches[2];

                if ($this->isValidCoordinate($latitude, $longitude)) {
                    return [
                        'latitude' => round($latitude, 7),
                        'longitude' => round($longitude, 7),
                    ];
                }
            }
        }

        return null;
    }

    /**
     * Parse coordinates directly or resolve allow-listed Google Maps short URLs (maps.app.goo.gl / goo.gl).
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public function parseOrResolve(string $input): ?array
    {
        $direct = $this->parse($input);

        if ($direct !== null) {
            return $direct;
        }

        $trimmed = trim($input);
        $host = parse_url($trimmed, PHP_URL_HOST);
        $scheme = parse_url($trimmed, PHP_URL_SCHEME);

        if (! is_string($host) || ! in_array(strtolower($host), self::ALLOWED_SHORT_HOSTS, true)) {
            return null;
        }

        if (! is_string($scheme) || ! in_array(strtolower($scheme), ['http', 'https'], true)) {
            return null;
        }

        try {
            $response = Http::timeout(5)
                ->withOptions(['allow_redirects' => false])
                ->get($trimmed);

            $location = $response->header('Location');

            if ($location !== '') {
                return $this->parse($location);
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    public function isValidCoordinate(float $latitude, float $longitude): bool
    {
        return $latitude >= -90.0 && $latitude <= 90.0
            && $longitude >= -180.0 && $longitude <= 180.0;
    }

    /**
     * Calculate great-circle distance between two coordinates in kilometers using Haversine formula.
     */
    public function haversineDistanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $latDelta = deg2rad($lat2 - $lat1);
        $lngDelta = deg2rad($lng2 - $lng1);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * (sin($lngDelta / 2) ** 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round(self::EARTH_RADIUS_KM * $c, 4);
    }

    /**
     * Calculate polar angle in degrees [0, 360) from the kitchen hub to a delivery coordinate.
     */
    public function polarAngleDegrees(float $hubLat, float $hubLng, float $pointLat, float $pointLng): float
    {
        $angle = rad2deg(atan2($pointLat - $hubLat, $pointLng - $hubLng));

        if ($angle < 0) {
            $angle += 360.0;
        }

        return round($angle, 2);
    }
}
