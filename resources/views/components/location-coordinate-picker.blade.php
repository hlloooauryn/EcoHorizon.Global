@props([
    'latitude' => old('latitude', '-6.10250'),
    'longitude' => old('longitude', '106.88330'),
    'pickerId' => 'locationCoordinatePicker',
])

<div class="space-y-3">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="{{ $pickerId }}_lat" class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Latitude') }} *</label>
            <input type="text" inputmode="decimal" id="{{ $pickerId }}_lat" name="latitude" required
                   value="{{ old('latitude', $latitude) }}"
                   placeholder="-6.10250"
                   class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 font-mono">
        </div>
        <div>
            <label for="{{ $pickerId }}_lon" class="block text-xs font-bold text-slate-700 uppercase mb-1">{{ __('Longitude') }} *</label>
            <input type="text" inputmode="decimal" id="{{ $pickerId }}_lon" name="longitude" required
                   value="{{ old('longitude', $longitude) }}"
                   placeholder="106.88330"
                   class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 font-mono">
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 overflow-hidden bg-slate-50">
        <div class="px-3 py-2 bg-slate-100/80 border-b border-slate-200 flex items-center justify-between text-[11px] text-slate-600">
            <span>{{ __('Click on the OpenStreetMap canvas or drag the marker to synchronize exact terminal coordinates.') }}</span>
            <span class="font-mono text-slate-500" id="{{ $pickerId }}_readout"></span>
        </div>
        <div id="{{ $pickerId }}_map" class="w-full h-56 z-0"></div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const latInput = document.getElementById('{{ $pickerId }}_lat');
        const lonInput = document.getElementById('{{ $pickerId }}_lon');
        const readout = document.getElementById('{{ $pickerId }}_readout');
        const mapEl = document.getElementById('{{ $pickerId }}_map');
        if (!latInput || !lonInput || !mapEl || typeof window.L === 'undefined') return;

        const normalizeCoord = (val) => window.EcoHorizonCargoForm
            ? window.EcoHorizonCargoForm.normalizeDecimalInput(val)
            : String(val ?? '').trim().replace(',', '.');

        const parseCoord = (val, fallback, min, max) => {
            const cleaned = normalizeCoord(val);
            const num = parseFloat(cleaned);
            return Number.isFinite(num) && num >= min && num <= max ? num : fallback;
        };

        let initLat = parseCoord(latInput.value, -6.1025, -90, 90);
        let initLon = parseCoord(lonInput.value, 106.8833, -180, 180);

        const miniMap = window.L.map(mapEl, {
            center: [initLat, initLon],
            zoom: 6,
            scrollWheelZoom: false,
        });

        window.L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(miniMap);

        const marker = window.L.marker([initLat, initLon], { draggable: true }).addTo(miniMap);

        const updateReadout = (lat, lon) => {
            if (readout) {
                readout.textContent = `${lat.toFixed(5)}, ${lon.toFixed(5)}`;
            }
        };

        const syncFromPin = (latLng) => {
            const lat = Math.max(-90, Math.min(90, latLng.lat));
            const lon = Math.max(-180, Math.min(180, latLng.lng));
            latInput.value = lat.toFixed(5);
            lonInput.value = lon.toFixed(5);
            updateReadout(lat, lon);
        };

        marker.on('dragend', () => syncFromPin(marker.getLatLng()));
        miniMap.on('click', (e) => {
            marker.setLatLng(e.latlng);
            syncFromPin(e.latlng);
        });

        const syncFromInputs = () => {
            const normLat = normalizeCoord(latInput.value);
            const normLon = normalizeCoord(lonInput.value);
            const lat = parseFloat(normLat);
            const lon = parseFloat(normLon);
            if (Number.isFinite(lat) && lat >= -90 && lat <= 90 && Number.isFinite(lon) && lon >= -180 && lon <= 180) {
                marker.setLatLng([lat, lon]);
                miniMap.panTo([lat, lon]);
                updateReadout(lat, lon);
            }
        };

        latInput.addEventListener('change', () => {
            latInput.value = normalizeCoord(latInput.value);
            syncFromInputs();
        });
        lonInput.addEventListener('change', () => {
            lonInput.value = normalizeCoord(lonInput.value);
            syncFromInputs();
        });

        updateReadout(initLat, initLon);
        setTimeout(() => miniMap.invalidateSize(), 200);
    });
</script>
