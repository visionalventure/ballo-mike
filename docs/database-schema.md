# Database schema (proposed, PostgreSQL)

Conventions: UUIDv7 keys; timestamptz in UTC; money as bigint minor units plus ISO 4217 code;
foreign keys everywhere; statuses as text with CHECK constraints; audit and history tables append-only.

| Domain | Tables | Key constraints and indexes |
|---|---|---|
| Identity | users, user_profiles, sessions, personal_access_tokens, roles, permissions, role pivots, account_deletion_requests, user_data_exports | unique lower(email) |
| Agencies | agencies, agency_members, agency_profiles, agency_verifications | unique (agency_id,user_id); unique slug |
| Listings | profiles, profile_locations, profile_services, services, service_categories, rates, profile_contact_preferences, profile_status_history | profiles.version for optimistic locking; (status, published_at); unique slug; one primary location |
| Geography | countries, regions, counties, cities, locations | parent FK chain; county level nullable per country |
| Media | profile_media, media_variants, media_scans, media_moderation_results, media_hashes, media_deletion_requests | index sha256 and perceptual hash |
| Verification | verification_requests, verification_documents_metadata, verification_provider_events, verification_status_history, age_verification_records | unique (provider,event_id); expires_at; no raw documents |
| Reviews | reviews, review_replies, review_moderation_actions, review_reports | unique (author_id,profile_id) |
| Safety | reports, moderation_cases, moderation_actions, moderation_reason_codes, user_restrictions, safety_incidents | (status,priority,due_at) |
| Search | saved_searches, search_alerts, search_analytics | analytics store no user id or IP |
| Billing | subscription_plans, subscriptions, payment_customers, payments, payment_events, invoices, featured_slots, promotional_purchases | unique (provider,event_id); status CHECK pending/successful/failed/refunded/disputed |
| Compliance | audit_logs, consent_logs, privacy_requests, data_retention_policies, jurisdiction_rules, legal_policy_versions, system_settings, admin_notifications | jurisdiction_rules.enabled default false |

Soft delete: users, profiles, agencies only, each with a purge deadline. Safety evidence can be placed
on legal hold, which blocks purge. Full columns are defined in migrations per phase.

Per-country rule (owner decision): service_categories carries country_id (unique country_id+slug);
services, rates and profiles hang off a country, and cross-country references must be rejected.

Built in Phase 0: users, sessions, roles and permissions, audit_logs, countries, jurisdiction_rules,
service_categories.

Built in Phase 1: regions, counties, cities, services, agencies, agency_members, agency_invitations,
profiles, profile_locations, profile_services, rates, profile_contact_preferences,
profile_status_history, verifications, site_pages, consent_logs. `verifications` replaces the proposed
request and age tables until Phase 2 designs the provider workflow; it stores outcomes only.
Same-country links are enforced by composite foreign keys on (id, country_id).

Built in Phase 2 so far: users.country_id and whatsapp_number (encrypted), verification_requests.
Sign-up flow: gender_options, saved_profiles, users.account_type and date_of_birth (encrypted), countries.dial_code.
Safety: `reports`; `profiles.hidden_at` hides a listing while a serious report is checked.
Tiers: `listing_tiers`, `tier_assignments` (composite keys keep both in one country).
Phase 3 search: `saved_searches`; no search analytics are stored.
Phase 2 media: one `media` table (variants are files named after the id); scan and decision events are in audit_logs.
