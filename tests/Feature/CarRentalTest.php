<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Car;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CarRentalTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_active_cars_only(): void
    {
        $this->createCar(['make' => 'Toyota', 'model' => 'Corolla']);
        $this->createCar(['make' => 'Hidden', 'model' => 'Car', 'is_active' => false]);

        $this->get(route('cars.index'))
            ->assertOk()
            ->assertSee('Toyota')
            ->assertSee('Corolla')
            ->assertDontSee('Hidden');
    }

    public function test_customer_can_submit_a_booking_request(): void
    {
        $car = $this->createCar(['price_per_day' => 75]);
        $startDate = now()->addDays(3)->toDateString();
        $endDate = now()->addDays(6)->toDateString();

        $this->post(route('bookings.store', $car), [
            'customer_name' => 'Jamie Driver',
            'customer_email' => 'jamie@example.com',
            'start_date' => $startDate,
            'end_date' => $endDate,
        ])->assertRedirect(route('cars.show', $car))
            ->assertSessionHas('booking_confirmation');

        $this->assertDatabaseHas('bookings', [
            'car_id' => $car->id,
            'customer_email' => 'jamie@example.com',
            'total_price' => 225,
            'status' => 'pending',
        ]);
    }

    public function test_customer_cannot_request_dates_that_overlap_an_existing_booking(): void
    {
        $car = $this->createCar();
        $startDate = now()->addDays(3)->toDateString();
        $endDate = now()->addDays(6)->toDateString();

        Booking::create([
            'car_id' => $car->id,
            'customer_name' => 'Existing Customer',
            'customer_email' => 'existing@example.com',
            'start_date' => $startDate,
            'end_date' => $endDate,
            'total_price' => 300,
            'status' => 'pending',
        ]);

        $this->from(route('cars.show', $car))
            ->post(route('bookings.store', $car), [
                'customer_name' => 'Jamie Driver',
                'customer_email' => 'jamie@example.com',
                'start_date' => now()->addDays(5)->toDateString(),
                'end_date' => now()->addDays(8)->toDateString(),
            ])
            ->assertRedirect(route('cars.show', $car))
            ->assertSessionHasErrors('start_date');

        $this->assertDatabaseCount('bookings', 1);
    }

    private function createCar(array $attributes = []): Car
    {
        return Car::create(array_merge([
            'slug' => fake()->unique()->slug(),
            'make' => 'Honda',
            'model' => 'Civic',
            'year' => 2024,
            'category' => 'Sedan',
            'seats' => 5,
            'transmission' => 'Automatic',
            'fuel_type' => 'Gasoline',
            'price_per_day' => 60,
            'image_url' => 'https://example.com/car.jpg',
            'description' => 'A reliable car for everyday trips.',
            'is_active' => true,
        ], $attributes));
    }
}
