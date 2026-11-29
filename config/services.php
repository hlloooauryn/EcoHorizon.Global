<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | Stores configuration for external telemetry, geospatial tile layers,
    | multimodal routing services, and GLEC carbon accounting standards.
    |
    */

    'open_meteo' => [
        'url' => env('OPEN_METEO_BASE_URL', 'https://api.open-meteo.com/v1/forecast'),
        'timeout' => (int) env('OPEN_METEO_TIMEOUT', 3),
        'cache_ttl' => (int) env('OPEN_METEO_CACHE_TTL', 900),
    ],

    'maps' => [
        'default_basemap' => env('MAP_DEFAULT_BASEMAP', 'esri_satellite'),
        'tile_url' => env('MAP_TILE_URL', 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'),
        'reference_url' => env('MAP_REFERENCE_URL', 'https://services.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}'),
        'google_satellite_url' => env('MAP_GOOGLE_SATELLITE_URL', 'https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}'),
        'vector_url' => env('MAP_VECTOR_URL', 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}'),
        'attribution' => env('MAP_ATTRIBUTION', '&copy; Esri &mdash; Earthstar Geographics'),
        'google_attribution' => env('MAP_GOOGLE_ATTRIBUTION', '&copy; Google Maps Satellite'),
        'vector_attribution' => env('MAP_VECTOR_ATTRIBUTION', '&copy; Esri &mdash; OpenStreetMap contributors'),
    ],

    'routing' => [
        'provider' => env('ROUTING_PROVIDER', 'osrm'),
        'osrm_url' => env('OSRM_BASE_URL', 'https://router.project-osrm.org'),
        'timeout' => (int) env('ROUTING_TIMEOUT', 4),
        'cache_ttl' => (int) env('ROUTING_CACHE_TTL', 86400),
    ],

    'geocoding' => [
        'provider' => env('GEOCODING_PROVIDER', 'geoapify'),
        'geoapify_key' => env('GEOAPIFY_API_KEY'),
        'geoapify_url' => env('GEOAPIFY_AUTOCOMPLETE_URL', 'https://api.geoapify.com/v1/geocode/autocomplete'),
        'nominatim_url' => env('NOMINATIM_SEARCH_URL', 'https://nominatim.openstreetmap.org/search'),
        'user_agent' => env('GEOCODING_USER_AGENT', 'EcoHorizonGlobal/1.0'),
        'timeout' => (int) env('GEOCODING_TIMEOUT', 4),
        'cache_ttl' => (int) env('GEOCODING_CACHE_TTL', 3600),
    ],

    'portal' => [
        'subdomain_isolation' => env('PORTAL_SUBDOMAIN_ISOLATION', 'auto'),
        'root_domain' => env('PORTAL_ROOT_DOMAIN'),
        'admin_host' => env('PORTAL_ADMIN_HOST', 'eco-horizon-admin.vercel.app'),
        'operator_host' => env('PORTAL_OPERATOR_HOST', 'eco-horizon-operator.vercel.app'),
        'customer_host' => env('PORTAL_CUSTOMER_HOST', 'eco-horizon-global.vercel.app'),
        'force_https' => (bool) env('PORTAL_FORCE_HTTPS', false),
    ],

    'glec' => [
        'factor_source' => env('GLEC_FACTOR_SOURCE', 'GLEC Framework v3.0'),
    ],

];
