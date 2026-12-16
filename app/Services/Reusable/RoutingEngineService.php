<?php

namespace App\Services\Reusable;

class RoutingEngineService
{
    public function __construct(
        private readonly CoordinateParserService $coordinateParser,
    ) {}

    /**
     * Partition delivery points into compact, capacity-constrained zones using Polar Sweep + Haversine Clustering,
     * then optimize each zone's stop sequence with Nearest Neighbor + 2-opt starting from the kitchen hub.
     *
     * @param  array<int, array{id: int, latitude: float, longitude: float, portions: int}>  $points
     * @return array<int, array{
     *     zone_number: int,
     *     zone_code: string,
     *     total_stops: int,
     *     total_boxes: int,
     *     estimated_distance_km: float,
     *     stops: array<int, array{id: int, sequence_number: int, polar_angle_deg: float, distance_from_prev_km: float}>
     * }>
     */
    public function buildZonesAndRoutes(
        float $hubLat,
        float $hubLng,
        array $points,
        int $maxBoxesPerZone,
        int $maxStopsPerZone,
        float $maxClusterRadiusKm,
    ): array {
        if ($points === []) {
            return [];
        }

        $maxBoxes = max(1, $maxBoxesPerZone);
        $maxStops = max(1, $maxStopsPerZone);
        $maxRadius = max(0.0, $maxClusterRadiusKm);

        $enriched = [];

        foreach ($points as $point) {
            $enriched[] = [
                'id' => $point['id'],
                'latitude' => $point['latitude'],
                'longitude' => $point['longitude'],
                'portions' => max(1, $point['portions']),
                'polar_angle_deg' => $this->coordinateParser->polarAngleDegrees(
                    $hubLat,
                    $hubLng,
                    $point['latitude'],
                    $point['longitude'],
                ),
                'hub_distance_km' => $this->coordinateParser->haversineDistanceKm(
                    $hubLat,
                    $hubLng,
                    $point['latitude'],
                    $point['longitude'],
                ),
            ];
        }

        // Sort counter-clockwise by polar angle from kitchen hub
        usort($enriched, static function (array $a, array $b): int {
            $angleCmp = $a['polar_angle_deg'] <=> $b['polar_angle_deg'];

            if ($angleCmp !== 0) {
                return $angleCmp;
            }

            return $a['hub_distance_km'] <=> $b['hub_distance_km'];
        });

        // Rotate start index to the largest angular gap so dense neighborhoods crossing 0/360° are not split
        $orderedPoints = $this->rotateAtLargestAngularGap($enriched);

        // Capacitated Sweep + Radius Clustering
        /** @var array<int, array<int, array{id: int, latitude: float, longitude: float, portions: int, polar_angle_deg: float, hub_distance_km: float}>> $clusters */
        $clusters = [];
        $currentCluster = [];
        $currentBoxes = 0;
        $sumLat = 0.0;
        $sumLng = 0.0;

        foreach ($orderedPoints as $point) {
            $count = count($currentCluster);
            $exceedsStops = $count >= $maxStops;
            $exceedsBoxes = $count > 0 && ($currentBoxes + $point['portions']) > $maxBoxes;
            $exceedsRadius = false;

            if ($count > 0 && $maxRadius > 0.0) {
                $centroidLat = $sumLat / $count;
                $centroidLng = $sumLng / $count;
                $distanceFromCentroid = $this->coordinateParser->haversineDistanceKm(
                    $centroidLat,
                    $centroidLng,
                    $point['latitude'],
                    $point['longitude'],
                );

                if ($distanceFromCentroid > $maxRadius) {
                    $exceedsRadius = true;
                }
            }

            if ($exceedsStops || $exceedsBoxes || $exceedsRadius) {
                $clusters[] = $currentCluster;
                $currentCluster = [];
                $currentBoxes = 0;
                $sumLat = 0.0;
                $sumLng = 0.0;
            }

            $currentCluster[] = $point;
            $currentBoxes += $point['portions'];
            $sumLat += $point['latitude'];
            $sumLng += $point['longitude'];
        }

        if ($currentCluster !== []) {
            $clusters[] = $currentCluster;
        }

        $zones = [];

        foreach ($clusters as $index => $cluster) {
            $zoneNumber = $index + 1;
            $optimized = $this->optimizeZoneSequence($hubLat, $hubLng, $cluster);

            $totalBoxes = 0;

            foreach ($cluster as $p) {
                $totalBoxes += $p['portions'];
            }

            $zones[] = [
                'zone_number' => $zoneNumber,
                'zone_code' => "Z{$zoneNumber}",
                'total_stops' => count($optimized['stops']),
                'total_boxes' => $totalBoxes,
                'estimated_distance_km' => $optimized['total_distance_km'],
                'stops' => $optimized['stops'],
            ];
        }

        return $zones;
    }

    /**
     * Calculate exact leg distances and total distance for a manually ordered list of coordinates.
     *
     * @param  array<int, array{id: int, latitude: float, longitude: float}>  $orderedStops
     * @return array{total_distance_km: float, leg_distances: array<int, float>}
     */
    public function measureRoute(float $hubLat, float $hubLng, array $orderedStops): array
    {
        $prevLat = $hubLat;
        $prevLng = $hubLng;
        $totalDistance = 0.0;
        $legDistances = [];

        foreach ($orderedStops as $stop) {
            $leg = $this->coordinateParser->haversineDistanceKm(
                $prevLat,
                $prevLng,
                $stop['latitude'],
                $stop['longitude'],
            );
            $legDistances[$stop['id']] = round($leg, 2);
            $totalDistance += $leg;
            $prevLat = $stop['latitude'];
            $prevLng = $stop['longitude'];
        }

        return [
            'total_distance_km' => round($totalDistance, 2),
            'leg_distances' => $legDistances,
        ];
    }

    /**
     * @template TPoint of array{polar_angle_deg: float}
     *
     * @param  array<int, TPoint>  $sortedPoints
     * @return array<int, TPoint>
     */
    private function rotateAtLargestAngularGap(array $sortedPoints): array
    {
        $n = count($sortedPoints);

        if ($n <= 2) {
            return $sortedPoints;
        }

        $largestGap = -1.0;
        $startIndex = 0;

        for ($i = 0; $i < $n; $i++) {
            $next = ($i + 1) % $n;
            $gap = $sortedPoints[$next]['polar_angle_deg'] - $sortedPoints[$i]['polar_angle_deg'];

            if ($gap < 0) {
                $gap += 360.0;
            }

            if ($gap > $largestGap) {
                $largestGap = $gap;
                $startIndex = $next;
            }
        }

        if ($startIndex === 0) {
            return $sortedPoints;
        }

        return array_merge(
            array_slice($sortedPoints, $startIndex),
            array_slice($sortedPoints, 0, $startIndex),
        );
    }

    /**
     * Run Nearest Neighbor followed by 2-opt local improvement on an open path starting from Hub.
     *
     * @param  array<int, array{id: int, latitude: float, longitude: float, portions: int, polar_angle_deg: float, hub_distance_km: float}>  $cluster
     * @return array{total_distance_km: float, stops: array<int, array{id: int, sequence_number: int, polar_angle_deg: float, distance_from_prev_km: float}>}
     */
    private function optimizeZoneSequence(float $hubLat, float $hubLng, array $cluster): array
    {
        $unvisited = array_values($cluster);
        $route = [];
        $currentLat = $hubLat;
        $currentLng = $hubLng;

        // 1. Nearest Neighbor construction
        while ($unvisited !== []) {
            $bestIndex = 0;
            $bestDist = INF;

            foreach ($unvisited as $idx => $candidate) {
                $dist = $this->coordinateParser->haversineDistanceKm(
                    $currentLat,
                    $currentLng,
                    $candidate['latitude'],
                    $candidate['longitude'],
                );

                if ($dist < $bestDist) {
                    $bestDist = $dist;
                    $bestIndex = $idx;
                }
            }

            $chosen = $unvisited[$bestIndex];
            $route[] = $chosen;
            $currentLat = $chosen['latitude'];
            $currentLng = $chosen['longitude'];
            array_splice($unvisited, $bestIndex, 1);
        }

        // 2. 2-opt open-path refinement (Hub -> route[0] -> ... -> route[n-1])
        $n = count($route);

        if ($n >= 3) {
            $improved = true;
            $iterations = 0;

            while ($improved && $iterations < 50) {
                $improved = false;
                $iterations++;

                for ($i = 0; $i < $n - 1; $i++) {
                    $prevLat = $i === 0 ? $hubLat : $route[$i - 1]['latitude'];
                    $prevLng = $i === 0 ? $hubLng : $route[$i - 1]['longitude'];

                    for ($j = $i + 1; $j < $n; $j++) {
                        $currentCost = $this->coordinateParser->haversineDistanceKm(
                            $prevLat,
                            $prevLng,
                            $route[$i]['latitude'],
                            $route[$i]['longitude'],
                        );

                        $newCost = $this->coordinateParser->haversineDistanceKm(
                            $prevLat,
                            $prevLng,
                            $route[$j]['latitude'],
                            $route[$j]['longitude'],
                        );

                        if ($j + 1 < $n) {
                            $currentCost += $this->coordinateParser->haversineDistanceKm(
                                $route[$j]['latitude'],
                                $route[$j]['longitude'],
                                $route[$j + 1]['latitude'],
                                $route[$j + 1]['longitude'],
                            );

                            $newCost += $this->coordinateParser->haversineDistanceKm(
                                $route[$i]['latitude'],
                                $route[$i]['longitude'],
                                $route[$j + 1]['latitude'],
                                $route[$j + 1]['longitude'],
                            );
                        }

                        if ($newCost + 0.0001 < $currentCost) {
                            $reversed = array_reverse(array_slice($route, $i, $j - $i + 1));
                            array_splice($route, $i, $j - $i + 1, $reversed);
                            $improved = true;
                        }
                    }
                }
            }
        }

        // 3. Final leg distances
        $stops = [];
        $prevLat = $hubLat;
        $prevLng = $hubLng;
        $totalDistance = 0.0;

        foreach ($route as $idx => $point) {
            $leg = $this->coordinateParser->haversineDistanceKm(
                $prevLat,
                $prevLng,
                $point['latitude'],
                $point['longitude'],
            );
            $totalDistance += $leg;

            $stops[] = [
                'id' => $point['id'],
                'sequence_number' => $idx + 1,
                'polar_angle_deg' => $point['polar_angle_deg'],
                'distance_from_prev_km' => round($leg, 2),
            ];

            $prevLat = $point['latitude'];
            $prevLng = $point['longitude'];
        }

        return [
            'total_distance_km' => round($totalDistance, 2),
            'stops' => $stops,
        ];
    }
}
