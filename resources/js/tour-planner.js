const form = document.querySelector('[data-tour-planner]');

if (form) {
    const stopContainer = form.querySelector('[data-stops-container]');
    const stopTemplate = form.querySelector('[data-stop-template]');
    const errorPanel = form.querySelector('[data-tour-error]');
    const statusPanel = form.querySelector('[data-tour-status]');
    const quotePanel = document.querySelector('[data-quote-panel]');
    const submitButton = form.querySelector('[data-submit-tour]');
    const calculateButton = form.querySelector('[data-calculate-quote]');
    const carSelector = form.querySelector('[data-tour-car]');
    const baseLatitude = Number(form.dataset.baseLatitude);
    const baseLongitude = Number(form.dataset.baseLongitude);
    const map = window.L
        ? window.L.map('tour-map').setView([baseLatitude, baseLongitude], 9)
        : null;
    let routeLayer = null;
    let lastLocationSearch = 0;
    let quoteIsCurrent = false;
    let stopIndex = 0;

    if (map) {
        window.L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);
        window.L.marker([baseLatitude, baseLongitude]).addTo(map).bindPopup('Monastir dispatch base');
    }

    function showError(message) {
        errorPanel.textContent = message;
        errorPanel.hidden = false;
        statusPanel.hidden = true;
    }

    function showStatus(message) {
        statusPanel.textContent = message;
        statusPanel.hidden = false;
        errorPanel.hidden = true;
    }

    function clearMessages() {
        errorPanel.hidden = true;
        statusPanel.hidden = true;
    }

    function invalidateQuote() {
        quoteIsCurrent = false;
        submitButton.disabled = true;
        quotePanel.hidden = true;
    }

    function selectedLocation(field) {
        const latitude = Number(field.dataset.latitude);
        const longitude = Number(field.dataset.longitude);

        if (!field.dataset.label || !Number.isFinite(latitude) || !Number.isFinite(longitude)) {
            throw new Error('Search for each location and select a result before calculating the route.');
        }

        return {
            label: field.dataset.label,
            latitude,
            longitude,
        };
    }

    function collectTrip() {
        const pickup = selectedLocation(form.querySelector('[data-location-kind="pickup"]'));
        const destination = selectedLocation(form.querySelector('[data-location-kind="destination"]'));
        const stops = [...stopContainer.querySelectorAll('[data-location-field]')]
            .filter((field) => field.querySelector('[data-address]').value.trim() !== '')
            .map(selectedLocation);

        return { pickup, stops, destination };
    }

    function selectedCarOption() {
        return carSelector?.selectedOptions[0] ?? null;
    }

    function quoteUrl() {
        return selectedCarOption()?.dataset.quoteUrl || form.dataset.quoteUrl;
    }

    function storeUrl() {
        return selectedCarOption()?.dataset.storeUrl || form.dataset.storeUrl;
    }

    async function requestJson(url, payload) {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': form.dataset.csrf,
            },
            body: JSON.stringify(payload),
        });
        const result = await response.json();

        if (!response.ok) {
            const firstError = Object.values(result.errors || {})[0]?.[0];
            throw new Error(firstError || result.message || 'The request could not be completed.');
        }

        return result;
    }

    async function searchLocation(field) {
        const input = field.querySelector('[data-address]');
        const resultList = field.querySelector('[data-location-results]');
        const selectedMessage = field.querySelector('[data-selected-location]');
        const query = input.value.trim();

        if (query.length < 3) {
            showError('Enter at least 3 characters to search for a place.');
            return;
        }

        clearMessages();
        resultList.replaceChildren();
        field.querySelector('[data-search-location]').disabled = true;
        showStatus('Searching Tunisia for matching locations...');

        try {
            const waitTime = Math.max(0, 1000 - (Date.now() - lastLocationSearch));
            if (waitTime > 0) {
                await new Promise((resolve) => setTimeout(resolve, waitTime));
            }
            lastLocationSearch = Date.now();

            const url = new URL(form.dataset.locationUrl, window.location.origin);
            url.searchParams.set('query', query);
            const response = await fetch(url, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin',
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Location search is temporarily unavailable.');
            }

            if (result.locations.length === 0) {
                showError('No matching places found in Tunisia. Try a nearby town or a more specific name.');
                return;
            }

            showStatus('Select the correct place from the results.');
            result.locations.forEach((location) => {
                const option = document.createElement('button');
                option.className = 'location-option';
                option.type = 'button';
                option.setAttribute('role', 'option');
                option.textContent = location.label;
                option.addEventListener('click', () => {
                    input.value = location.label;
                    field.dataset.label = location.label;
                    field.dataset.latitude = location.latitude;
                    field.dataset.longitude = location.longitude;
                    selectedMessage.textContent = `Selected: ${location.label}`;
                    resultList.replaceChildren();
                    invalidateQuote();
                    showStatus('Location selected. Continue with the remaining stops, then calculate your fare.');
                });
                resultList.append(option);
            });
        } catch (error) {
            showError(error.message);
        } finally {
            field.querySelector('[data-search-location]').disabled = false;
        }
    }

    function renderQuote(quote, trip) {
        quotePanel.querySelector('[data-quote-total]').textContent = `${Number(quote.total_price_tnd).toFixed(2)} TND`;
        quotePanel.querySelector('[data-quote-distance]').textContent = `${Number(quote.distance_km).toFixed(2)} km`;
        quotePanel.querySelector('[data-quote-duration]').textContent = `${quote.duration_minutes} min`;
        quotePanel.querySelector('[data-quote-base]').textContent = `${Number(quote.base_fee_tnd).toFixed(2)} TND`;
        const quoteRate = quotePanel.querySelector('[data-quote-rate]');
        if (quoteRate) {
            quoteRate.textContent = `${Number(quote.price_per_km_tnd).toFixed(2)} TND / km`;
        }
        quotePanel.hidden = false;
        quoteIsCurrent = true;
        submitButton.disabled = false;

        if (map && quote.geometry) {
            if (routeLayer) {
                map.removeLayer(routeLayer);
            }

            routeLayer = window.L.geoJSON(quote.geometry, {
                style: { color: '#f27b5b', weight: 5, opacity: 0.85 },
            }).addTo(map);

            [trip.pickup, ...trip.stops, trip.destination].forEach((point) => {
                window.L.circleMarker([point.latitude, point.longitude], {
                    radius: 6,
                    color: '#fff',
                    weight: 2,
                    fillColor: '#1d3133',
                    fillOpacity: 1,
                }).addTo(map).bindPopup(point.label);
            });

            map.fitBounds(routeLayer.getBounds(), { padding: [24, 24] });
        }
    }

    form.addEventListener('input', (event) => {
        if (!event.target.matches('[data-address]')) {
            return;
        }

        const field = event.target.closest('[data-location-field]');
        delete field.dataset.label;
        delete field.dataset.latitude;
        delete field.dataset.longitude;
        field.querySelector('[data-selected-location]').textContent = 'Search and select a result to set this location.';
        field.querySelector('[data-location-results]').replaceChildren();
        invalidateQuote();
        clearMessages();
    });

    form.addEventListener('change', (event) => {
        if (!event.target.matches('[data-tour-car]')) {
            return;
        }

        const option = selectedCarOption();
        const carLabel = document.querySelector('[data-selected-car-label]');
        const carRate = document.querySelector('[data-selected-car-rate]');

        if (carLabel && option) {
            carLabel.textContent = option.dataset.carLabel;
        }
        if (carRate && option) {
            carRate.textContent = Number(option.dataset.rate).toFixed(2);
        }

        invalidateQuote();
        clearMessages();
    });

    form.addEventListener('click', async (event) => {
        const searchButton = event.target.closest('[data-search-location]');
        const addStopButton = event.target.closest('[data-add-stop]');
        const removeStopButton = event.target.closest('[data-remove-stop]');
        const quoteButton = event.target.closest('[data-calculate-quote]');

        if (searchButton) {
            await searchLocation(searchButton.closest('[data-location-field]'));
        }

        if (addStopButton) {
            if (stopContainer.querySelectorAll('[data-location-field]').length >= 5) {
                showError('A tour can include up to 5 optional stops.');
                return;
            }

            const fragment = stopTemplate.content.cloneNode(true);
            const field = fragment.querySelector('[data-location-field]');
            const input = field.querySelector('[data-address]');
            const label = field.querySelector('[data-stop-label]');
            const stopNumber = ++stopIndex;
            input.id = `tour_stop_${stopNumber}`;
            label.htmlFor = input.id;
            label.textContent = `Optional stop ${stopNumber}`;
            stopContainer.append(fragment);
            invalidateQuote();
            clearMessages();
        }

        if (removeStopButton) {
            removeStopButton.closest('[data-location-field]').remove();
            invalidateQuote();
            clearMessages();
        }

        if (quoteButton) {
            clearMessages();
            calculateButton.disabled = true;
            showStatus('Calculating the route from Monastir and estimating your fare...');

            try {
                const trip = collectTrip();
                const quote = await requestJson(quoteUrl(), trip);
                renderQuote(quote, trip);
                showStatus('Route calculated. You can now submit your tour request.');
            } catch (error) {
                showError(error.message);
                invalidateQuote();
            } finally {
                calculateButton.disabled = false;
            }
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        clearMessages();

        if (!quoteIsCurrent) {
            showError('Calculate the route and fare before submitting your tour request.');
            return;
        }

        submitButton.disabled = true;
        showStatus('Submitting your tour request...');

        try {
            const trip = collectTrip();
            const result = await requestJson(storeUrl(), {
                customer_name: form.elements.customer_name.value,
                customer_email: form.elements.customer_email.value,
                tour_date: form.elements.tour_date.value,
                ...trip,
            });
            showStatus(result.message);
            submitButton.textContent = 'Tour request sent';
        } catch (error) {
            showError(error.message);
            submitButton.disabled = false;
        }
    });
}
