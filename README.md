# EcoHorizon Global
### Enterprise Multimodal Freight Visibility & Carbon Intelligence Platform
> *"Track Every Journey. Verify Every Milestone. Move Toward a Greener Future."*

[![Laravel](https://img.shields.io/badge/Laravel-11.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![MySQL](https://img.shields.io/badge/MySQL-8.x-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-3.4-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com)
[![Leaflet + OpenStreetMap](https://img.shields.io/badge/GIS-Leaflet%20%2B%20OpenStreetMap-7EBC6F?style=for-the-badge&logo=openstreetmap&logoColor=white)](https://www.openstreetmap.org)
[![Carbon Standard](https://img.shields.io/badge/Carbon_Standard-GLEC_v3.0%20%2F%20ISO_14083-0284C7?style=for-the-badge)](docs/ARCHITECTURE.md)

---

## Table of Contents

1. [Problem Statement & Platform Overview](#1-problem-statement--platform-overview)
2. [Core Platform Capabilities](#2-core-platform-capabilities)
3. [Technology Stack & Domain Services](#3-technology-stack--domain-services)
4. [Role-Based Access Control (RBAC) & Local Demo Credentials](#4-role-based-access-control-rbac--local-demo-credentials)
5. [Seeded Multimodal Reference Scenarios](#5-seeded-multimodal-reference-scenarios)
6. [Local Setup & Installation Guide](#6-local-setup--installation-guide)
7. [Automated Test Suite](#7-automated-test-suite)
8. [REST API Reference & Postman Collection](#8-rest-api-reference--postman-collection)
9. [Technical Documentation Index](#9-technical-documentation-index)
10. [Known Limitations](#10-known-limitations)
11. [Attribution & External Resources](#11-attribution--external-resources)
12. [AI Assistance & Development Disclosure](#12-ai-assistance--development-disclosure)

---

## 1. Problem Statement & Platform Overview

International freight shipments rarely travel on a single vehicle from shipper to consignee. Commercial consignments frequently transition from overland haulage to ocean container vessels or dedicated cargo aircraft before clearing customs and entering final-mile distribution. Standard retail parcel trackers collapse these journeys into generic statuses, creating **visibility blind spots**, **premature "delivered" claims at intermediate ports**, **opaque delay escalation**, and **no standardized carbon accounting**.

**EcoHorizon Global** solves these operational gaps with a multi-role Laravel platform designed around commercial multimodal logistics:

- **End-to-End Leg Visibility:** Breaks consignments into sequential **Sea**, **Land**, and **Air** transport legs (`transport_legs`), preserving carrier details, distances, schedules, and transshipment hubs.
- **Contractual Handover Protection:** Strictly separates `DOOR_TO_PORT`, `PORT_TO_PORT`, and `B2B` service-level agreements (`service_levels`), preventing premature `DELIVERED` transitions upon port/airport arrival and enforcing Proof of Delivery (`receiver_name` / dock receipt notes) when required.
- **Deterministic ETA Delay & Escalation Engine:** Compares updated ETA vs expected arrival (`original_eta`) against Admin-configurable thresholds (`system_settings`: grace tolerance and severity tiers `0–6h` **LOW**, `>6–24h` **MEDIUM**, `>24–72h` **HIGH**, `>72h` **CRITICAL**).
- **GLEC Framework v3.0 / ISO 14083 Carbon Intelligence:** Calculates emissions per leg (`kg CO₂e = weight_tonnes × distance_km × factor_g_per_t_km / 1000`) from database-backed emission factors alongside primary **Kilogram (`kg`)** cargo inputs and itemized HS-code manifests.
- **Role-Scoped Security & Auditability:** Enforces backend middleware + `ShipmentPolicy` authorization, immutable `audit_logs` with before/after attribute diffs, Sanctum Bearer REST APIs, and strict separation of internal operator notes from customer/public views (`is_customer_visible`).

---

## 2. Core Platform Capabilities

- **Public Consignment Tracking (`/track/{tracking_number}`):** Unauthenticated tracking by consignment code or cross-item/HS-code search, masked enterprise shipper/receiver privacy, live multimodal Leaflet map (with Esri Satellite, Google Satellite Hybrid, & OpenStreetMap Vector layers and full attribution), chronological milestones, delay reason/threshold transparency, and observational terminal weather status.
- **Public GLEC v3.0 Carbon Calculator (`/`):** Interactive sustainability estimator using primary `kg` cargo sliders backed directly by live database modal emission factors.
- **Customer Visibility Portal (`/customer/dashboard`, `/customer/reports`):** Scoped strictly to `customer_user_id === Auth::id()`, featuring server-side search/filter/sorting/pagination, interactive fleet radar map, clickable milestone notifications, printable/CSV ESG Carbon Statements, and `is_customer_visible` filtering across all web & API endpoints.
- **Logistics Operator Desk (`/operator/dashboard`, `/operator/reports`, `/tracking`):** Live DB KPI cards (including global `Delay Rate %`), Chart.js fleet distribution chart, strict sequential shipment lifecycle transitions (`ShipmentLifecycleService`), chronological timeline guard (`event_time >= latest event`), sequential exception workflow (`OPEN` → `INVESTIGATING` → `RESOLVED`), operator actor visibility, and CSV/printable Executive SLA Reports.
- **Administrator Control Tower (`/admin/*`):** Global analytics, Chart.js modal share, User Management (with self-demote/last-admin lockouts), Master Carriers, Master Locations (with coordinate validation + Leaflet mini-picker), Carbon Emission Factors, runtime Delay Threshold Rules (`/admin/delay-thresholds`), and filterable System Audit Logs with before/after field diffs.
- **Bilingual Localization (EN ↔ ID):** Instant language switcher persisted across session & cookie with complete 1:1 parity between `lang/en.json` and `lang/id.json`.

---

## 3. Technology Stack & Domain Services

| Layer | Technology | Notes |
| :--- | :--- | :--- |
| **Backend Framework** | Laravel 11.x (PHP 8.3+) | Service-layered architecture (`14` domain services in `app/Services/`) |
| **Frontend UI** | Blade + Tailwind CSS 3.4 + Alpine.js + Vanilla JS | Responsive mobile drawer sidebar, print stylesheets, modular JS (`map-engine.js`, `cargo-form.js`) |
| **Asset Bundling** | Vite 6.x | Local Leaflet & Chart.js asset compilation (`npm run build`) |
| **Relational Database** | MySQL 8+ (Local & Cloud SSL) / SQLite | Strict FK constraints, unique keys, indexes across `14` domain tables |
| **GIS & Mapping** | Leaflet.js + Esri / Google / OpenStreetMap Tiles | Antimeridian-safe polyline splitting, Dijkstra sea-lane graph, cached OSRM road geometry |
| **Data Visualization** | Chart.js 4.4 | Admin modal share doughnut, Operator fleet status chart, Sustainability mode comparison |
| **External Integrations** | Open-Meteo Weather, Geoapify / OSM Nominatim Geocoding, OSRM Routing | Config-driven timeouts, `.env` API keys, persistent cache (never caching empty errors), safe offline fallbacks |
| **REST API Auth** | Laravel Sanctum | Bearer token authentication, server throttling, uniform sanitized JSON responses |
| **Testing** | PHPUnit 11 | Feature, Unit, Security/RBAC, API, Routing, Carbon, Lifecycle & i18n automated suites |

---

## 4. Role-Based Access Control (RBAC) & Local Demo Credentials

Server-side access is enforced via `RoleMiddleware`, `ShipmentPolicy`, and `PortalHostService`.

| Role | Primary Dashboard | Seeded Local Email | Authority Scope |
| :--- | :--- | :--- | :--- |
| **Administrator** | `/admin/dashboard` | `admin@ecohorizon.com` | Full governance: Users, Master Carriers, Locations, Emission Factors, Delay Thresholds, Audit Logs, Shipment Delete. |
| **Logistics Operator** | `/operator/dashboard` | `operator@ecohorizon.com` | Operational dispatch: Create/Edit Shipments, Manage Legs, Record Events, Raise/Investigate/Resolve Exceptions, Confirm Delivery, SLA Reports. |
| **Customer** | `/customer/dashboard` | `customer@globalcargo.com` | Scoped portal (`customer_user_id` only): Track own consignments, interactive corridors, personal Sustainability analytics & ESG CSV statements. |
| **Customer (Secondary)** | `/customer/dashboard` | `buyer@bavariaindustries.de` | Isolated secondary customer account for verifying cross-tenant 403 authorization boundaries. |

> **Local Seeder Password:** All local sample accounts seeded by `DemoSampleSeeder` use the password configured in `SAMPLE_USER_PASSWORD` (default `password123` when `APP_ENV` is `local` or `testing`). Do **not** use sample passwords in production; use `INITIAL_ADMIN_EMAIL` and `INITIAL_ADMIN_PASSWORD` via `php artisan ecohorizon:ensure-admin`.

---

## 5. Seeded Multimodal Reference Scenarios

Running database seeders in `local` or `testing` mode populates realistic consignments, legs, events, items, and exceptions, including:

- **`EHG-20261110-JKTRTM`** — Transcontinental Indonesia → Rotterdam shipment (`Door-to-Port`) showcasing multi-leg transitions and waypoint geometry.
- **`EHG-20261116-SINHAM`** — Singapore → Hamburg maritime shipment highlighting an active **Adverse Weather Disruption** and ETA delay impact.
- **`EHG-20261119-PUSSYD`** — Busan → Sydney corridor consignment demonstrating regional Asia-Pacific multimodal transit.
- **`EHG-20261127-JKTSIN`** — Jakarta → Singapore express/regional corridor consignment for subdomain & tracking tests.

---

## 6. Local Setup & Installation Guide

### Prerequisites
- PHP `^8.3` (`pdo_mysql` / `pdo_sqlite`, `mbstring`, `openssl`, `curl`, `zip`)
- Composer `^2.2`
- Node.js `^18` / `^20` / `^22` & NPM
- MySQL `8.0+` (Laragon, XAMPP, or Docker) or SQLite 3

### Step-by-Step Setup (MySQL 8 / Laragon)

```bash
# 1. Clone the repository and enter the project directory
git clone <repository-url> ecohorizon-global
cd ecohorizon-global

# 2. Install PHP and JavaScript dependencies
composer install
npm install

# 3. Configure environment variables
cp .env.example .env
php artisan key:generate
```

Edit `.env` to configure your local database and optional API keys:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecohorizon_global
DB_USERNAME=root
DB_PASSWORD=

# Optional for live Geoapify autocomplete (falls back cleanly to OSM Nominatim if empty)
GEOAPIFY_API_KEY=
```

Create the MySQL schema (`CREATE DATABASE ecohorizon_global CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;`), then run migrations, seeders, and asset compilation:

```bash
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Visit **http://127.0.0.1:8000** in your browser.

> **Production / Vercel Serverless Deployment:** Configuration files (`vercel.json`, `api/index.php`, `.vercelignore`) and SSL MySQL support (`MYSQL_ATTR_SSL_CA`) are included. Note that when operating in single-domain mode vs 3-subdomain mode (`admin.` / `operator.` / primary host), `PORTAL_SUBDOMAIN_ISOLATION` governs per-host login scoping (`auto` vs `false`). Always run `php artisan migrate --force` and `php artisan ecohorizon:ensure-admin` against your Cloud MySQL instance on schema updates.

---

## 7. Automated Test Suite

Tests execute against isolated in-memory SQLite (`phpunit.xml`) and verify RBAC security, state machines, API sanitization, GLEC math, multimodal routing, geocoding fallbacks, and bilingual i18n parity:

```bash
php artisan test
```

Frontend production bundle check:
```bash
npm run build
```

---

## 8. REST API Reference & Postman Collection

All REST API endpoints under `/api/*` and `/api/v1/*` enforce Laravel Sanctum Bearer authentication (for protected routes), throttling, server-side pagination & filtering, and sanitized JSON error responses (`401`, `403`, `404`, `422`, `429`, `500`) without exposing stack traces.

| Category | Endpoints |
| :--- | :--- |
| **Sanctum Auth** | `POST /api/register`, `POST /api/login`, `POST /api/logout`, `GET /api/user` |
| **Shipments** | `GET /api/shipments` (filters: `status`, `search`, `carrier`, `origin_location_id`, `destination_location_id`, `delayed`, `sort`), `POST /api/shipments` (`cargo_weight_kg` or `cargo_weight_tonnes`), `GET/PUT/PATCH/DELETE /api/shipments/{id}` |
| **Tracking** | `GET /api/shipments/{id}/tracking`, `POST /api/shipments/{id}/tracking`, `GET /api/track/{tracking_number}`, `GET /api/v1/track/{tracking_number}` |
| **Exceptions** | `GET /api/shipments/{id}/exceptions`, `POST /api/shipments/{id}/exceptions`, `PATCH /api/exceptions/{id}` (sequential `OPEN` → `INVESTIGATING` → `RESOLVED`) |
| **Reference & CO₂e** | `GET/POST /api/carriers`, `GET/POST /api/locations`, `GET /api/v1/shipments/{tracking_number}/emissions`, `GET /api/v1/reference/emission-factors`, `GET /api/v1/reference/service-levels` |

Import the synchronized Postman collection from the project root:
- **[ecohorizon_postman_collection.json](ecohorizon_postman_collection.json)**

---

## 9. Technical Documentation Index

- **[docs/ERD.md](docs/ERD.md)** — Mermaid Entity-Relationship Diagram covering all 14 domain tables.
- **[docs/DATA_DICTIONARY.md](docs/DATA_DICTIONARY.md)** — Column-by-column schema specification, types, foreign keys, and indexes.
- **[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)** — Service Layer breakdown, Lifecycle State Machine diagram, GLEC methodology, and routing/external resilience design.

---

## 10. Known Limitations

1. **Observational Weather Telemetry:** Open-Meteo integration (`ExternalWeatherService`) reports current terminal atmospheric conditions with cached offline fallbacks. Weather severity warnings act strictly as operational advisories and are **not** deterministic delay predictions.
2. **Overland Routing & Maritime Geometry Bounds:** Road geometries rely on the public OSRM demo server for overland spans under `5,500 km` straight-line distance and fall back gracefully to curved overland corridors when unreachable. Sea corridors follow a static Dijkstra graph of strategic global chokepoints/straits rather than live AIS vessel transponders.
3. **Simulated Carrier & Customs Status Feeds:** Milestone events, container handovers, and Proof of Delivery confirmations are logged by authenticated Operators or via the Sanctum REST API rather than webhook telemetry from third-party ocean carrier EDIs.
4. **Synchronous Vercel Serverless Execution:** Mail and queue drivers default to `log` / `database` without dedicated background queue workers on serverless Vercel deployments.

---

## 11. Attribution & External Resources

EcoHorizon Global builds upon and credits the following open-source libraries, standards, and geospatial data providers:

- **Application & Frontend Frameworks:** [Laravel](https://laravel.com) (MIT), [Tailwind CSS](https://tailwindcss.com) (MIT), [Alpine.js](https://alpinejs.dev) (MIT), [Heroicons](https://heroicons.com) (MIT), [Chart.js](https://www.chartjs.org) (MIT).
- **Mapping & Geospatial Basemaps:**
  - [Leaflet.js](https://leafletjs.com) (BSD 2-Clause)
  - **OpenStreetMap Contributors** (`&copy; OpenStreetMap contributors`) — Standard Vector basemap tiles (`tile.openstreetmap.org`) and fallback Nominatim geocoding.
  - **Esri World Imagery & Reference Boundaries** (`&copy; Esri — Earthstar Geographics`) — Satellite basemap layer.
  - **Google Maps Satellite Hybrid** (`&copy; Google Maps Satellite`) — Optional hybrid imagery layer.
- **External APIs & Scientific Methodology:**
  - **OSRM (Open Source Routing Machine)** — Overland corridor routing (`router.project-osrm.org`).
  - **Open-Meteo Weather API** — Real-time weather telemetry (`api.open-meteo.com`, CC BY 4.0).
  - **Geoapify** — Place autocomplete & geocoding when `GEOAPIFY_API_KEY` is configured.
  - **Smart Freight Centre GLEC Framework v3.0 / ISO 14083 & IMO MEPC.308(73)** — Emission factor baseline calculations.

---

## 12. AI Assistance & Development Disclosure

In the spirit of academic transparency, this repository discloses the AI tooling utilized during development:

- **Primary AI Assistant & Model:** **Google Antigravity** (agentic AI coding assistant by **Google DeepMind**) powered by **Gemini** models (`Google DeepMind`).
- **Scope of Assistance:**
  - Structured code, security, and specification review (`/grill-me` iterative design verification).
  - Service-layer refactoring, RBAC/policy hardening, Sanctum API error sanitization, multimodal routing fixes, and GLEC v3.0 / OpenStreetMap compliance checks.
  - Responsive Blade/Tailwind CSS layout refinement and English–Indonesian (`lang/en.json` ↔ `lang/id.json`) localization parity.
  - Authoring automated PHPUnit feature tests (`tests/Feature/*`) and synchronizing technical documentation (`README.md`, `docs/ERD.md`, `docs/DATA_DICTIONARY.md`, `docs/ARCHITECTURE.md`).
- **Human Oversight & Verification:** All system requirements, trade-off decisions, code changes, automated test runs (`php artisan test`), and final deliverables were directed, reviewed, and approved by the development team.

---

**License:** MIT License
