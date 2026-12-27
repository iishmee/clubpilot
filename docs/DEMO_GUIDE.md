# Local demonstration guide

Use PHP 8.3 or newer, Composer and SQLite for the local demo. The integration was tested with PHP 8.5.12. Install dependencies from the lockfile; public frontend assets are already present. The main application uses the shared Blade layout and existing login. `/welcome` retains the original static frontend.

## Isolated setup

The optional `LocalIntegrationDemoSeeder` refuses production, refuses databases not named `clubpilot_demo.sqlite`, requires a local-only password of at least 16 characters and refuses to repurpose an existing conflicting account. Reruns preserve accounts/passwords and do not duplicate the demo records. It does not provision real university administrators.

From the project root in **zsh**, in a dedicated terminal:

```sh
composer install --no-interaction
export APP_ENV=local
export APP_DEBUG=false
export DB_CONNECTION=sqlite
export DB_DATABASE="$PWD/database/clubpilot_demo.sqlite"
export DB_URL=''
export SESSION_DRIVER=database
export CACHE_STORE=array
export APP_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')"
touch "$DB_DATABASE"
read -s 'CLUBPILOT_DEMO_PASSWORD?Choose a unique local demo password (16+ characters): '
export CLUBPILOT_DEMO_PASSWORD
php artisan migrate --no-interaction
php artisan db:seed --class=LocalIntegrationDemoSeeder --no-interaction
php artisan serve
```

The password is entered without echo and is never committed. In Bash, use `read -r -s -p 'Unique demo password: ' CLUBPILOT_DEMO_PASSWORD` for the prompt. Keep the terminal's generated key for the running local session. Do not copy this temporary-key procedure into a production deployment. Do not invoke the generic `DatabaseSeeder` for this isolated demonstration.

Sign in at `http://127.0.0.1:8000` with the password you supplied and one of these fictional accounts:

| Identity | Email | Capability |
|---|---|---|
| Administrator | `admin@clubpilot.example.test` | Proposal/budget review, finance reimbursement |
| Organizer | `organizer@clubpilot.example.test` | Own event workflows and club organizer grant |
| Officer | `officer@clubpilot.example.test` | Club membership and equipment management |
| Treasurer | `treasurer@clubpilot.example.test` | Club-specific dues and expense representation |
| Member | `member@clubpilot.example.test` | Membership, registration and feedback |
| Volunteer | `volunteer@clubpilot.example.test` | Accepted volunteer in the seeded opportunity |

The seed includes one recognized fictional club, five active memberships, an approved workshop two days after initial seed time, two equipment units, an accepted volunteer and an immediate in-app announcement. It deliberately leaves the operational approvals, financial records and certificates available to demonstrate through the application. Rerunning it does not move an existing event's dates or reset workflow state.

## Acceptance journey

1. As a member, submit a club proposal. As administrator, approve it; confirm it appears in **Clubs → Club directory**.
2. Apply to a club as a member. Use the assigned club officer to review and approve it. Officer grants for a newly recognized club require trusted administrator provisioning; the seeded club already has them.
3. As administrator, configure an officer election with nomination and voting periods. Active members with the configured prerequisite positions nominate themselves. Vote during the active period, verify duplicate rejection, then publish results after close. Treasurer and Secretary positions are included. The automated journey advances the test clock rather than changing the system clock.
4. As the club treasurer, create a fee. Submit a member payment record, then verify it manually; open its receipt. No money is transferred.
5. Request available equipment for a future interval. Approve as officer, issue when the borrowing period begins and record its return.
6. As organizer, submit an event; approve it as administrator. Request a venue, approve it, and publish agenda sessions. Adjacent bookings remain valid; competing pending venue requests are allowed.
7. Configure a small capacity and register multiple members. Confirm waitlisting, cancel a confirmed seat and observe FIFO promotion. Cancellation after attendance requires reversal first.
8. Recruit/accept volunteers. Create shifts with duties, assign accepted volunteers and try an overlapping assignment. Assign tasks; the volunteer starts work and uploads evidence. The organizer or a designated club supervisor verifies or returns it with feedback.
9. Create an itemized budget, submit it, request a revision as administrator, correct the items, resubmit and approve. Approved items are immutable.
10. Publish an immediate or scheduled announcement for the appropriate club/audience. Open it as an eligible recipient to record read status.
11. During the check-in window, verify confirmed registrations with codes or the authorized roster. Issue participant certificates from the roster. After service ends, the volunteer submits start/end times; approve hours, then issue the volunteer certificate from **Certificates**. Download PDFs and check `/api/certificates/verify/{certificate_number}`.
12. Submit an expense with a private receipt. Review it and record one manual reimbursement. Compare claims/approvals/reimbursements against the approved budget.
13. After event end, a checked-in attendee submits feedback. Record an improvement action, then open analytics, apply filters and export CSV.

For a repeatable, fast version covering all twenty features without waiting for real nomination/event periods:

```sh
php artisan test --filter=EndToEndAcceptanceTest
```

This test uses a disposable in-memory database and a test clock. It performs real application requests, persists and checks records, generates both certificate categories, verifies the private-receipt workflow and streams CSV. It does not replace visual browser acceptance.

## Scheduled publication

Run the scheduler in a second terminal with the **same exported demo database/key environment**:

```sh
php artisan schedule:work
```

Or, after a scheduled announcement becomes due, run the command manually:

```sh
php artisan clubpilot:publish-announcements
```

The command records publication and delivers notifications once. A repeat run does not redeliver. `php artisan schedule:list` shows the every-minute schedule. Scheduled publication and event dates follow the configured application timezone; the integration tests use controlled application time.

## Visual acceptance evidence

Desktop, tablet and mobile acceptance is complete in Chrome at 1440 × 900, 768 × 1024 and 390 × 844. All six roles and F01–F20 workflows passed, including navigation/dropdowns, validation, approvals, private uploads, notifications, certificate PDFs and CSV exports. See the [visual report and screenshots](VISUAL_ACCEPTANCE_REPORT.md) and [repeatable browser harness](../tests/Browser/README.md).

This is browser viewport emulation rather than native iOS/Android testing. Bootstrap loaded successfully during acceptance and retains its existing CDN source. PR #14 is ready for owner review once the validated evidence is published; merging still requires explicit owner approval.
