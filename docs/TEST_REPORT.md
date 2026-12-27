# Test report

Date: 2026-12-27. PHP 8.5.12; Laravel 13.49.0; PHP minimum preserved at 8.3 through Composer platform resolution. Tests use disposable databases only.

## Reproduced branch baselines

| Branch / commit | Defined | Passed | Failed/errors | Skipped |
|---|---:|---:|---:|---:|
| main `c8ca1c6` | 84 | 80 | 3 | 1 |
| merge-f11-f15 `8b57b7e` | 113 | 112 | 0 | 1 |
| feature1,2,3,4,5 `325ff1c` | 39 | 5 | 33 errors | 1 |

Main failed on volunteer authorization. F01–F05 failed on duplicate election columns. Isolated archives were tested with copied installed dependencies, regenerated autoload maps and ephemeral application keys. No real database was reset.

## Final results

- Standard SQLite suite: **141 passed, 0 failed/errors, 3 skipped**, 144 defined tests and 1452 assertions.
- Dedicated MySQL suite: **3 passed, 0 failed, 0 skipped**, 20 assertions.
- Across both runs: **144 distinct tests actually executed successfully**. There were 147 test invocations including the three SQLite skips; those same three tests were subsequently executed on MySQL.
- Continuous F01–F20 acceptance journey: passed, including election nomination/voting/results, club dues, equipment return, event/venue approvals, agenda, FIFO promotion, volunteers/shifts/tasks/evidence/hours, both PDF categories, budget approval, private receipts, reimbursement, announcements, feedback/actions and CSV.
- No existing test was removed or weakened.

```sh
php artisan test --compact
php artisan test --filter=EndToEndAcceptanceTest
php artisan route:list --except-vendor
php artisan view:cache
vendor/bin/pint --dirty --format agent
composer audit --locked
```

## Suite inventory

| Suite | Defined | Default skips |
|---|---:|---:|
| ExampleTest | 1 | 0 |
| SimplePdfTest | 3 | 0 |
| AgendaSchedulingTest | 10 | 0 |
| AnalyticsTest | 5 | 0 |
| AnnouncementTest | 4 | 0 |
| ApiHealthTest | 3 | 0 |
| AuthenticationTest | 3 | 0 |
| AuthorizationPolicyTest | 3 | 0 |
| BudgetRevisionTest | 4 | 0 |
| CertificateTest | 6 | 0 |
| ClubProposalWorkflowTest | 4 | 0 |
| EndToEndAcceptanceTest | 1 | 0 |
| EventCheckInTest | 11 | 0 |
| EventProposalTest | 3 | 0 |
| EventRegistrationTest | 13 | 0 |
| ExampleTest | 1 | 0 |
| ExpenseClaimTest | 6 | 0 |
| IntegrationBoundaryTest | 7 | 0 |
| IntegrationWorkflowTest | 13 | 0 |
| MySqlIntegrityConcurrencyTest | 2 | 2 |
| MySqlVenueReservationConcurrencyTest | 1 | 1 |
| ServiceHoursTest | 8 | 0 |
| SetupLocalTestAccountsTest | 4 | 0 |
| ShiftSchedulingTest | 6 | 0 |
| VenueReservationTest | 10 | 0 |
| VolunteerRecruitmentTest | 6 | 0 |
| VolunteerTaskTest | 6 | 0 |

## MySQL evidence

MySQL 8.4.13 and pcntl were available. A newly created database named `clubpilot_integration_9f688aec_test` was used, with no access to an application database. The existing venue race test initially failed (both approvals succeeded); changing the conflict query to a locking current read fixed the repeatable-read snapshot defect. Speaker conflict checks also use a locking read.

The three real two-process tests verify: conflicting venue approvals; the same speaker booked concurrently across two events; and two simultaneous registrations competing for one seat. They are gated by `MYSQL_CONCURRENCY_TEST=1`, the MySQL driver, pcntl, and a database name ending in `_test`.

```sh
# Configure only a dedicated disposable MySQL test database in the environment.
MYSQL_CONCURRENCY_TEST=1 DB_CONNECTION=mysql DB_DATABASE=clubpilot_isolated_test php artisan test --filter=MySql
```

Other transactional flows have regression/boundary tests and database constraints, but no new two-process race tests for every possible equipment, ballot, dues, shift, reimbursement or certificate interleaving. These must not be described as load-tested.

## Migration, rendering and security checks

- Fresh SQLite: all 67 migrations passed.
- Upgrade from the actual main migration set: all 67 migrations applied; seeded historical user and approved event retained.
- Fresh dedicated MySQL schema and the final additive shift migration applied successfully while running the MySQL suite.
- All 170 application routes inspected; controller actions exist and route names are unique (automated test).
- Real localhost HTTP smoke: a CSRF-protected session login succeeded and 11 authenticated feature URLs returned HTTP 200.
- Blade template compilation passed. Role-specific entry pages and populated workflow pages rendered through Laravel HTTP tests.
- Local demo seeder ran twice without increasing record counts: 6 users, 1 club, 5 memberships, 1 equipment item, 1 event, 5 notifications.
- Final Composer audit: no known vulnerability advisories. This is not a guarantee of absence of security defects.
- Historical tracked `.env` paths found in two old upload commits; contents were not printed. Credential rotation is recommended.

## Explicit verification limits

Desktop/mobile **visual** smoke testing was attempted but blocked: the browser access host was unavailable and native Chrome control timed out. Server-rendered HTML, forms and authorization were tested; visual layout and responsive behavior are not signed off. Existing external Bootstrap CDN availability was not validated. The default test environment bypasses CSRF in the usual Laravel testing manner; login markup and session regeneration are separately tested.
