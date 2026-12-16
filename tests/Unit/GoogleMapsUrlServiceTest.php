<?php

use App\Services\Reusable\GoogleMapsUrlService;

test('builds chunked multi-stop preview URLs using pure coordinates', function (): void {
    $service = new GoogleMapsUrlService;

    $stops = [];

    for ($i = 1; $i <= 12; $i++) {
        $stops[] = [
            'sequence' => $i,
            'latitude' => -6.20 - ($i * 0.001),
            'longitude' => 106.80 + ($i * 0.001),
        ];
    }

    $urls = $service->buildMultiStopPreviewUrls(-6.2000000, 106.8000000, $stops, 9);

    expect($urls)->toHaveCount(2)
        ->and($urls[0]['label'])->toBe('Preview #01–#09')
        ->and($urls[0]['start_sequence'])->toBe(1)
        ->and($urls[0]['end_sequence'])->toBe(9)
        ->and($urls[0]['url'])->toStartWith('https://www.google.com/maps/dir/-6.2000000,106.8000000/-6.2010000,106.8010000/')
        ->and($urls[1]['label'])->toBe('Preview #10–#12')
        ->and($urls[1]['start_sequence'])->toBe(10)
        ->and($urls[1]['end_sequence'])->toBe(12)
        ->and($urls[1]['url'])->toStartWith('https://www.google.com/maps/dir/-6.2090000,106.8090000/-6.2100000,106.8100000/');
});

test('builds single destination navigation URL for couriers', function (): void {
    $service = new GoogleMapsUrlService;

    $url = $service->buildSingleDestinationUrl(-6.2087634, 106.8455990);

    expect($url)->toBe('https://www.google.com/maps/dir/?api=1&destination=-6.2087634,106.8455990');
});
