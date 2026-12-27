# Database migration notes

The integration contains 67 migration files, versus 47 on original main `c8ca1c681515b9d9a4b4cb1e451e8dc68dea589c`. No existing application database was migrated, reset or reseeded during integration. Verification used new SQLite files and a newly created dedicated MySQL database ending in `_test`.

## Election duplicate-column root cause

The F01–F05 branch put `club_id`, title, dates and other fields directly in the historical election table creation migration, then added those same fields again in `2026_12_17_170051_fix_missing_election_table_columns.php`. It also refused any existing election-related rows. This produced the reproducible duplicate `club_id` error on every clean migration.

The integration retains main's original election/election-position creation migrations unchanged. The contributed corrective migration supplies their fields exactly once; the blanket empty-table refusal is removed. Position names use a string so Secretary, Treasurer and the existing configured positions can coexist. Foreign keys and unique ballot/candidate constraints remain enabled. This is a reconciliation of previously unmerged migrations, not suppression of SQL exceptions.

This tested upgrade path starts at **main's** schema. It does not claim to upgrade an independently deployed, partially applied or manually repaired F01–F05 database; inventory such a schema and its migration ledger before applying changes.

## Added schema

| Area | Additions and preservation |
|---|---|
| F01–F05 | Contributed system-role/student-profile fields; club roles; club proposals, constitution paths and audit entries; membership lifecycle; equipment/loans; election candidates, ballots, officer assignments and runoffs; dues and payments. Original main tables are retained. |
| Existing clubs | `club_proposal_id`, name/details/objectives can remain null for historical skeletal rows whose provenance cannot be inferred. No proposal or ownership is invented. |
| Volunteers F12–F15 | Contributed shift/assignment, task, service-hour and certificate fields and constraints; internal PDF implementation retained. |
| Event linkage | Nullable `events.club_id` references the club directory. Historical `club_name` remains untouched. Link known records explicitly; club-ID reporting cannot infer historical identity from names. |
| Task evidence | Private evidence path, submission timestamp, verifier, verification timestamp and feedback. Legacy statuses remain stored. |
| Service periods | Nullable `starts_at` and `ends_at`. Historical hour-only records retain null timestamps. New timed submissions compute hours and check overlaps; the compatibility hour-only input remains supported. |
| Certificates | Nullable event relation, `category=volunteer` by default, and unique event/user/category. Existing volunteer opportunity uniqueness is retained; new volunteer issuance also checks historical opportunity/event certificates. |
| Budget approval | Status/submission timestamp plus append-only `budget_reviews` with reviewer, decision and feedback. Existing budgets become drafts, without inventing approval history. Budget items can be revised only while draft/revision-requested. |
| Expenses | Private receipt path alongside existing receipt reference. Existing reimbursement uniqueness is retained. |
| Announcements | Nullable club/event audience relations, scheduled and actual publication timestamps. Notification uniqueness covers announcement/user. Existing immediate posts remain visible using legacy semantics. |
| Feedback | Unique event/user feedback constraint. |
| Shift duties | Nullable `shifts.duties`, added in a separate final migration; no historical duty text is invented. |

## Relationships

```mermaid
erDiagram
    USERS ||--o{ CLUB_PROPOSALS : submits
    CLUB_PROPOSALS ||--o| CLUBS : recognizes
    CLUBS ||--o{ MEMBERSHIPS : has
    USERS ||--o{ MEMBERSHIPS : joins
    CLUBS ||--o{ CLUB_ROLES : grants
    CLUBS ||--o{ ELECTIONS : holds
    ELECTIONS ||--o{ ELECTION_POSITIONS : configures
    ELECTION_POSITIONS ||--o{ CANDIDATES : nominates
    CANDIDATES ||--o{ BALLOTS : receives
    CLUBS ||--o{ EQUIPMENT : owns
    EQUIPMENT ||--o{ LOANS : reserves
    MEMBERSHIPS ||--o{ MEMBER_DUES : owes
    MEMBER_DUES ||--o{ PAYMENT_RECORDS : verifies
    EVENTS ||--o{ RESERVATIONS : requests
    VENUES ||--o{ RESERVATIONS : hosts
    EVENTS ||--o{ REGISTRATIONS : accepts
    REGISTRATIONS ||--o| ATTENDANCES : verifies
    EVENTS ||--o{ VOLUNTEER_OPPORTUNITIES : recruits
    VOLUNTEER_OPPORTUNITIES ||--o{ SHIFTS : schedules
    VOLUNTEER_OPPORTUNITIES ||--o{ VOLUNTEER_TASKS : assigns
    VOLUNTEER_OPPORTUNITIES ||--o{ SERVICE_ENTRIES : records
    EVENTS ||--o{ CERTIFICATES : recognizes
    EVENTS ||--o| BUDGETS : estimates
    BUDGETS ||--o{ BUDGET_ITEMS : itemizes
    BUDGETS ||--o{ BUDGET_REVIEWS : reviews
    EVENTS ||--o{ EXPENSE_CLAIMS : incurs
    EXPENSE_CLAIMS ||--o| REIMBURSEMENTS : records
    ANNOUNCEMENTS ||--o{ NOTIFICATIONS : delivers
    EVENTS ||--o{ FEEDBACK : evaluates
    FEEDBACK ||--o{ IMPROVEMENT_ACTIONS : informs
```

## Applying an upgrade

Back up the target database and private upload storage using the deployment's normal backup process. Rehearse the migration on a disposable copy of that database. Review existing duplicate event/user feedback and announcement/user notifications before adding the new unique constraints. The migration deliberately does not delete duplicates to force success. A database with legacy incomplete skeletal rows beyond the tested historical user/event fixture needs its own upgrade rehearsal; no universal arbitrary-data guarantee is claimed.

```sh
composer install --no-interaction
php artisan migrate --pretend
php artisan migrate --force
php artisan test
```

Production must use its existing application key, `APP_DEBUG=false`, appropriate database credentials, private local storage and a running scheduler. Do not regenerate a production encryption key during migration. Do not run `migrate:fresh`, `db:wipe` or demonstration seeding on an application database.

## Verified results and rollback

A fresh SQLite install and an upgrade from the actual main migration set both reached all 67 migrations. The upgrade preserved a historical organizer account and approved event. The dedicated MySQL concurrency database applied the schema and all three concurrency tests passed. SQLite alone cannot prove MySQL row-lock behavior.

The code rollback reference is `c8ca1c681515b9d9a4b4cb1e451e8dc68dea589c`. Preserve the database backup as the data rollback reference. Reverting application code does not reverse a schema or data change. Do not blindly run migration downs after collecting new records; restore/reconcile from a reviewed backup plan instead.
