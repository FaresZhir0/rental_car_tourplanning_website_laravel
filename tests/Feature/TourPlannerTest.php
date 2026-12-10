<?php

namespace Tests\Feature;

use App\Models\Car;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TourPlannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_includes_the_route_planner_and_vehicle_specific_quotes(): void
    {
        $car = $this->createCar();

        $this->get(route('cars.index'))
            ->assertOk()
            ->assertSee('Plan a tour, see your price')
            ->assertSee('data-tour-planner', false)
            ->assertSee('data-tour-car', false)
            ->assertSee(route('tours.quote', $car), false)
            ->assertSee(route('tours.store', $car), false);
    }

    public function test_tour_quote_uses_the_full_dispatch_route_and_car_rate(): void
    {
        config(['tours.base_fee_tnd' => 0]);
        Http::fake([
            'router.project-osrm.org/*' => Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'distance' => 52500,
                    'duration' => 5400,
                    'geometry' => [
                        'type' => 'LineString',
                        'coordinates' => [[10.8113, 35.7643], [10.6369, 35.8256]],
                    ],
                ]],
            ]),
        ]);
        $car = $this->createCar();

        $this->postJson(route('tours.quote', $car), $this->trip())
            ->assertOk()
            ->assertJsonPath('distance_km', 52.5)
            ->assertJsonPath('duration_minutes', 90)
            ->assertJsonPath('base_fee_tnd', 0)
            ->assertJsonPath('total_price_tnd', 26.25);
    }

    public function test_tour_request_recalculates_and_saves_the_route_fare(): void
    {
        Http::fake([
            'router.project-osrm.org/*' => Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'distance' => 52500,
                    'duration' => 5400,
                    'geometry' => [
                        'type' => 'LineString',
                        'coordinates' => [[10.8113, 35.7643], [10.6369, 35.8256]],
                    ],
                ]],
            ]),
        ]);
        $car = $this->createCar();

        $this->postJson(route('tours.store', $car), array_merge($this->trip(), [
            'customer_name' => 'Route Tester',
            'customer_email' => 'route-tester@example.com',
            'tour_date' => now()->addDays(5)->toDateString(),
            'total_price_tnd' => 0.01,
        ]))
            ->assertOk()
            ->assertJsonPath('message', "Tour request #1 received. We'll contact you to confirm.");

        $this->assertDatabaseHas('tours', [
            'car_id' => $car->id,
            'customer_email' => 'route-tester@example.com',
            'route_distance_km' => 52.5,
            'price_per_km_tnd' => 0.5,
            'total_price_tnd' => 26.25,
            'status' => 'pending',
        ]);
    }

    public function test_tour_quote_rejects_locations_outside_tunisia(): void
    {
        Http::preventStrayRequests();
        $car = $this->createCar();
        $trip = $this->trip();
        $trip['pickup']['latitude'] = 48.8566;

        $this->postJson(route('tours.quote', $car), $trip)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pickup.latitude');
    }

    private function createCar(): Car
    {
        return Car::create([
            'slug' => fake()->unique()->slug(),
            'make' => 'VW',
            'model' => 'Virtus',
            'year' => 2025,
            'category' => 'Sedan',
            'seats' => 5,
            'transmission' => 'Automatic',
            'fuel_type' => 'Gasoline',
            'price_per_day' => 49,
            'price_per_km_tnd' => 0.5,
            'image_url' => 'https://example.com/car.jpg',
            'description' => 'A tour car.',
            'is_active' => true,
        ]);
    }

    private function trip(): array
    {
        return [
            'pickup' => [
                'label' => 'Sousse pickup',
                'latitude' => 35.8256,
                'longitude' => 10.6369,
            ],
            'stops' => [
                [
                    'label' => 'Sousse Medina',
                    'latitude' => 35.8256,
                    'longitude' => 10.6380,
                ],
            ],
            'destination' => [
                'label' => 'Mahdia',
                'latitude' => 35.5047,
                'longitude' => 11.0622,
            ],
        ];
    }
}
