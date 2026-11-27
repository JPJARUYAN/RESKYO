<div class="rk-map-shell">
    <div class="rk-map-wrap rk-map-full">
        <div id="rk-map"></div>

        <div class="rk-map-legend">
            <div class="rk-map-legend-group">
                <div class="rk-map-live"><span class="rk-live-dot"></span> Live — {{ now()->format('H:i:s') }}</div>
            </div>
            <div class="rk-map-legend-group rk-map-panel-actions">
                <button type="button" id="rk-toggle-panel" class="rk-map-icon-btn" title="Hide legend & control panel">Hide panel</button>
            </div>
            <div class="rk-map-legend-group">
                <h4>Incident status</h4>
                <div class="rk-map-legend-item"><span class="rk-map-dot" style="background:#E01D25;"></span> Pending</div>
                <div class="rk-map-legend-item"><span class="rk-map-dot" style="background:#F5A623;"></span> Dispatched</div>
                <div class="rk-map-legend-item"><span class="rk-map-dot" style="background:#26C6B0;"></span> Ongoing / Resolved</div>
                <label class="rk-map-legend-item rk-map-toggle">
                    <input type="checkbox" id="rk-toggle-dispatched" checked>
                    <span style="color:#9fb2c8;">Show dispatched</span>
                </label>
                <label class="rk-map-legend-item rk-map-toggle">
                    <input type="checkbox" id="rk-toggle-resolved" checked>
                    <span style="color:#9fb2c8;">Show resolved</span>
                </label>
            </div>
            <div class="rk-map-legend-group">
                <h4>Responders</h4>
                <div class="rk-map-legend-item"><span class="rk-map-dot" style="background:#6B8AFF;"></span> Available</div>
                <div class="rk-map-legend-item"><span class="rk-map-dot" style="background:#F5A623;"></span> Responding</div>
                <div class="rk-map-legend-item"><span class="rk-map-dot" style="background:#7A8699;"></span> Unavailable</div>
                <label class="rk-map-legend-item rk-map-toggle">
                    <input type="checkbox" id="rk-toggle-responders" checked>
                    <span style="color:#9fb2c8;">Show responders</span>
                </label>
            </div>
            <div class="rk-map-legend-group">
                <h4>Prone areas</h4>
                <div class="rk-map-legend-item"><span class="rk-map-dot" style="background:#E01D25;"></span> Fire prone</div>
                <div class="rk-map-legend-item"><span class="rk-map-dot" style="background:#0B6B8A;"></span> Rescue prone</div>
                <div class="rk-map-legend-item"><span class="rk-map-dot" style="background:#F5A623;"></span> Accident prone</div>
                <div class="rk-map-legend-item"><span class="rk-map-dot" style="background:#7B4FD6;"></span> Medical prone</div>
                <label class="rk-map-legend-item rk-map-toggle">
                    <input type="checkbox" id="rk-toggle-prone" checked>
                    <span style="color:#9fb2c8;">Show prone areas</span>
                </label>
            </div>
        </div>

        <button type="button" id="rk-show-panel" class="rk-map-fab" title="Show legend & control panel">＋</button>
    </div>
</div>

@push('styles')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
@endpush

@push('scripts')
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const digos = @json(config('digos'));
        const center = [digos.center.lat, digos.center.lng];
        const bounds = L.latLngBounds(
            [digos.bounds.min_lat, digos.bounds.min_lng],
            [digos.bounds.max_lat, digos.bounds.max_lng]
        );

        const map = L.map('rk-map', {
            zoomControl: true,
            center,
            zoom: 12,
            minZoom: 10,
            maxBounds: bounds,
            maxBoundsViscosity: 1.0,
        });

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);

        L.polygon(digos.boundary, {
            color: '#0B6B8A',
            weight: 2,
            dashArray: '6 6',
            fill: false,
        }).addTo(map).bindTooltip('Digos City', { sticky: true });

        const statusColors = {
            pending_verification: '#E01D25',
            verified: '#F5A623',
            dispatched: '#F5A623',
            ongoing: '#26C6B0',
            resolved: '#26C6B0',
        };

        const responderColors = {
            available: '#6B8AFF',
            currently_responding: '#F5A623',
            unavailable: '#7A8699',
        };

        const reportColors = @json(\App\Http\Controllers\ProneGeoJsonController::TYPE_COLORS);

        // ── Incident markers ──────────────────────────────────────────────
        let incidentGroup = L.layerGroup().addTo(map);
        let showDispatched = true;
        let showResolved = true;

        function loadIncidents() {
            fetch(@json(route('map.geojson')))
                .then((res) => res.json())
                .then((data) => {
                    incidentGroup.clearLayers();
                    data.features.forEach((feature) => {
                        const p = feature.properties;
                        if (!showDispatched && p.status === 'dispatched') return;
                        if (!showResolved && p.status === 'resolved') return;

                        const coords = [feature.geometry.coordinates[1], feature.geometry.coordinates[0]];
                        const color = statusColors[p.status] || '#7A8699';

                        const marker = L.circleMarker(coords, {
                            radius: 10,
                            color: '#fff',
                            weight: 2,
                            fillColor: color,
                            fillOpacity: 0.9,
                        });

                        marker.bindPopup(
                            `<strong>${p.title}</strong><br>` +
                            `<span style="color:${color};font-weight:700;">${p.status.replace(/_/g, ' ')}</span><br>` +
                            `${p.barangay ?? ''}<br>${p.description}<br>` +
                            `<a href="${p.url}">View incident →</a>`
                        );

                        marker.addTo(incidentGroup);
                    });
                })
                .catch(() => {});
        }

        // ── Responder markers ─────────────────────────────────────────────
        let responderGroup = L.layerGroup().addTo(map);
        let responderTrailGroup = L.layerGroup().addTo(map);
        let showResponders = true;

        function loadResponders() {
            fetch(@json(route('map.responder-geojson')))
                .then((res) => res.json())
                .then((data) => {
                    responderGroup.clearLayers();
                    responderTrailGroup.clearLayers();
                    data.features.forEach((feature) => {
                        const p = feature.properties;
                        const coords = [feature.geometry.coordinates[1], feature.geometry.coordinates[0]];
                        const color = responderColors[p.availability] || '#7A8699';
                        const groupSize = p.group_size || 1;
                        const isGroup = groupSize > 1 || p.group_type === 'vehicle';

                        if (p.trail && p.trail.length > 1) {
                            L.polyline(p.trail.map(([lng, lat]) => [lat, lng]), {
                                color,
                                weight: 3,
                                opacity: 0.35,
                                dashArray: '4 4',
                            }).addTo(responderTrailGroup);
                        }

                        const marker = L.circleMarker(coords, {
                            radius: isGroup ? 17 : 12,
                            color: '#fff',
                            weight: 3,
                            fillColor: color,
                            fillOpacity: 0.95,
                        });

                        if (isGroup) {
                            marker.bindTooltip(String(groupSize), {
                                permanent: true,
                                direction: 'center',
                                className: 'rk-map-count',
                            });
                        }

                        const skills = p.skills && p.skills.length > 0 ? p.skills.slice(0, 4).join(', ') : '—';
                        const members = (p.members || []).join(', ');
                        let title = p.name;
                        if (p.group_type === 'vehicle') {
                            title = `<strong>${p.name}</strong><br><span style="color:#6b7280;">${p.organization || 'Vehicle'}</span>`;
                        } else if (p.group_type === 'proximity') {
                            title = `<strong>Responder group (${groupSize})</strong>`;
                        } else {
                            title = `<strong>${p.name}</strong>`;
                        }

                        marker.bindPopup(
                            title + '<br>' +
                            `<span style="color:${color};font-weight:700;">${(p.availability || '').replace(/_/g, ' ')}</span><br>` +
                            `Barangay: ${p.barangay || 'Unassigned'}<br>` +
                            (isGroup ? `Responders: ${members}<br>` : '') +
                            `Skills: ${skills}<br>` +
                            `<span style="color:#6b7280;">Updated ${p.updated || ''}</span>`
                        );

                        marker.addTo(responderGroup);
                    });
                })
                .catch(() => {});
        }

        // ── Prone areas ───────────────────────────────────────────────────
        let proneGroup = L.layerGroup().addTo(map);
        let proneVisible = true;

        function loadProneAreas() {
            fetch(@json(route('map.prone-geojson')) + '?days=14')
                .then((res) => res.json())
                .then((data) => {
                    proneGroup.clearLayers();
                    data.features.forEach((feature) => {
                        const p = feature.properties;
                        const color = p.color || reportColors[p.type_slug] || reportColors.other;
                        const coords = [feature.geometry.coordinates[1], feature.geometry.coordinates[0]];

                        if (feature.geometry.type === 'Polygon') {
                            const ring = feature.geometry.coordinates[0].map(([lng, lat]) => [lat, lng]);
                            const polygon = L.polygon(ring, {
                                color,
                                weight: 2,
                                dashArray: '4 6',
                                fillColor: color,
                                fillOpacity: 0.10,
                            });

                            polygon.bindTooltip(
                                `<strong>${p.name}</strong><br>` +
                                `<span style="color:${color};font-weight:700;">Prone to: ${p.type_name}</span><br>` +
                                `${p.barangay ?? ''}<br>` +
                                `<strong>${p.incident_count}</strong> report${p.incident_count === 1 ? '' : 's'} within ${(p.radius_m ?? 1000) / 1000} km`,
                                { sticky: true }
                            );

                            polygon.addTo(proneGroup);
                            return;
                        }

                        const marker = L.circleMarker(coords, {
                            radius: 6,
                            color: '#fff',
                            weight: 2,
                            fillColor: color,
                            fillOpacity: 0.95,
                        });

                        marker.bindTooltip(
                                `<strong>${p.name}</strong><br>` +
                                `<span style="color:${color};font-weight:700;">${p.type_name}</span>` +
                                `${p.status ? ' · ' + p.status.replace(/_/g, ' ').toUpperCase() : ''}` +
                                `${p.report_source ? ' · ' + p.report_source.replace(/_/g, ' ').toUpperCase() : ''}<br>` +
                                `${p.barangay ?? ''}<br>${p.description ?? ''}<br>` +
                                `<span style="color:#6b7280;">Reported ${p.created_at ? new Date(p.created_at).toLocaleString() : ''}</span>`,
                            { sticky: true }
                        );

                        marker.addTo(proneGroup);
                    });
                })
                .catch(() => {});
        }

        // ── Toggle: dispatched incidents ──────────────────────────────────
        const dispatchedToggle = document.getElementById('rk-toggle-dispatched');
        dispatchedToggle.addEventListener('change', () => {
            showDispatched = dispatchedToggle.checked;
            loadIncidents();
        });

        // ── Toggle: resolved incidents ───────────────────────────────────
        const resolvedToggle = document.getElementById('rk-toggle-resolved');
        resolvedToggle.addEventListener('change', () => {
            showResolved = resolvedToggle.checked;
            loadIncidents();
        });

        // ── Toggle: responder locations ───────────────────────────────────
        const responderToggle = document.getElementById('rk-toggle-responders');
        responderToggle.addEventListener('change', () => {
            showResponders = responderToggle.checked;
            if (showResponders) {
                responderGroup.addTo(map);
                responderTrailGroup.addTo(map);
                loadResponders();
            } else {
                map.removeLayer(responderGroup);
                map.removeLayer(responderTrailGroup);
            }
        });

        // ── Toggle: prone areas ───────────────────────────────────────────
        const proneToggle = document.getElementById('rk-toggle-prone');
        proneToggle.addEventListener('change', () => {
            proneVisible = proneToggle.checked;
            if (proneVisible) {
                proneGroup.addTo(map);
                loadProneAreas();
            } else {
                map.removeLayer(proneGroup);
            }
        });

        // ── Toggle: legend/control panel ──────────────────────────────────
        const legendBar = document.querySelector('.rk-map-legend');
        const panelToggleBtn = document.getElementById('rk-toggle-panel');
        const showPanelBtn = document.getElementById('rk-show-panel');
        function setPanelVisible(visible) {
            legendBar.style.display = visible ? '' : 'none';
            showPanelBtn.style.display = visible ? 'none' : 'flex';
            localStorage.setItem('rk-show-panel', visible ? '1' : '0');
        }
        panelToggleBtn.addEventListener('click', () => setPanelVisible(false));
        showPanelBtn.addEventListener('click', () => setPanelVisible(true));
        setPanelVisible(localStorage.getItem('rk-show-panel') !== '0');

        // ── Initial load + auto-refresh every 5s ─────────────────────────
        loadIncidents();
        loadResponders();
        loadProneAreas();
        setInterval(() => {
            loadIncidents();
            if (showResponders) loadResponders();
            if (proneVisible) loadProneAreas();
        }, 5000);
    });
</script>
@endpush
