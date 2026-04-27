# UNOclinic Final Architecture Sync Notes

This document records the final reconciliation status between:

- implemented Laravel modules
- approved PSU Quezon clinic workflows/forms
- and the project ERD/contracts used by controllers, routes, and views.

## Module Status

- Authentication: implemented and role-redirected by `DashboardController@redirect`.
- Role dashboards: admin/staff/client implemented.
- Patient Records: implemented with core + extended student health record sections.
- Clinic Visits: implemented and linked to patients and staff attendants.
- Health Certificates: implemented with release + download-control gates.
- Referrals: implemented and linked to patient/visit context.
- Service Requests: implemented for client submission and admin/staff processing.
- Inventory: implemented with item, batch, and transaction ledger flows.
- Reports: implemented as role-safe admin/staff aggregate snapshot pages.
- User Management: implemented (admin-only) with status/role safeguards.
- Client Self-Service: implemented with ownership checks and `/client/my-*` routes.

## Canonical Ownership Rules

- Client visit/referral/certificate detail pages are linked to `auth()->user()->patient`.
- Client service requests are linked to `service_requests.user_id`.
- Certificate download requires all:
  - owned by current client
  - `status = released`
  - `is_downloadable = true`

These checks are enforced in controllers, not just hidden in Blade.

## ERD Reconciliation Snapshot

Confirmed implemented core tables:

- `roles`
- `users`
- `patients`
- `clinic_visits`
- `health_certificates`
- `referrals`
- `service_requests`
- `inventory_categories`
- `inventory_items`
- `inventory_batches`
- `inventory_transactions`

Confirmed implemented extended patient tables:

- `patient_parents`
- `patient_guardians`
- `medical_conditions`
- `patient_medical_histories`
- `patient_allergies`
- `patient_medications`
- `patient_hospitalizations`
- `patient_consents`
- `patient_health_monitorings`

Optional/support tables currently present:

- `announcements`
- `system_notifications`
- `audit_logs`
- `departments`
- `settings`
- `attachments`

## Legacy Compatibility Notes

- `patients.address` remains as a legacy/general fallback.
- `patients.home_address` + `patients.present_address` are preferred where present.
- Legacy text fields (`patients.allergies`, `patients.medical_history`) remain for backward compatibility while normalized child tables are also active.

## Recommended Next Cleanup Steps

1. Keep this file updated whenever major route/model/migration changes are made.
2. Expand feature test coverage for:
   - client ownership guards
   - role access boundaries
   - certificate download gate behavior
3. Add a lightweight changelog section per module before final capstone handoff.

