@extends('layouts.storefront')

@section('title', 'Plan a tour with '.$car->make.' '.$car->model.' - Drivio')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    <section class="tour-page">
        <div class="container">
            <a class="back-link" href="{{ route('cars.show', $car) }}">&larr; Back to {{ $car->make }} {{ $car->model }}</a>

            <div class="tour-intro">
                <p class="eyebrow"><span class="eyebrow-line"></span> YOUR ROUTE, YOUR ADVENTURE</p>
                <h1>Plan a custom tour<span class="brand-dot">.</span></h1>
                <p>Choose your pickup and destinations. We'll calculate the driving route and a live fare in Tunisian dinars.</p>
            </div>

            <div class="tour-layout">
                <form
                    class="tour-form"
                    data-tour-planner
                    data-location-url="{{ route('tours.locations.search') }}"
                    data-quote-url="{{ route('tours.quote', $car) }}"
                    data-store-url="{{ route('tours.store', $car) }}"
                    data-csrf="{{ csrf_token() }}"
                    data-base-latitude="{{ config('tours.dispatch_base.latitude') }}"
                    data-base-longitude="{{ config('tours.dispatch_base.longitude') }}"
                >
                    <section class="tour-form-section">
                        <div class="tour-section-title">
                            <span class="tour-step">01</span>
                            <div><h2>Your tour details</h2><p>Tell us who is travelling and when.</p></div>
                        </div>
                        <div class="tour-fields">
                            <div class="form-field">
                                <label for="tour_customer_name">Your name</label>
                                <input id="tour_customer_name" name="customer_name" type="text" autocomplete="name" maxlength="120" value="{{ auth()->user()?->name }}" required>
                            </div>
                            <div class="form-field">
                                <label for="tour_customer_email">Email address</label>
                                <input id="tour_customer_email" name="customer_email" type="email" autocomplete="email" maxlength="255" value="{{ auth()->user()?->email }}" required>
                            </div>
                            <div class="form-field tour-date-field">
                                <label for="tour_date">Tour date</label>
                                <input id="tour_date" name="tour_date" type="date" min="{{ now()->toDateString() }}" required>
                            </div>
                        </div>
                    </section>

                    <section class="tour-form-section">
                        <div class="tour-section-title">
                            <span class="tour-step">02</span>
                            <div><h2>Choose your trajectory</h2><p>Search for places in Tunisia, then select a result to pin it.</p></div>
                        </div>

                        <div class="route-fields">
                            <div class="route-line" aria-hidden="true"></div>
                            <div class="location-field" data-location-field data-location-kind="pickup">
                                <span class="location-dot pickup-dot" aria-hidden="true"></span>
                                <div class="location-input-wrap">
                                    <label for="tour_pickup">Client pickup</label>
                                    <div class="location-control">
                                        <input id="tour_pickup" type="search" data-address placeholder="Search a pickup address or place" autocomplete="off">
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
                                    <label for="tour_destination">Final destination</label>
                                    <div class="location-control">
                                        <input id="tour_destination" type="search" data-address placeholder="Search your final destination" autocomplete="off">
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

                    <div class="tour-alert" data-tour-error role="alert" hidden></div>
                    <div class="tour-alert tour-status" data-tour-status role="status" hidden></div>

                    <div class="tour-actions">
                        <button class="button button-outline" type="button" data-calculate-quote>Calculate route &amp; price <span aria-hidden="true">&rarr;</span></button>
                        <button class="button button-primary" type="submit" data-submit-tour disabled>Request this tour <span aria-hidden="true">&rarr;</span></button>
                    </div>
                    <p class="tour-disclaimer">Distance includes dispatch from Monastir to your pickup and the return to Monastir after your tour. Final fare is recalculated when you submit.</p>
                </form>

                <aside class="tour-summary">
                    <p class="eyebrow">YOUR VEHICLE</p>
                    <div class="tour-car-photo"><img src="{{ $car->image_url }}" alt="{{ $car->year }} {{ $car->make }} {{ $car->model }}"></div>
                    <p class="car-year">{{ $car->year }} &middot; {{ $car->category }}</p>
                    <h2>{{ $car->make }} {{ $car->model }}</h2>
                    <div class="tour-car-meta"><span>{{ $car->seats }} seats</span><span>{{ $car->transmission }}</span></div>

                    <div class="quote-panel" data-quote-panel hidden>
                        <p class="quote-label">ESTIMATED TOUR FARE</p>
                        <p class="quote-total" data-quote-total>0.00 TND</p>
                        <div class="quote-row"><span>Billable distance</span><strong data-quote-distance>-</strong></div>
                        <div class="quote-row"><span>Estimated driving time</span><strong data-quote-duration>-</strong></div>
                        <div class="quote-row"><span>Base fee</span><strong data-quote-base>0.00 TND</strong></div>
                        <div class="quote-row"><span>Rate</span><strong data-quote-rate>{{ number_format((float) $car->price_per_km_tnd, 2) }} TND / km</strong></div>
                        <p class="quote-footnote">Estimate only; the final route and fare are confirmed by our team.</p>
                    </div>

                    <div class="tour-pricing-note">
                        <span class="pricing-check">&#10003;</span>
                        <p><strong>Transparent pricing</strong><br>{{ number_format((float) $car->price_per_km_tnd, 2) }} TND per km, including Monastir dispatch. No hidden distance charges.</p>
                    </div>
                    <p class="tour-provider-note">Address search and road distances are provided by OpenStreetMap and OSRM.</p>
                </aside>
            </div>

            <noscript><p class="tour-alert">JavaScript is required for address search and route pricing.</p></noscript>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush
