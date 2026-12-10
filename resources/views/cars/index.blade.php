@extends('layouts.storefront')

@section('title', 'Drivio - Find your next drive')

@section('content')
    <section class="hero">
        <div class="container hero-grid">
            <div class="hero-copy">
                <p class="eyebrow"><span class="eyebrow-line"></span> YOUR JOURNEY, YOUR WAY</p>
                <h1>Find your next <span>great drive.</span></h1>
                <p class="hero-description">The right car makes all the difference. Browse our collection and book your next trip in minutes.</p>
                <div class="hero-actions">
                    <a class="button button-primary" href="#plan-tour">Plan a tour <span aria-hidden="true">&darr;</span></a>
                    <a class="hero-secondary-link" href="#fleet">Explore our cars <span aria-hidden="true">&rarr;</span></a>
                </div>
                <div class="hero-note"><span class="note-icon">&#10003;</span> Simple booking &middot; No hidden fees</div>
            </div>
            <div class="hero-visual">
                <div class="hero-image-frame">
                    <img src="https://images.unsplash.com/photo-1492144534655-ae79c964c9d7?auto=format&amp;fit=crop&amp;w=1400&amp;q=85" alt="A stylish car ready for a road trip">
                </div>
                <div class="floating-card">
                    <span class="floating-icon">&#10022;</span>
                    <span><strong>{{ $cars->count() }} cars</strong><small>ready for the road</small></span>
                </div>
                <div class="hero-stamp">GO<br>YOUR<br>OWN WAY</div>
            </div>
        </div>
        <div class="hero-decoration" aria-hidden="true"></div>
    </section>

    <section class="home-tour-section" id="plan-tour">
        <div class="container">
            <div class="section-heading">
                <div>
                    <p class="eyebrow"><span class="eyebrow-line"></span> BUILD YOUR OWN ITINERARY</p>
                    <h2>Plan a tour, see your price<span class="brand-dot">.</span></h2>
                    <p class="section-description">Choose a car and your route. Get a live driving-distance estimate in TND.</p>
                </div>
            </div>

            @if ($cars->isNotEmpty())
                @php($defaultTourCar = $cars->first())
                <div class="tour-layout home-tour-layout">
                    <form
                        class="tour-form home-tour-form"
                        data-tour-planner
                        data-location-url="{{ route('tours.locations.search') }}"
                        data-csrf="{{ csrf_token() }}"
                        data-base-latitude="{{ config('tours.dispatch_base.latitude') }}"
                        data-base-longitude="{{ config('tours.dispatch_base.longitude') }}"
                    >
                        <section class="tour-form-section">
                            <div class="tour-section-title">
                                <span class="tour-step">01</span>
                                <div><h2>Choose your car</h2><p>Tour prices are calculated using the selected car's per-kilometre rate.</p></div>
                            </div>
                            <div class="form-field home-tour-car-field">
                                <label for="home_tour_car">Vehicle</label>
                                <select id="home_tour_car" name="car_id" data-tour-car required>
                                    @foreach ($cars as $car)
                                        <option
                                            value="{{ $car->id }}"
                                            data-quote-url="{{ route('tours.quote', $car) }}"
                                            data-store-url="{{ route('tours.store', $car) }}"
                                            data-car-label="{{ $car->year }} {{ $car->make }} {{ $car->model }}"
                                            data-rate="{{ number_format((float) $car->price_per_km_tnd, 3, '.', '') }}"
                                            @selected($loop->first)
                                        >{{ $car->year }} {{ $car->make }} {{ $car->model }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </section>

                        <section class="tour-form-section">
                            <div class="tour-section-title">
                                <span class="tour-step">02</span>
                                <div><h2>Choose your trajectory</h2><p>Search Tunisia for your pickup, optional stops, and final destination.</p></div>
                            </div>

                            <div class="route-fields">
                                <div class="route-line" aria-hidden="true"></div>
                                <div class="location-field" data-location-field data-location-kind="pickup">
                                    <span class="location-dot pickup-dot" aria-hidden="true"></span>
                                    <div class="location-input-wrap">
                                        <label for="home_tour_pickup">Client pickup</label>
                                        <div class="location-control">
                                            <input id="home_tour_pickup" type="search" data-address placeholder="Search a pickup address or place" autocomplete="off">
                                            <button class="location-search" type="button" data-search-location>Find</button>
                                        </div>
                                        <p class="selected-location" data-selected-location>Choose a search result to set this location.</p>
                                        <div class="location-results" data-location-results role="listbox"></div>
                                    </div>
                                </div>

                                <div class="stops-container" data-stops-container></div>

                                <template data-stop-template>
                                    <div class="location-field stop-field" data-location-field data-location-kind="stop">
                                        <span class="location-dot stop-dot" aria-hidden="true"></span>
                                        <div class="location-input-wrap">
                                            <label data-stop-label>Optional stop</label>
                                            <div class="location-control">
                                                <input type="search" data-address placeholder="Search a stop in Tunisia" autocomplete="off">
                                                <button class="location-search" type="button" data-search-location>Find</button>
                                            </div>
                                            <p class="selected-location" data-selected-location>Choose a search result to set this stop.</p>
                                            <div class="location-results" data-location-results role="listbox"></div>
                                        </div>
                                        <button class="remove-stop" type="button" data-remove-stop aria-label="Remove stop">&times;</button>
                                    </div>
                                </template>

                                <div class="location-field" data-location-field data-location-kind="destination">
                                    <span class="location-dot destination-dot" aria-hidden="true"></span>
                                    <div class="location-input-wrap">
                                        <label for="home_tour_destination">Final destination</label>
                                        <div class="location-control">
                                            <input id="home_tour_destination" type="search" data-address placeholder="Search your final destination" autocomplete="off">
                                            <button class="location-search" type="button" data-search-location>Find</button>
                                        </div>
                                        <p class="selected-location" data-selected-location>Choose a search result to set your destination.</p>
                                        <div class="location-results" data-location-results role="listbox"></div>
                                    </div>
                                </div>
                            </div>

                            <button class="add-stop" type="button" data-add-stop>+ Add a stop <span>(up to 5)</span></button>

                            <div class="route-map-wrap">
                                <div id="tour-map" class="tour-map" aria-label="Map showing the planned tour route"></div>
                                <p class="map-attribution">Map data &copy; OpenStreetMap contributors</p>
                            </div>
                        </section>

                        <section class="tour-form-section">
                            <div class="tour-section-title">
                                <span class="tour-step">03</span>
                                <div><h2>Your tour details</h2><p>Enter your details if you'd like to send a tour request after reviewing the estimate.</p></div>
                            </div>
                            <div class="tour-fields">
                                <div class="form-field">
                                    <label for="home_tour_name">Your name</label>
                                    <input id="home_tour_name" name="customer_name" type="text" autocomplete="name" maxlength="120" value="{{ auth()->user()?->name }}" required>
                                </div>
                                <div class="form-field">
                                    <label for="home_tour_email">Email address</label>
                                    <input id="home_tour_email" name="customer_email" type="email" autocomplete="email" maxlength="255" value="{{ auth()->user()?->email }}" required>
                                </div>
                                <div class="form-field tour-date-field">
                                    <label for="home_tour_date">Tour date</label>
                                    <input id="home_tour_date" name="tour_date" type="date" min="{{ now()->toDateString() }}" required>
                                </div>
                            </div>
                        </section>

                        <div class="tour-alert" data-tour-error role="alert" hidden></div>
                        <div class="tour-alert tour-status" data-tour-status role="status" hidden></div>

                        <div class="tour-actions">
                            <button class="button button-outline" type="button" data-calculate-quote>Calculate route &amp; price <span aria-hidden="true">&rarr;</span></button>
                            <button class="button button-primary" type="submit" data-submit-tour disabled>Request this tour <span aria-hidden="true">&rarr;</span></button>
                        </div>
                        <p class="tour-disclaimer">Distance includes Monastir dispatch to your pickup and the return to Monastir. Final fare is recalculated when you submit.</p>
                    </form>

                    <aside class="tour-summary home-tour-summary">
                        <p class="eyebrow">YOUR TOUR ESTIMATE</p>
                        <div class="home-tour-car">
                            <span class="pricing-check">&#10003;</span>
                            <div>
                                <strong data-selected-car-label>{{ $defaultTourCar->year }} {{ $defaultTourCar->make }} {{ $defaultTourCar->model }}</strong>
                                <span><span data-selected-car-rate>{{ number_format((float) $defaultTourCar->price_per_km_tnd, 2) }}</span> TND / km</span>
                            </div>
                        </div>

                        <div class="quote-panel" data-quote-panel hidden>
                            <p class="quote-label">ESTIMATED TOUR FARE</p>
                            <p class="quote-total" data-quote-total>0.00 TND</p>
                            <div class="quote-row"><span>Billable distance</span><strong data-quote-distance>-</strong></div>
                            <div class="quote-row"><span>Estimated driving time</span><strong data-quote-duration>-</strong></div>
                            <div class="quote-row"><span>Base fee</span><strong data-quote-base>0.00 TND</strong></div>
                            <div class="quote-row"><span>Vehicle rate</span><strong data-quote-rate>{{ number_format((float) $defaultTourCar->price_per_km_tnd, 2) }} TND / km</strong></div>
                            <p class="quote-footnote">Estimate only; the final route and fare are confirmed by our team.</p>
                        </div>

                        <div class="tour-pricing-note">
                            <span class="pricing-check">&#10003;</span>
                            <p><strong>Transparent pricing</strong><br>Fare = billable route distance &times; selected car rate, plus any base fee.</p>
                        </div>
                        <p class="tour-provider-note">Address search and road distances use OpenStreetMap and OSRM.</p>
                    </aside>
                </div>
            @else
                <div class="empty-state">
                    <h3>Tour planning is unavailable</h3>
                    <p>Please check back when a vehicle is available.</p>
                </div>
            @endif
        </div>
    </section>

    <section class="fleet-section" id="fleet">
        <div class="container">
            <div class="section-heading">
                <div>
                    <p class="eyebrow"><span class="eyebrow-line"></span> THE DRIVIO COLLECTION</p>
                    <h2>Pick your perfect ride<span class="brand-dot">.</span></h2>
                    <p class="section-description">From city streets to open roads, there's a car for every kind of plan.</p>
                </div>
                <span class="inventory-count">{{ $cars->count() }} vehicles <span aria-hidden="true">&searr;</span></span>
            </div>

            @if ($cars->isEmpty())
                <div class="empty-state">
                    <span class="empty-icon">&#10022;</span>
                    <h3>Our fleet is getting ready</h3>
                    <p>There are no cars available to browse right now. Please check back soon.</p>
                </div>
            @else
                <div class="car-grid">
                    @foreach ($cars as $car)
                        <article class="car-card">
                            <a class="car-image" href="{{ route('cars.show', $car) }}">
                                <img src="{{ $car->image_url }}" alt="{{ $car->year }} {{ $car->make }} {{ $car->model }}" loading="lazy">
                                <span class="category-pill">{{ $car->category }}</span>
                                <span class="image-arrow" aria-hidden="true">&nearr;</span>
                            </a>
                            <div class="car-card-body">
                                <div class="car-title-row">
                                    <div>
                                        <p class="car-year">{{ $car->year }} &middot; {{ $car->make }}</p>
                                        <h3><a href="{{ route('cars.show', $car) }}">{{ $car->model }}</a></h3>
                                    </div>
                                    <div class="price"><strong>${{ number_format((float) $car->price_per_day, 0) }}</strong><span>/ day</span></div>
                                </div>
                                <div class="car-specs">
                                    <span><span aria-hidden="true">&#9673;</span> {{ $car->seats }} seats</span>
                                    <span><span aria-hidden="true">&#9881;</span> {{ $car->transmission }}</span>
                                    <span><span aria-hidden="true">&#9675;</span> {{ $car->fuel_type }}</span>
                                </div>
                                <div class="car-card-links">
                                    <a class="card-link" href="{{ route('cars.show', $car) }}">View details <span aria-hidden="true">&rarr;</span></a>
                                    <a class="tour-card-link" href="{{ route('tours.create', $car) }}">Plan a tour</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="steps-section" id="how-it-works">
        <div class="container steps-wrap">
            <div class="steps-intro">
                <p class="eyebrow"><span class="eyebrow-line"></span> EASY AS 1, 2, 3</p>
                <h2>More road.<br>Less hassle.</h2>
                <p>We've kept the process simple, so you can spend less time planning and more time going.</p>
            </div>
            <div class="steps-list">
                <div class="step-item">
                    <span class="step-number">01</span>
                    <div><h3>Choose your car</h3><p>Find the ride that fits your trip, style, and budget.</p></div>
                </div>
                <div class="step-item">
                    <span class="step-number">02</span>
                    <div><h3>Send a booking request</h3><p>Share your dates and contact details. We'll hold your request for confirmation.</p></div>
                </div>
                <div class="step-item">
                    <span class="step-number">03</span>
                    <div><h3>Hit the road</h3><p>Once your booking is confirmed, your next adventure is all yours.</p></div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush
