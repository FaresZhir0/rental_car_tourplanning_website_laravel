<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Car;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function store(Request $request, Car $car): RedirectResponse
    {
        abort_unless($car->is_active, 404);

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:255'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ]);

        $booking = DB::transaction(function () use ($car, $request, $validated): Booking {
            $lockedCar = Car::query()->lockForUpdate()->findOrFail($car->id);
            abort_unless($lockedCar->is_active, 404);

            $hasConflict = $lockedCar->bookings()
                ->whereIn('status', ['pending', 'confirmed'])
                ->whereDate('start_date', '<', $validated['end_date'])
                ->whereDate('end_date', '>', $validated['start_date'])
                ->exists();

            if ($hasConflict) {
                throw ValidationException::withMessages([
                    'start_date' => 'This car is already booked for some or all of those dates.',
                ]);
            }

            $rentalDays = Carbon::parse($validated['start_date'])
                ->diffInDays(Carbon::parse($validated['end_date']));

            return Booking::create([
                'car_id' => $lockedCar->id,
                'user_id' => $request->user()?->id,
                'customer_name' => $validated['customer_name'],
                'customer_email' => $validated['customer_email'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'total_price' => round((float) $lockedCar->price_per_day * $rentalDays, 2),
                'status' => 'pending',
            ]);
        });

        return redirect()
            ->route('cars.show', $car)
            ->with('booking_confirmation', "Your request is pending confirmation. Reference #{$booking->id}.");
    }
}
