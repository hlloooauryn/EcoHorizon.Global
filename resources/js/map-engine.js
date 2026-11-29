/**
 * EcoHorizon Global — Centralized Multimodal Leaflet Map Engine
 * Features:
 * - Centralized Google Satellite Hybrid, Esri World Imagery + Labels, & Clean Vector layers
 * - Antimeridian-safe polyline rendering (±180° splitting)
 * - 3 unified status colors: Blue (#0284C7 In Transit), Amber (#F59E0B Delay/Exception/Customs), Emerald (#10B981 Delivered)
 * - Clean Glowing Dot (Active Position) + Small Waypoint Dot (Pending Stops only; Completed stops omitted) + Glowing Diamond (Destination)
 * - Full Exception Callouts inside route & marker popups
 * - Native Trackpad Gestures: 2-finger pan/slide + 2-finger pinch zoom-in/out
 */

const STATUS_PALETTE = {
    transit: {
        color: '#0284C7',
        glow: 'rgba(2, 132, 199, 0.65)',
        glowBg: 'rgba(2, 132, 199, 0.22)',
        badgeBg: '#E0F2FE',
        badgeText: '#0369A1',
    },
    warning: {
        color: '#F59E0B',
        glow: 'rgba(245, 158, 11, 0.72)',
        glowBg: 'rgba(245, 158, 11, 0.24)',
        badgeBg: '#FEF3C7',
        badgeText: '#B45309',
    },
    delivered: {
        color: '#10B981',
        glow: 'rgba(16, 185, 129, 0.65)',
        glowBg: 'rgba(16, 185, 129, 0.22)',
        badgeBg: '#DCFCE7',
        badgeText: '#047857',
    },
};

function resolveStatusTone(status, isAlert = false) {
    if (['DELIVERED', 'ARRIVED_AT_DESTINATION', 'DELIVERED_TO_WAREHOUSE', 'COMPLETED'].includes(status)) {
        return { key: 'delivered', ...STATUS_PALETTE.delivered };
    }
    if (
        isAlert ||
        ['DELAYED', 'DELIVERY_EXCEPTION', 'CRITICAL_EXCEPTION', 'CUSTOMS_CLEARANCE', 'CUSTOMS_HOLD', 'AWAITING_CUSTOMER_PICKUP'].includes(status)
    ) {
        return { key: 'warning', ...STATUS_PALETTE.warning };
    }
    return { key: 'transit', ...STATUS_PALETTE.transit };
}

function esc(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

/**
 * Antimeridian-safe segment splitter as client-side defense-in-depth.
 */
function splitSegmentsAtAntimeridian(points) {
    if (!Array.isArray(points) || points.length < 2) {
        return points && points.length ? [points] : [];
    }
    const segments = [];
    let current = [points[0]];

    for (let i = 1; i < points.length; i++) {
        const [lat1, lon1] = points[i - 1];
        const [lat2, lon2] = points[i];
        const dLon = lon2 - lon1;

        if (Math.abs(dLon) > 180) {
            if (dLon > 180) {
                const unwrapped = lon2 - 360;
                const t = Math.abs(unwrapped - lon1) > 1e-9 ? (-180 - lon1) / (unwrapped - lon1) : 0.5;
                const crossLat = lat1 + t * (lat2 - lat1);
                current.push([crossLat, -180]);
                segments.push(current);
                current = [[crossLat, 180], [lat2, lon2]];
            } else {
                const unwrapped = lon2 + 360;
                const t = Math.abs(unwrapped - lon1) > 1e-9 ? (180 - lon1) / (unwrapped - lon1) : 0.5;
                const crossLat = lat1 + t * (lat2 - lat1);
                current.push([crossLat, 180]);
                segments.push(current);
                current = [[crossLat, -180], [lat2, lon2]];
            }
        } else {
            current.push([lat2, lon2]);
        }
    }

    if (current.length) segments.push(current);
    return segments;
}

/**
 * Active cargo / origin glowing dot marker.
 */
function createGlowingCargoDotIcon(tone, isPulsing = true) {
    return L.divIcon({
        className: 'ehg-glow-marker',
        html: `
            <div class="ehg-glow-dot ${isPulsing ? 'is-pulsing' : ''}"
                 style="background:${tone.color};box-shadow:0 0 12px ${tone.glow};--ehg-glow:${tone.glow};--ehg-glow-bg:${tone.glowBg};">
            </div>
        `,
        iconSize: [0, 0],
        iconAnchor: [0, 0],
        popupAnchor: [0, -10],
    });
}

/**
 * Upcoming transit hub waypoint dot (7px circle; completed stops are omitted).
 */
function createWaypointDotIcon(tone) {
    return L.divIcon({
        className: 'ehg-glow-marker',
        html: `<div class="ehg-waypoint-dot" style="background:${tone.color};"></div>`,
        iconSize: [0, 0],
        iconAnchor: [0, 0],
        popupAnchor: [0, -8],
    });
}

/**
 * Destination glowing diamond marker (color follows shipment status).
 */
function createDestinationDiamondIcon(tone) {
    return L.divIcon({
        className: 'ehg-glow-marker',
        html: `
            <div class="ehg-dest-diamond"
                 style="background:${tone.color};box-shadow:0 0 14px ${tone.glow}, 0 2px 6px rgba(15,23,42,0.45);">
                <div class="ehg-dest-diamond-inner"></div>
            </div>
        `,
        iconSize: [0, 0],
        iconAnchor: [0, 0],
        popupAnchor: [0, -12],
    });
}

function createEventHistoryMarkerIcon(isException = false) {
    const color = isException ? '#D97706' : '#0284C7';
    return L.divIcon({
        className: 'ehg-glow-marker',
        html: `<div style="width:11px;height:11px;margin-left:-5.5px;margin-top:-5.5px;border-radius:9999px;background:${color};border:2px solid #FFFFFF;box-shadow:0 1px 4px rgba(15,23,42,0.5);"></div>`,
        iconSize: [0, 0],
        iconAnchor: [0, 0],
        popupAnchor: [0, -8],
    });
}

function buildExceptionBlockHtml(exceptions, i18n) {
    if (!Array.isArray(exceptions) || exceptions.length === 0) return '';

    return exceptions.map((ex) => {
        const impactText = ex.impact_on_eta_hours > 0 ? ` • +${ex.impact_on_eta_hours} ${esc(i18n.hours)}` : '';
        return `
            <div style="margin-top:8px;padding:7px 9px;border-radius:8px;background:#FFFBEB;border:1px solid #FDE68A;color:#78350F;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;font-size:10px;font-weight:800;text-transform:uppercase;">
                    <span>⚠️ ${esc(ex.category_label || i18n.exceptionAlert)}</span>
                    <span style="padding:1px 5px;border-radius:4px;background:#D97706;color:#FFF;">${esc(ex.severity)}${impactText}</span>
                </div>
                <div style="font-size:11px;margin-top:3px;color:#451A03;line-height:1.35;">${esc(ex.description)}</div>
                ${ex.action_taken ? `<div style="font-size:10px;margin-top:4px;color:#92400E;"><strong>${esc(i18n.mitigation)}:</strong> ${esc(ex.action_taken)}</div>` : ''}
            </div>
        `;
    }).join('');
}

function buildShipmentPopupHtml(s, i18n, detailUrlTemplate, tone) {
    const inspectHref = detailUrlTemplate ? detailUrlTemplate.replace('__NUMBER__', encodeURIComponent(s.tracking_number)) : '';
    const exceptionHtml = buildExceptionBlockHtml(s.active_exceptions, i18n);

    return `
        <div style="font-family:Inter,sans-serif;min-width:235px;max-width:300px;font-size:12px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;border-bottom:1px solid #E2E8F0;padding-bottom:5px;margin-bottom:6px;">
                <strong style="font-family:monospace;color:#0F172A;font-size:12px;">${esc(s.tracking_number)}</strong>
                <span style="font-size:10px;font-weight:700;padding:2px 7px;border-radius:9999px;background:${tone.badgeBg};color:${tone.badgeText};">${esc(s.status)}</span>
            </div>
            <div style="font-size:11px;color:#334155;line-height:1.45;">
                <div><span style="color:#0D9488;font-weight:700;">[O]</span> <strong>${esc(i18n.origin)}:</strong> ${esc(s.origin?.city || s.origin?.name)}</div>
                <div><span style="color:${tone.color};font-weight:700;">◆</span> <strong>${esc(i18n.destination)}:</strong> ${esc(s.destination?.city || s.destination?.name)}</div>
                <div><strong>${esc(i18n.carrier)}:</strong> ${esc(s.carrier || '-')}</div>
                ${s.cargo_description ? `<div><strong>${esc(i18n.cargo)}:</strong> ${esc(s.cargo_description)}</div>` : ''}
                ${s.eta ? `<div><strong>${esc(i18n.eta)}:</strong> ${esc(s.eta)}</div>` : ''}
            </div>
            ${exceptionHtml}
            ${inspectHref ? `
                <div style="margin-top:8px;padding-top:6px;border-top:1px solid #F1F5F9;text-align:right;">
                    <a href="${inspectHref}" style="color:#0284C7;font-weight:700;font-size:11px;text-decoration:none;">${esc(i18n.inspect)} &rarr;</a>
                </div>
            ` : ''}
        </div>
    `;
}

/**
 * Enable complete trackpad interaction:
 * - Two-finger slide on trackpad pans map smoothly ([deltaX, deltaY])
 * - Two-finger pinch (ctrlKey + deltaY wheel) zooms in/out around cursor
 */
function attachTouchpadController(container, map) {
    let pinchLocked = false;

    container.addEventListener('wheel', function (e) {
        if (e.ctrlKey || e.metaKey) {
            e.preventDefault();
            e.stopPropagation();

            if (pinchLocked) return;
            pinchLocked = true;
            setTimeout(() => { pinchLocked = false; }, 45);

            const rect = container.getBoundingClientRect();
            const point = L.point(e.clientX - rect.left, e.clientY - rect.top);
            const latLng = map.containerPointToLatLng(point);
            const currentZoom = map.getZoom();

            if (e.deltaY < 0 && currentZoom < map.getMaxZoom()) {
                map.setZoomAround(latLng, currentZoom + 1, { animate: true });
            } else if (e.deltaY > 0 && currentZoom > map.getMinZoom()) {
                map.setZoomAround(latLng, currentZoom - 1, { animate: true });
            }
            return;
        }

        e.preventDefault();
        e.stopPropagation();

        const dx = Math.abs(e.deltaX) > 0.2 ? e.deltaX : 0;
        const dy = Math.abs(e.deltaY) > 0.2 ? e.deltaY : 0;
        if (dx !== 0 || dy !== 0) {
            map.panBy([dx * 0.85, dy * 0.85], { animate: false });
        }
    }, { passive: false });
}

/**
 * Initialize a unified EcoHorizon Leaflet map instance.
 */
export function initEcoHorizonMap({
    elementId,
    mode = 'fleet',
    data = [],
    trackingPoints = [],
    mapConfig = {},
    defaultFilter = 'all',
    detailUrlTemplate = null,
    isShipmentDelayed = false,
    isShipmentDelivered = false,
    activeExceptions = [],
    tileButtons = {},
    filterButtons = {},
    onSelectShipment = null,
}) {
    const container = document.getElementById(elementId);
    if (!container || typeof L === 'undefined') return null;

    const i18n = {
        origin: 'Origin',
        destination: 'Destination',
        carrier: 'Carrier',
        cargo: 'Cargo',
        eta: 'ETA',
        mode: 'Mode',
        delivered: 'Delivered',
        exceptionAlert: 'Exception Alert',
        mitigation: 'Mitigation',
        hours: 'hrs',
        inspect: 'Inspect Details',
        trackLeg: 'Leg',
        ...(mapConfig.i18n || {}),
    };

    const tilesCfg = mapConfig.tiles || {};
    const boundsWorld = [[-85.05, -180], [85.05, 180]];

    const map = L.map(elementId, {
        dragging: true,
        scrollWheelZoom: false,
        touchZoom: true,
        doubleClickZoom: true,
        boxZoom: true,
        zoomControl: true,
        minZoom: 2,
        maxZoom: 18,
        maxBounds: boundsWorld,
        maxBoundsViscosity: 1.0,
        worldCopyJump: false,
    }).setView([18.0, 45.0], 2);

    attachTouchpadController(container, map);

    const esriLayers = [];
    if (tilesCfg.esri_satellite) {
        esriLayers.push(L.tileLayer(
            tilesCfg.esri_satellite,
            { maxZoom: 18, noWrap: true, bounds: boundsWorld, attribution: tilesCfg.attribution || '' }
        ));
    }
    if (tilesCfg.esri_reference) {
        esriLayers.push(L.tileLayer(
            tilesCfg.esri_reference,
            { maxZoom: 18, noWrap: true, bounds: boundsWorld, opacity: 0.72 }
        ));
    }

    const tileLayers = {
        esri_satellite: L.layerGroup(esriLayers),
        google_satellite: tilesCfg.google_satellite
            ? L.tileLayer(tilesCfg.google_satellite, { maxZoom: 19, noWrap: true, bounds: boundsWorld, attribution: tilesCfg.google_attribution || '' })
            : L.layerGroup(esriLayers),
        vector: tilesCfg.vector
            ? L.tileLayer(tilesCfg.vector, { maxZoom: 18, noWrap: true, bounds: boundsWorld, attribution: tilesCfg.vector_attribution || '' })
            : L.layerGroup(esriLayers),
    };

    let currentTileKey = mapConfig.defaultBasemap && tileLayers[mapConfig.defaultBasemap]
        ? mapConfig.defaultBasemap
        : 'esri_satellite';
    tileLayers[currentTileKey].addTo(map);

    function updateTileButtonStyles(activeKey) {
        Object.entries(tileButtons).forEach(([key, btnId]) => {
            const btn = document.getElementById(btnId);
            if (!btn) return;
            const isActive = key === activeKey;
            btn.dataset.active = isActive ? 'true' : 'false';
            btn.className = isActive
                ? 'cursor-pointer px-2.5 py-1 rounded-lg bg-brand-sky text-white shadow-2xs transition-all font-bold flex items-center gap-1 text-[11px]'
                : 'cursor-pointer px-2.5 py-1 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-all font-medium flex items-center gap-1 text-[11px]';
        });
    }
    updateTileButtonStyles(currentTileKey);

    function switchTile(key) {
        if (!tileLayers[key] || key === currentTileKey) return;
        Object.values(tileLayers).forEach((layer) => {
            if (map.hasLayer(layer)) map.removeLayer(layer);
        });
        tileLayers[key].addTo(map);
        currentTileKey = key;
        updateTileButtonStyles(key);
    }

    const featureLayer = L.layerGroup().addTo(map);
    let currentFilter = defaultFilter;
    const shipmentBoundsMap = {};
    let masterBounds = [];

    function renderSegments(segments, lineStyle, popupHtml) {
        segments.forEach((seg) => {
            if (!Array.isArray(seg) || seg.length < 2) return;
            const poly = L.polyline(seg, lineStyle);
            if (popupHtml) {
                poly.bindPopup(popupHtml, { className: 'ehg-leaflet-popup', maxWidth: 320 });
            }
            poly.addTo(featureLayer);
        });
    }

    function computeMidpoint(segments) {
        if (!segments.length || !segments[0].length) return null;
        const mainSeg = segments[Math.floor(segments.length / 2)] || segments[0];
        return mainSeg[Math.floor(mainSeg.length / 2)] || mainSeg[0];
    }

    function renderFleet() {
        featureLayer.clearLayers();
        masterBounds = [];

        const filtered = (data || []).filter((s) => {
            if (currentFilter === 'history') return Boolean(s.is_history);
            if (s.is_history) return false;
            if (currentFilter === 'all') return true;
            if (currentFilter === 'in_transit') return ['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'OUT_FOR_DELIVERY'].includes(s.status);
            if (currentFilter === 'delivered') return ['DELIVERED', 'ARRIVED_AT_DESTINATION', 'DELIVERED_TO_WAREHOUSE', 'COMPLETED'].includes(s.status);
            if (currentFilter === 'delayed') return Boolean(s.is_delayed || s.has_exception || ['DELAYED', 'CRITICAL_EXCEPTION', 'DELIVERY_EXCEPTION', 'CUSTOMS_CLEARANCE', 'AWAITING_CUSTOMER_PICKUP'].includes(s.status));
            return true;
        });

        filtered.forEach((s) => {
            if (!s.origin?.lat || !s.destination?.lat) return;
            const originCoord = [s.origin.lat, s.origin.lon];
            const destCoord = [s.destination.lat, s.destination.lon];
            const isAlert = Boolean(s.has_exception || s.is_delayed);
            const tone = resolveStatusTone(s.status, isAlert);
            const isDelivered = tone.key === 'delivered';
            const popupHtml = buildShipmentPopupHtml(s, i18n, detailUrlTemplate, tone);

            const legs = Array.isArray(s.legs) ? s.legs : [];
            const boundsForShipment = [originCoord, destCoord];
            let activePositionCoord = originCoord;

            if (legs.length > 0) {
                const activeLeg = legs.find((l) => l.status !== 'COMPLETED') || legs[legs.length - 1];
                if (activeLeg?.origin?.lat && activeLeg?.origin?.lon) {
                    const firstSeg = activeLeg.geometry_segments?.[0];
                    if (isDelivered) {
                        activePositionCoord = originCoord;
                    } else if (activeLeg.status === 'IN_TRANSIT' && Array.isArray(firstSeg) && firstSeg.length > 2) {
                        activePositionCoord = computeMidpoint(activeLeg.geometry_segments) || [activeLeg.origin.lat, activeLeg.origin.lon];
                    } else {
                        activePositionCoord = [activeLeg.origin.lat, activeLeg.origin.lon];
                    }
                }

                legs.forEach((leg, idx) => {
                    if (!leg.origin?.lat || !leg.destination?.lat) return;
                    const segs = (leg.geometry_segments && leg.geometry_segments.length)
                        ? leg.geometry_segments
                        : splitSegmentsAtAntimeridian([[leg.origin.lat, leg.origin.lon], [leg.destination.lat, leg.destination.lon]]);

                    renderSegments(segs, {
                        color: tone.color,
                        weight: tone.key === 'warning' ? 3.2 : 2.6,
                        opacity: leg.status === 'COMPLETED' && !isDelivered ? 0.45 : 0.88,
                        dashArray: tone.key === 'warning' ? '7, 5' : (leg.mode === 'air' ? '5, 5' : null),
                    }, popupHtml);

                    segs.forEach((pts) => pts.forEach((p) => boundsForShipment.push(p)));

                    // Only show pending/unvisited stopovers (completed stopovers are omitted to keep map clean)
                    if (idx > 0 && leg.status !== 'COMPLETED') {
                        L.marker([leg.origin.lat, leg.origin.lon], {
                            icon: createWaypointDotIcon(tone),
                        }).bindPopup(popupHtml, { className: 'ehg-leaflet-popup', maxWidth: 320 }).addTo(featureLayer);
                    }
                });
            } else {
                const segs = (s.fallback_geometry && s.fallback_geometry.length)
                    ? s.fallback_geometry
                    : splitSegmentsAtAntimeridian([originCoord, destCoord]);
                renderSegments(segs, {
                    color: tone.color,
                    weight: tone.key === 'warning' ? 3.2 : 2.6,
                    opacity: 0.88,
                    dashArray: tone.key === 'warning' ? '7, 5' : null,
                }, popupHtml);
                if (!isDelivered && segs.length) {
                    activePositionCoord = computeMidpoint(segs) || originCoord;
                }
            }

            // Active Cargo Position (Glowing Dot)
            L.marker(activePositionCoord, { icon: createGlowingCargoDotIcon(tone, !isDelivered) })
                .bindPopup(popupHtml, { className: 'ehg-leaflet-popup', maxWidth: 320 })
                .on('click', () => onSelectShipment && onSelectShipment(s))
                .addTo(featureLayer);

            // Destination Point (Glowing Diamond matching shipment status color)
            L.marker(destCoord, { icon: createDestinationDiamondIcon(tone) })
                .bindPopup(popupHtml, { className: 'ehg-leaflet-popup', maxWidth: 320 })
                .on('click', () => onSelectShipment && onSelectShipment(s))
                .addTo(featureLayer);

            shipmentBoundsMap[s.tracking_number] = boundsForShipment;
            masterBounds.push(originCoord, destCoord);
        });
    }

    function renderSingleRoute() {
        featureLayer.clearLayers();
        masterBounds = [];

        const legs = Array.isArray(data) ? data : [];
        const totalLegs = legs.length;
        const hasGlobalAlert = Boolean(isShipmentDelayed || (Array.isArray(activeExceptions) && activeExceptions.length > 0));
        const overallStatus = isShipmentDelivered ? 'DELIVERED' : (hasGlobalAlert ? 'DELAYED' : 'IN_TRANSIT');
        const shipmentTone = resolveStatusTone(overallStatus, hasGlobalAlert);

        const activeLegIdx = legs.findIndex((l) => l.status !== 'COMPLETED');
        const currentLegIndex = activeLegIdx >= 0 ? activeLegIdx : Math.max(0, totalLegs - 1);

        legs.forEach((leg, idx) => {
            if (!leg.origin?.lat || !leg.destination?.lat) return;
            const originCoord = [leg.origin.lat, leg.origin.lon];
            const destCoord = [leg.destination.lat, leg.destination.lon];
            const isFirst = idx === 0;
            const isLast = idx === totalLegs - 1;
            const legExceptions = Array.isArray(leg.exceptions) && leg.exceptions.length ? leg.exceptions : (isLast && hasGlobalAlert ? activeExceptions : []);
            const isLegAlert = (legExceptions.length > 0) || (hasGlobalAlert && idx === currentLegIndex);
            const isLegCompleted = leg.status === 'COMPLETED' || isShipmentDelivered;

            const legTone = isLegAlert
                ? resolveStatusTone('DELAYED', true)
                : (isLegCompleted ? resolveStatusTone('DELIVERED', false) : shipmentTone);

            const segs = (leg.geometry_segments && leg.geometry_segments.length)
                ? leg.geometry_segments
                : splitSegmentsAtAntimeridian([originCoord, destCoord]);

            const exHtml = buildExceptionBlockHtml(legExceptions, i18n);
            const legPopup = `
                <div style="font-family:Inter,sans-serif;min-width:215px;font-size:12px;">
                    <div style="font-weight:800;color:#0F172A;margin-bottom:4px;">${esc(i18n.trackLeg)} ${esc(leg.sequence)} (${esc((leg.mode || '').toUpperCase())})</div>
                    <div style="font-size:11px;color:#334155;">${esc(leg.origin.name)} &rarr; ${esc(leg.destination.name)}</div>
                    <div style="font-size:11px;color:#475569;margin-top:2px;">${esc(leg.carrier)} &bull; ${esc(leg.distance_km)} km</div>
                    ${exHtml}
                </div>
            `;

            renderSegments(segs, {
                color: legTone.color,
                weight: 3.6,
                opacity: isLegCompleted && !isShipmentDelivered ? 0.65 : 0.92,
                dashArray: isLegAlert ? '8, 5' : (leg.mode === 'air' ? '6, 6' : null),
            }, legPopup);

            segs.forEach((pts) => pts.forEach((p) => masterBounds.push(p)));

            if (idx === currentLegIndex && !isShipmentDelivered) {
                const activeCoord = (leg.status === 'IN_TRANSIT' && segs.length)
                    ? (computeMidpoint(segs) || originCoord)
                    : originCoord;
                L.marker(activeCoord, { icon: createGlowingCargoDotIcon(shipmentTone, true) })
                    .bindPopup(legPopup, { className: 'ehg-leaflet-popup', maxWidth: 320 })
                    .addTo(featureLayer);
            } else if (!isFirst && leg.status !== 'COMPLETED') {
                // Pending future stopover dot
                L.marker(originCoord, { icon: createWaypointDotIcon(shipmentTone) })
                    .bindPopup(`<b>${esc(leg.origin.name)}</b><br>${esc(i18n.carrier)}: ${esc(leg.carrier)}`)
                    .addTo(featureLayer);
            } else if (isFirst && isShipmentDelivered) {
                L.marker(originCoord, { icon: createGlowingCargoDotIcon(shipmentTone, false) })
                    .bindPopup(`<b>${esc(leg.origin.name)}</b><br><span style="color:#0D9488;font-weight:700;">${esc(i18n.origin)}</span>`)
                    .addTo(featureLayer);
            }

            if (isLast) {
                L.marker(destCoord, { icon: createDestinationDiamondIcon(shipmentTone) })
                    .bindPopup(`<b>${esc(leg.destination.name)}</b><br><span style="font-weight:700;color:${shipmentTone.color};">◆ ${esc(i18n.destination)}</span>${isShipmentDelivered ? `<br><span style="color:#10B981;font-weight:700;">${esc(i18n.delivered)}</span>` : ''}${exHtml}`)
                    .addTo(featureLayer);
            }
        });

        const points = Array.isArray(trackingPoints) ? trackingPoints : [];
        points.forEach((pt) => {
            if (typeof pt.lat !== 'number' || typeof pt.lon !== 'number') return;
            const coord = [pt.lat, pt.lon];
            const badgeBg = pt.is_exception ? '#FEF3C7' : '#E0F2FE';
            const badgeText = pt.is_exception ? '#B45309' : '#0369A1';
            const popupHtml = `
                <div style="font-family:Inter,sans-serif;min-width:210px;max-width:280px;font-size:12px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:4px;">
                        <strong style="color:#0F172A;font-size:12px;">${esc(pt.event_label || i18n.checkpoint || 'Checkpoint')}</strong>
                        <span style="font-size:10px;font-weight:700;padding:1px 6px;border-radius:9999px;background:${badgeBg};color:${badgeText};">${esc(pt.status)}</span>
                    </div>
                    <div style="font-size:11px;color:#334155;"><strong>${esc(i18n.location || 'Location')}:</strong> ${esc(pt.location_name)}</div>
                    <div style="font-size:10px;color:#64748B;font-family:monospace;margin-top:2px;">${esc(pt.event_time_utc)}</div>
                    ${pt.description ? `<div style="font-size:11px;color:#475569;margin-top:4px;line-height:1.35;">${esc(pt.description)}</div>` : ''}
                </div>
            `;
            L.marker(coord, { icon: createEventHistoryMarkerIcon(Boolean(pt.is_exception)) })
                .bindPopup(popupHtml, { className: 'ehg-leaflet-popup', maxWidth: 300 })
                .addTo(featureLayer);
            masterBounds.push(coord);
        });
    }

    function fitAll() {
        map.invalidateSize();
        if (masterBounds.length > 0) {
            map.fitBounds(masterBounds, { padding: [42, 42], maxZoom: mode === 'single' ? 7 : 5 });
        } else {
            map.setView([18.0, 45.0], 2);
        }
    }

    function fitWorld() {
        map.invalidateSize();
        map.setView([18.0, 30.0], 2);
    }

    function focusShipment(trackingNumber) {
        const b = shipmentBoundsMap[trackingNumber];
        if (!b || !b.length) return;
        map.invalidateSize();
        map.fitBounds(b, { padding: [55, 55], maxZoom: 6 });
    }

    function setFilter(nextFilter) {
        currentFilter = nextFilter;
        renderFleet();
        Object.entries(filterButtons).forEach(([key, btnId]) => {
            const el = document.getElementById(btnId);
            if (!el) return;
            el.dataset.active = key === nextFilter ? 'true' : 'false';
        });
        fitAll();
    }

    if (mode === 'fleet') {
        renderFleet();
    } else {
        renderSingleRoute();
    }

    fitAll();
    setTimeout(fitAll, 160);
    setTimeout(fitAll, 450);
    window.addEventListener('resize', () => map.invalidateSize());

    return {
        map,
        switchTile,
        setFilter,
        fitAll,
        fitWorld,
        focusShipment,
    };
}
