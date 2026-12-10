<?php

namespace App\Services;

use App\Models\Car;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TourRouteService
{
    public function searchLocations(string $query): array
    {
        $cacheKey = 'tour-location:'.sha1(Str::lower(trim($query)));

        return Cache::remember($cacheKey, now()->addDay(), function () use ($query): array {
            $response = Http::acceptJson()
                ->withHeaders(['User-Agent' => 'DrivioTours/1.0 ('.config('app.url').')'])
                ->timeout(10)
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'countrycodes' => 'tn',
                    'limit' => 5,
                ])
                ->throw();

            return collect($response->json())
                ->map(fn (array $location): array => [
                    'label' => $location['display_name'],
                    'latitude' => (float) $location['lat'],
                    'longitude' => (float) $location['lon'],
                ])
                ->all();
        });
    }

    /**
     * @param  array{pickup: array, stops: array, destination: array}  $trip
     * @return array{distance_km: float, duration_minutes: int, base_fee_tnd: float, price_per_km_tnd: float, total_price_tnd: float, geometry: array}
     */
    public function quote(Car $car, array $trip): array
    {
        $base = config('tours.dispatch_base');
        $points = array_merge(
            [$base, $trip['pickup']],
            $trip['stops'],
            [$trip['destination'], $base],
        );

        $coordinates = collect($points)
            ->map(fn (array $point): string => sprintf('%.6f,%.6f', $point['longitude'], $point['latitude']))
            ->implode(';');

        $response = Http::acceptJson()
            ->timeout(15)
            ->get("https://router.project-osrm.org/route/v1/driving/{$coordinates}", [
                'overview' => 'simplified',
                'geometries' => 'geojson',
                'steps' => 'false',
            ])
            ->throw();

        $route = $response->json('routes.0');

        if ($response->json('code') !== 'Ok' || ! is_array($route)) {
            throw ValidationException::withMessages([
                'route' => 'A driving route could not be found for these locations.',
            ]);
        }

        $distanceKm = round($route['distance'] / 1000, 2);
        $baseFee = (float) config('tours.base_fee_tnd', 0);
        $pricePerKm = (float) $car->price_per_km_tnd;

        return [
            'distance_km' => $distanceKm,
            'duration_minutes' => (int) round($route['duration'] / 60),
            'base_fee_tnd' => $baseFee,
            'price_per_km_tnd' => $pricePerKm,
            'total_price_tnd' => round($baseFee + $distanceKm * $pricePerKm, 2),
            'geometry' => $route['geometry'],
        ];
    }
}
