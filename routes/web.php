<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TourController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CarController::class, 'index'])->name('cars.index');
Route::get('/cars/{car}', [CarController::class, 'show'])->name('cars.show');
Route::post('/cars/{car}/bookings', [BookingController::class, 'store'])->name('bookings.store');
Route::get('/tours/locations', [TourController::class, 'searchLocations'])
    ->middleware('throttle:30,1')
    ->name('tours.locations.search');
Route::get('/cars/{car}/tours/create', [TourController::class, 'create'])->name('tours.create');
Route::post('/cars/{car}/tours/quote', [TourController::class, 'quote'])
    ->middleware('throttle:30,1')
    ->name('tours.quote');
Route::post('/cars/{car}/tours', [TourController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('tours.store');

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->middleware('verified')->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
