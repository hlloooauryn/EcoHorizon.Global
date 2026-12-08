# EcoHorizon Global — Compact Entity-Relationship Diagram (ERD)

> Ringkasan ERD (14 tabel domain utama dengan Primary Key, Unique Key, Foreign Key, dan atribut kunci) untuk kebutuhan visualisasi cepat & presentasi. Untuk daftar kolom lengkap setiap tabel, lihat [ERD.md](ERD.md) dan [DATA_DICTIONARY.md](DATA_DICTIONARY.md).

```mermaid
erDiagram
    USERS ||--o{ SHIPMENTS : "customer / operator"
    USERS ||--o{ TRACKING_EVENTS : "recorded_by"
    USERS ||--o{ DELIVERY_EXCEPTIONS : "assigned_to"
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ AUDIT_LOGS : "performs"
    USERS ||--o{ SYSTEM_SETTINGS : "updates"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "sanctum_auth"

    SERVICE_LEVELS ||--o{ SHIPMENTS : "defines"
    LOCATIONS ||--o{ SHIPMENTS : "origin / dest"
    LOCATIONS ||--o{ TRANSPORT_LEGS : "leg origin / dest"
    CARRIERS ||--o{ TRANSPORT_LEGS : "operates"
    CARBON_EMISSION_FACTORS ||--o{ TRANSPORT_LEGS : "applies factor"

    SHIPMENTS ||--|{ TRANSPORT_LEGS : "1..N legs"
    SHIPMENTS ||--o{ SHIPMENT_ITEMS : "contains"
    SHIPMENTS ||--o{ TRACKING_EVENTS : "logs"
    SHIPMENTS ||--o{ DELIVERY_EXCEPTIONS : "incidents"
    SHIPMENTS ||--o{ NOTIFICATIONS : "alerts"

    TRANSPORT_LEGS ||--o{ TRACKING_EVENTS : "waypoints"
    TRANSPORT_LEGS ||--o{ DELIVERY_EXCEPTIONS : "leg issue"

    USERS {
        bigint id PK
        string name
        string email UK
        string role "admin/operator/customer"
        string status
    }

    SERVICE_LEVELS {
        bigint id PK
        string code UK "DOOR_TO_PORT/B2B"
        string name
        boolean requires_recipient_delivery
    }

    LOCATIONS {
        bigint id PK
        string name
        string code "UN/LOCODE"
        string type "seaport/airport/hub"
        decimal lat_lng
    }

    CARRIERS {
        bigint id PK
        string name
        string code UK
        string transport_mode "sea/air/land"
        boolean is_active
    }

    CARBON_EMISSION_FACTORS {
        bigint id PK
        string transport_mode
        string vehicle_type
        decimal emission_factor_g_per_t_km
        string source_reference "GLEC v3.0"
    }

    SHIPMENTS {
        bigint id PK
        string tracking_number UK
        bigint customer_user_id FK
        bigint service_level_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        string current_status
        decimal cargo_weight_tonnes
        decimal total_estimated_co2e_kg
        datetime eta
    }

    TRANSPORT_LEGS {
        bigint id PK
        bigint shipment_id FK
        bigint carrier_id FK
        bigint origin_location_id FK
        bigint destination_location_id FK
        bigint emission_factor_id FK
        int sequence_number
        string transport_mode
        decimal distance_km
        decimal leg_estimated_co2e_kg
    }

    SHIPMENT_ITEMS {
        bigint id PK
        bigint shipment_id FK
        string description
        decimal weight_kg
        string hs_code
    }

    TRACKING_EVENTS {
        bigint id PK
        bigint shipment_id FK
        bigint transport_leg_id FK
        bigint recorded_by_user_id FK
        string status
        datetime event_time
        boolean is_customer_visible
    }

    DELIVERY_EXCEPTIONS {
        bigint id PK
        bigint shipment_id FK
        bigint transport_leg_id FK
        bigint assigned_to_user_id FK
        string severity
        string status "OPEN/RESOLVED"
        boolean is_resolved
    }

    NOTIFICATIONS {
        bigint id PK
        bigint user_id FK
        bigint shipment_id FK
        string title
        boolean is_read
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string entity_type
        json old_new_values
    }

    SYSTEM_SETTINGS {
        bigint id PK
        string key UK
        string value
        bigint updated_by FK
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        bigint tokenable_id FK
        string name
        string token
    }
```
