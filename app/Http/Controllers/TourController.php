<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\Tour;
use App\Services\TourRouteService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TourController extends Controller
{
    public function create(Car $car): View
    {
        abort_unless($car->is_active, 404);

        return view('tours.create', compact('car'));
    }

    public function searchLocations(Request $request, TourRouteService $routes): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:3', 'max:160'],
        ]);

        try {
            $locations = $routes->searchLocations($validated['query']);
        } catch (ConnectionException|RequestException) {
            return response()->json([
                'message' => 'Location search is temporarily unavailable. Please try again.',
            ], 503);
        }

        return response()->json(['locations' => $locations]);
    }

    public function quote(Request $request, Car $car, TourRouteService $routes): JsonResponse
    {
        abort_unless($car->is_active, 404);
        $trip = $this->validateTrip($request);

        try {
            $quote = $routes->quote($car, $trip);
        } catch (ConnectionException|RequestException) {
            return response()->json([
                'message' => 'Route pricing is temporarily unavailable. Please try again.',
            ], 503);
        }

        return response()->json($quote);
    }

    public function store(Request $request, Car $car, TourRouteService $routes): JsonResponse
    {
        abort_unless($car->is_active, 404);

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:255'],
            'tour_date' => ['required', 'date', 'after_or_equal:today'],
        ]);
        $trip = $this->validateTrip($request);

        try {
            $quote = $routes->quote($car, $trip);
        } catch (ConnectionException|RequestException) {
            throw ValidationException::withMessages([
                'route' => 'Route pricing is temporarily unavailable. Please try again.',
            ]);
        }

        $tour = DB::transaction(fn (): Tour => Tour::create([
            'car_id' => $car->id,
            'user_id' => $request->user()?->id,
            'customer_name' => $validated['customer_name'],
            'customer_email' => $validated['customer_email'],
            'tour_date' => $validated['tour_date'],
            'pickup_address' => $trip['pickup']['label'],
            'destination_address' => $trip['destination']['label'],
            'route_points' => $trip,
            'route_distance_km' => $quote['distance_km'],
            'estimated_duration_minutes' => $quote['duration_minutes'],
            'base_fee_tnd' => $quote['base_fee_tnd'],
            'price_per_km_tnd' => $quote['price_per_km_tnd'],
            'total_price_tnd' => $quote['total_price_tnd'],
            'status' => 'pending',
        ]));

        return response()->json([
            'message' => "Tour request #{$tour->id} received. We'll contact you to confirm.",
        ]);
    }

    /**
     * @return array{pickup: array, stops: array, destination: array}
     */
    private function validateTrip(Request $request): array
    {
        $rules = [
            'pickup' => ['required', 'array:label,latitude,longitude'],
            'pickup.label' => ['required', 'string', 'max:255'],
            'pickup.latitude' => ['required', 'numeric', 'between:30,38'],
            'pickup.longitude' => ['required', 'numeric', 'between:7,12'],
            'stops' => ['present', 'array', 'max:5'],
            'stops.*' => ['required', 'array:label,latitude,longitude'],
            'stops.*.label' => ['required', 'string', 'max:255'],
            'stops.*.latitude' => ['required', 'numeric', 'between:30,38'],
            'stops.*.longitude' => ['required', 'numeric', 'between:7,12'],
            'destination' => ['required', 'array:label,latitude,longitude'],
            'destination.label' => ['required', 'string', 'max:255'],
            'destination.latitude' => ['required', 'numeric', 'between:30,38'],
            'destination.longitude' => ['required', 'numeric', 'between:7,12'],
        ];

        $validated = $request->validate($rules);

        return [
            'pickup' => $validated['pickup'],
            'stops' => $validated['stops'],
            'destination' => $validated['destination'],
        ];
    }
}
