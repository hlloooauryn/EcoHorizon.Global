import './bootstrap';
import L from 'leaflet';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import { Chart, registerables } from 'chart.js';
import Alpine from 'alpinejs';
import { initEcoHorizonMap } from './map-engine';
import {
    normalizeDecimalInput,
    parseNormalizedNumber,
    formatKgValue,
    createManifestStateMixin,
    attachManifestState,
} from './cargo-form';

Chart.register(...registerables);

delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

window.L = L;
window.Chart = Chart;
window.Alpine = Alpine;
window.EcoHorizonMap = { init: initEcoHorizonMap };
window.EcoHorizonCargoForm = {
    normalizeDecimalInput,
    parseNormalizedNumber,
    formatKgValue,
    createManifestStateMixin,
    attachManifestState,
};

Alpine.start();
