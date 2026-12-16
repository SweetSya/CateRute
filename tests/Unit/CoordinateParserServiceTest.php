<?php

use App\Services\Reusable\CoordinateParserService;

test('parses coordinates from raw lat lng and various Google Maps or WhatsApp share links', function (string $input, float $expectedLat, float $expectedLng): void {
    $parser = new CoordinateParserService;

    $result = $parser->parse($input);

    expect($result)->toBe([
        'latitude' => $expectedLat,
        'longitude' => $expectedLng,
    ]);
})->with([
    'raw coordinates' => ['-6.2087634, 106.8455990', -6.2087634, 106.845599],
    'whatsapp query q param' => ['https://maps.google.com/?q=-6.2087634,106.8455990', -6.2087634, 106.845599],
    'google maps viewport @' => ['https://www.google.com/maps/place/Monas/@-6.1753924,106.8271528,17z', -6.1753924, 106.8271528],
    'google maps embedded !3d!4d' => ['https://www.google.com/maps/place/Test/@-6.20,106.80,15z/data=!3m1!4b1!4m5!3m4!1s0x0:0x0!8m2!3d-6.2146200!4d106.8451300', -6.21462, 106.84513],
    'google maps search path' => ['https://www.google.com/maps/search/-6.9174639,107.6191228', -6.9174639, 107.6191228],
]);

test('returns null for invalid coordinate inputs or out-of-range values', function (string $input): void {
    $parser = new CoordinateParserService;

    expect($parser->parse($input))->toBeNull();
})->with([
    'empty' => [''],
    'plain address' => ['Jl. Sudirman No 10 RT 01/02'],
    'out of range lat' => ['95.123456, 106.845599'],
    'out of range lng' => ['-6.208763, 185.845599'],
]);

test('calculates haversine distance and polar angle accurately', function (): void {
    $parser = new CoordinateParserService;

    // Monas Jakarta to Gedung Sate Bandung (~117 km straight line)
    $distance = $parser->haversineDistanceKm(-6.1753924, 106.8271528, -6.9024812, 107.6188100);
    expect($distance)->toBeGreaterThan(110.0)->toBeLessThan(125.0);

    // Same coordinate has zero distance
    expect($parser->haversineDistanceKm(-6.2, 106.8, -6.2, 106.8))->toBe(0.0);

    // East = 0 deg, North = 90 deg, West = 180 deg, South = 270 deg
    expect($parser->polarAngleDegrees(0.0, 0.0, 0.0, 1.0))->toBe(0.0)
        ->and($parser->polarAngleDegrees(0.0, 0.0, 1.0, 0.0))->toBe(90.0)
        ->and($parser->polarAngleDegrees(0.0, 0.0, 0.0, -1.0))->toBe(180.0)
        ->and($parser->polarAngleDegrees(0.0, 0.0, -1.0, 0.0))->toBe(270.0);
});
