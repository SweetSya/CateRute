<?php

namespace App\Services\Reusable;

class GoogleMapsUrlService
{
    /**
     * Generate chunked Google Maps multi-stop preview URLs using pure coordinates.
     *
     * @param  array<int, array{sequence: int, latitude: float, longitude: float}>  $stops
     * @return array<int, array{label: string, start_sequence: int, end_sequence: int, url: string}>
     */
    public function buildMultiStopPreviewUrls(
        float $hubLat,
        float $hubLng,
        array $stops,
        int $maxStopsPerChunk = 9,
    ): array {
        if ($stops === []) {
            return [];
        }

        $chunkSize = max(1, $maxStopsPerChunk);
        $chunks = array_chunk(array_values($stops), $chunkSize);
        $results = [];

        $previousOrigin = $this->formatCoordinate($hubLat, $hubLng);

        foreach ($chunks as $chunk) {
            $firstStop = $chunk[0];
            $lastStop = $chunk[count($chunk) - 1];

            $pathSegments = [$previousOrigin];

            foreach ($chunk as $stop) {
                $pathSegments[] = $this->formatCoordinate($stop['latitude'], $stop['longitude']);
            }

            $startLabel = str_pad((string) $firstStop['sequence'], 2, '0', STR_PAD_LEFT);
            $endLabel = str_pad((string) $lastStop['sequence'], 2, '0', STR_PAD_LEFT);

            $results[] = [
                'label' => "Preview #{$startLabel}–#{$endLabel}",
                'start_sequence' => $firstStop['sequence'],
                'end_sequence' => $lastStop['sequence'],
                'url' => 'https://www.google.com/maps/dir/'.implode('/', $pathSegments),
            ];

            $previousOrigin = $this->formatCoordinate($lastStop['latitude'], $lastStop['longitude']);
        }

        return $results;
    }

    /**
     * Generate a single-destination turn-by-turn Google Maps deep link for couriers.
     */
    public function buildSingleDestinationUrl(float $latitude, float $longitude): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='.$this->formatCoordinate($latitude, $longitude);
    }

    private function formatCoordinate(float $latitude, float $longitude): string
    {
        return sprintf('%.7F,%.7F', $latitude, $longitude);
    }
}
