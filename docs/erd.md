# Entity relationships (core)

```mermaid
erDiagram
    users ||--o| user_profiles : has
    users ||--o{ profiles : owns
    users ||--o{ agency_members : joins
    agencies ||--o{ agency_members : has
    agencies |o--o{ profiles : manages
    profiles ||--o{ profile_locations : in
    cities ||--o{ profile_locations : contains
    countries ||--o{ regions : contains
    regions ||--o{ counties : contains
    regions ||--o{ cities : contains
    counties |o--o{ cities : contains
    countries ||--o| jurisdiction_rules : governed_by
    countries ||--o{ service_categories : defines
    countries ||--o{ profiles : lists
    service_categories ||--o{ services : groups
    profiles ||--o{ profile_services : offers
    services ||--o{ profile_services : listed
    profiles ||--o{ rates : prices
    profiles ||--o{ profile_status_history : records
    profiles ||--o{ profile_media : shows
    profile_media ||--o{ media_variants : renders
    profile_media ||--o{ media_scans : scanned
    users ||--o{ verification_requests : submits
    users ||--o{ age_verification_records : holds
    profiles ||--o{ reviews : receives
    users ||--o{ reviews : writes
    reports }o--o| moderation_cases : opens
    moderation_cases ||--o{ moderation_actions : resolves
    users ||--o{ user_restrictions : subject_to
    users ||--o{ subscriptions : holds
    subscription_plans ||--o{ subscriptions : defines
    payments ||--o{ payment_events : logs
```
