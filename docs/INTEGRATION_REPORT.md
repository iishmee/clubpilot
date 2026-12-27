# ClubPilot integration report

Date: 2026-12-27. Project: ClubPilot, CSE470 Software Engineering, BRAC University.

All twenty functional areas are integrated on `integration/clubpilot-final`. The continuous operational journey, existing regression tests, new boundary tests and three real MySQL concurrency tests pass. Desktop/tablet/mobile browser acceptance is now complete for the requested Chrome viewport scope: **548 browser checks passed**, including all twenty workflows at all three sizes. The prior visual blocker is resolved; PR #14 can be marked ready for owner review after validated evidence is pushed.

## Evidence and navigation

- [Feature-by-feature implementation, sources, acceptance tests and limitations](FEATURE_TRACEABILITY_MATRIX.md)
- [Actual baseline/final test results](TEST_REPORT.md)
- [Visual acceptance report and screenshot evidence](VISUAL_ACCEPTANCE_REPORT.md)
- [Role and permission matrix](ROLE_PERMISSION_MATRIX.md)
- [Migration changes, relationships and upgrade procedure](DATABASE_MIGRATION_NOTES.md)
- [Repeatable local demonstration](DEMO_GUIDE.md)
- [All web/API endpoints](ENDPOINTS.md)
- [All 22 remote branches and integration decisions](BRANCH_AUDIT.md)

## Repository and preservation

Original main and code rollback reference: `c8ca1c681515b9d9a4b4cb1e451e8dc68dea589c`.

The initial working tree was clean on `feature/ui-ux-polish`. After fetching, the integration branch was created from the current `origin/main`, not the stale local `main`. Main had 362 tracked files, 47 migrations and 84 defined tests. All 22 remote branch tips were inventoried, including additional upload snapshots. Existing unrelated branches and the local application database were left untouched.

`merge-f11-f15` was merged normally with its original commits/authors. F01–F05 came selectively from `325ff1c` because its 220-file diff removed working event, finance, analytics, UI and test implementations. Relevant club files were imported and reconciled with main. The source commit is recorded and Moriam-Akter's authorship is credited in the integration history. Earlier upload snapshots were not used to overwrite newer code or import vendored dependencies/secrets.

Hasibur Rahman's F06/F07 proposal/reservation implementation, F08–F10 work, authentication, shared dashboard, existing UI assets, finance/communication/analytics contributions and all existing tests remain. No tracked source/test files were deleted from original main. The original `.env` history was not rewritten. No force push, destructive reset, main push or merge into main was performed.

Implementation checkpoint before documentation: `75707c1`. The exact final integration tip is the branch/PR head, also reported in the final handoff. Later commits contain the final UI markup corrections and submission documentation.

## Architecture and compatibility

```mermaid
flowchart TD
    R[Named web and API routes / authentication] --> C[Existing MVC controllers and requests]
    C --> P[Policies and club-specific capabilities]
    C --> S[Services and existing venue actions]
    S --> M[Eloquent relationships and database transactions]
    M --> D[(SQLite for local tests / MySQL for row locking)]
    C --> V[Shared Blade layout and preserved frontend assets]
    S --> F[Private local uploads / internal SimplePdf]
```

The application stays on Laravel, MVC, existing services/actions/policies and the shared login/navigation. Club roles are separate from platform roles, and legacy role helpers remain. Historical free-text club names and existing volunteer status/hour records remain supported; new club IDs, task evidence, timed hours and certificate categories are additive.

All event operations still respect organizer ownership. Club officers/treasurers receive club-specific membership, inventory or dues authority. Supervisors/team leaders receive task/hour permissions only for linked events in their assigned club. Explicit expense reviewers can review other users' claims for their assigned club; reimbursement recording remains an administrator action.

No payment gateway or external certificate API was introduced. Dues verification and reimbursement are manual records. The original `SimplePdf`, certificate service and controller remain the PDF implementation. The certificate verification API exposes no name, email or student ID.

## Defects fixed and new behavior

- Registered the non-conventional volunteer opportunity policy, fixing all three baseline authorization failures.
- Reconciled the duplicate election-column migrations without deleting tables or disabling foreign keys. Added Secretary and Treasurer alongside the existing position/runoff logic.
- Corrected officer membership and treasurer dues authorization and transactional membership transitions. Preserved existing invitations, payment references, receipts, equipment inventory and loan lifecycle.
- Fixed a **reproduced MySQL stale-snapshot double-booking defect** using a locking conflict read. Protected shared speakers with a shared row lock and locking conflict read; verified real concurrent creation across events.
- Enforced the approved venue capacity ceiling, rejected reductions/venue approvals that would displace confirmed students, retained FIFO waitlists, and blocked cancellation until attendance is reversed.
- Added private task evidence, submitted/verified states, supervisor return feedback, timed service records and overlap checks. Legacy `done` and hour-only data are retained without invented verification or timestamps.
- Added participant PDF certificates and minimal verification, preserving volunteer certificates and preventing repeated event/category issuance.
- Added budget submission/review/revision/rejection history, editable draft/revision items and immutable approved items. Monetary calculations use integer cents and decimal strings, including the large-value precision regression.
- Added private receipt uploads, preserved references, scoped designated review and budget/claimed/approved/reimbursed comparisons.
- Added scheduled publication, club/officer/volunteer audiences, unique in-app delivery and read status. The Laravel scheduler runs an every-minute command.
- Required verified attendance for ended-event feedback and preserved rating summaries and improvement actions.
- Expanded analytics/CSV to membership, proposals, participation, waitlists, attendance, volunteers/hours, dues, budgets, expenses and reimbursements with shared authorization/filters.
- Added missing equipment editing template, shift duty fields, feature navigation and small invalid-markup corrections while retaining the existing interface.

## Engineering results

| Verification | Result |
|---|---|
| Standard SQLite regression suite | 148 defined: 145 passed, 0 failures/errors, 3 MySQL-only skips; 1,464 assertions |
| Dedicated MySQL race suite | 3 passed, 0 failed/skipped; 20 assertions |
| Distinct tests actually executed across both database runs | 148 passed |
| Continuous twenty-feature journey | Passed |
| Fresh SQLite schema | 67 migrations passed |
| Existing-main SQLite upgrade | 67 migrations; historical test user/event preserved |
| MySQL schema | Fresh dedicated schema plus final additive migration applied successfully |
| Routes | 170 routes; names unique and controller actions callable |
| Blade compilation | Passed |
| Real localhost HTTP smoke | CSRF/session login succeeded; 11 feature URLs returned HTTP 200 |
| Demonstration seeder | Two runs, stable counts, unique local credentials, dedicated demo database |
| Composer audit | No known vulnerability advisories after compatible updates |
| Whitespace/formatting | Pint and `git diff --check` passed |
| Desktop/tablet/mobile visual acceptance | 548 Chrome/Playwright browser checks passed; all six roles and twenty workflows at three sizes |

The dependency update removed 82 advisories originally reported across 12 packages. Composer's PHP platform is set to 8.3.0 for dependency resolution, preserving the declared minimum while testing under PHP 8.5.12. No claims are made that an audit or passing tests prove absence of all defects.

Historical `.env` paths were detected in commits `325a78d` and `5194212`; contents were not printed or copied. Treat credentials formerly stored there as potentially exposed and rotate them through the owner's normal process. Existing key history was not rewritten. New ignore rules exclude environment variants and local database files. Production must disable debug output and preserve its application key.

## Remaining acceptance and operating limits

1. **Visual acceptance completed:** real Chrome/Playwright tests passed at 1440 × 900, 768 × 1024 and 390 × 844. See the [visual evidence](VISUAL_ACCEPTANCE_REPORT.md). This is viewport emulation; native devices and other browser engines were not tested.
2. The new MySQL tests cover venue, speaker and last-seat races. Other transactional paths have sequential boundary tests/constraints, not exhaustive multi-process interleaving or load tests.
3. Legacy hour-only submissions remain accepted for compatibility. Their unknown timestamps cannot be overlap-checked. Historical free-text events need explicit club IDs for club-ID reporting; no club identity is guessed.
4. The tested existing-schema upgrade is from main. Independently modified/partially migrated F01–F05 databases, arbitrary incomplete skeletal rows and pre-existing duplicates need their own backup/rehearsal and reconciliation; migrations do not silently delete data.
5. The scheduler must run to publish due announcements. Delivery is in-app, and payment/reimbursement entries do not transfer money.
6. Certificate issuance records remain historical if attendance/hours are later reversed or otherwise changed; certificate revocation was not added to the specified workflow.
7. All functional areas have a passing primary acceptance journey and selected invalid/unauthorized/duplicate boundaries. Coverage is not a claim of every possible input, browser, runoff tie or concurrency schedule being exhaustively tested.

The PR targets `main` and is eligible to be marked ready for review after the visual evidence is pushed. Merge requires explicit owner approval. Roll back code by reference and data by a reviewed backup plan; do not rewrite history or blindly run migration downs after collecting new records.
