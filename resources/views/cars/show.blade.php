@extends('layouts.storefront')

@section('title', $car->year.' '.$car->make.' '.$car->model.' - Drivio')

@section('content')
    <section class="detail-section">
        <div class="container">
            <a class="back-link" href="{{ route('cars.index') }}">&larr; Back to all cars</a>

            @if (session('booking_confirmation'))
                <div class="success-message" role="status">{{ session('booking_confirmation') }}</div>
            @endif

            <div class="detail-grid">
                <div class="detail-main">
                    <div class="detail-image">
                        <img src="{{ $car->image_url }}" alt="{{ $car->year }} {{ $car->make }} {{ $car->model }}">
                        <span class="category-pill">{{ $car->category }}</span>
                    </div>
                    <div class="detail-heading">
                        <div>
                            <p class="eyebrow"><span class="eyebrow-line"></span> {{ $car->year }} {{ strtoupper($car->make) }}</p>
                            <h1>{{ $car->model }}</h1>
                        </div>
                        <div class="detail-price"><strong>${{ number_format((float) $car->price_per_day, 0) }}</strong><span> / day</span></div>
                    </div>
                    <p class="detail-description">{{ $car->description }}</p>

                    <div class="detail-specs">
                        <div><span class="spec-icon">&#9673;</span><span><small>Passengers</small><strong>{{ $car->seats }} seats</strong></span></div>
                        <div><span class="spec-icon">&#9881;</span><span><small>Transmission</small><strong>{{ $car->transmission }}</strong></span></div>
                        <div><span class="spec-icon">&#9675;</span><span><small>Fuel</small><strong>{{ $car->fuel_type }}</strong></span></div>
                        <div><span class="spec-icon">&#9635;</span><span><small>Category</small><strong>{{ $car->category }}</strong></span></div>
                    </div>
                    <p class="booking-note"><span>i</span> Your request is not confirmed until our team contacts you. No payment is collected here.</p>
                </div>

                <aside class="booking-card">
                    <div class="booking-card-heading">
                        <p class="eyebrow">MAKE IT A ROAD TRIP</p>
                        <h2>Request this car</h2>
                        <p>Pick your dates and we'll get back to you.</p>
                    </div>
                    <form method="POST" action="{{ route('bookings.store', $car) }}" class="booking-form">
                        @csrf
                        <div class="form-field">
                            <label for="customer_name">Your name</label>
                            <input id="customer_name" name="customer_name" type="text" value="{{ old('customer_name', auth()->user()?->name) }}" autocomplete="name" required maxlength="120">
                            @error('customer_name') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-field">
                            <label for="customer_email">Email address</label>
                            <input id="customer_email" name="customer_email" type="email" value="{{ old('customer_email', auth()->user()?->email) }}" autocomplete="email" required maxlength="255">
                            @error('customer_email') <span class="field-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="form-row">
                            <div class="form-field">
                                <label for="start_date">Pick-up</label>
                                <input id="start_date" name="start_date" type="date" value="{{ old('start_date') }}" min="{{ now()->toDateString() }}" required>
                                @error('start_date') <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                            <div class="form-field">
                                <label for="end_date">Return</label>
                                <input id="end_date" name="end_date" type="date" value="{{ old('end_date') }}" min="{{ now()->addDay()->toDateString() }}" required>
                                @error('end_date') <span class="field-error">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div class="booking-total">
                            <span>Daily rate</span>
                            <strong>${{ number_format((float) $car->price_per_day, 2) }} <small>/ day</small></strong>
                        </div>
                        <button class="button button-primary booking-submit" type="submit">Send booking request <span aria-hidden="true">&rarr;</span></button>
                        <p class="form-footnote">Free to request &middot; Pay only after confirmation</p>
                    </form>
                </aside>
            </div>
            <section class="tour-promo">
                <div>
                    <p class="eyebrow"><span class="eyebrow-line"></span> MAKE YOUR OWN ITINERARY</p>
                    <h2>Going somewhere specific?</h2>
                    <p>Choose your pickup, stops, and final destination. See a live distance-based fare in TND.</p>
                </div>
                <a class="button button-primary" href="{{ route('tours.create', $car) }}">Plan a tour <span aria-hidden="true">&rarr;</span></a>
            </section>
        </div>
    </section>
@endsection
