<?php

use App\Services\Reusable\CoordinateParserService;
use App\Services\Reusable\RoutingEngineService;

test('routing engine clusters 100 stops within capacity constraints in under 100ms without losing any stop', function (): void {
    $parser = new CoordinateParserService;
    $engine = new RoutingEngineService($parser);

    $hubLat = -6.2087634;
    $hubLng = 106.8455990;
    $points = [];

    // Generate 100 deterministic points distributed around Jakarta hub
    for ($i = 1; $i <= 100; $i++) {
        $angleRad = deg2rad(fmod($i * 3.6, 360.0));
        $radiusDeg = 0.005 + (($i % 7) * 0.004);
        $points[] = [
            'id' => $i,
            'latitude' => round($hubLat + sin($angleRad) * $radiusDeg, 7),
            'longitude' => round($hubLng + cos($angleRad) * $radiusDeg, 7),
            'portions' => ($i % 3) + 1,
        ];
    }

    $startMs = hrtime(true);
    $zones = $engine->buildZonesAndRoutes(
        hubLat: $hubLat,
        hubLng: $hubLng,
        points: $points,
        maxBoxesPerZone: 20,
        maxStopsPerZone: 15,
        maxClusterRadiusKm: 6.0,
    );
    $elapsedMs = (hrtime(true) - $startMs) / 1_000_000;

    expect($elapsedMs)->toBeLessThan(100.0)
        ->and($zones)->not->toBeEmpty();

    $seenIds = [];

    foreach ($zones as $idx => $zone) {
        expect($zone['zone_number'])->toBe($idx + 1)
            ->and($zone['zone_code'])->toBe('Z'.($idx + 1))
            ->and($zone['total_stops'])->toBeLessThanOrEqual(15)
            ->and($zone['total_boxes'])->toBeLessThanOrEqual(20)
            ->and($zone['total_stops'])->toBe(count($zone['stops']));

        foreach ($zone['stops'] as $stopIdx => $stop) {
            expect($stop['sequence_number'])->toBe($stopIdx + 1);
            $seenIds[] = $stop['id'];
        }
    }

    sort($seenIds);
    expect($seenIds)->toBe(range(1, 100));
});

test('2-opt optimization produces a shorter or equal open-path route from hub', function (): void {
    $parser = new CoordinateParserService;
    $engine = new RoutingEngineService($parser);

    $hubLat = -6.2000;
    $hubLng = 106.8000;

    // Deliberately zigzagged order if visited sequentially
    $points = [
        ['id' => 1, 'latitude' => -6.2000, 'longitude' => 106.8400, 'portions' => 1],
        ['id' => 2, 'latitude' => -6.2000, 'longitude' => 106.8100, 'portions' => 1],
        ['id' => 3, 'latitude' => -6.2000, 'longitude' => 106.8300, 'portions' => 1],
        ['id' => 4, 'latitude' => -6.2000, 'longitude' => 106.8200, 'portions' => 1],
    ];

    $naive = $engine->measureRoute($hubLat, $hubLng, $points);

    $zones = $engine->buildZonesAndRoutes(
        hubLat: $hubLat,
        hubLng: $hubLng,
        points: $points,
        maxBoxesPerZone: 20,
        maxStopsPerZone: 15,
        maxClusterRadiusKm: 20.0,
    );

    expect($zones)->toHaveCount(1)
        ->and($zones[0]['estimated_distance_km'])->toBeLessThan($naive['total_distance_km']);

    $sequenceIds = array_column($zones[0]['stops'], 'id');
    expect($sequenceIds)->toBe([2, 4, 3, 1]);
});
