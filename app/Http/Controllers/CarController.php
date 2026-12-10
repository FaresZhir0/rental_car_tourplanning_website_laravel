<?php

namespace App\Http\Controllers;

use App\Models\Car;
use Illuminate\View\View;

class CarController extends Controller
{
    public function index(): View
    {
        $cars = Car::query()
            ->where('is_active', true)
            ->orderBy('price_per_day')
            ->get();

        return view('cars.index', compact('cars'));
    }

    public function show(Car $car): View
    {
        abort_unless($car->is_active, 404);

        return view('cars.show', compact('car'));
    }
}
