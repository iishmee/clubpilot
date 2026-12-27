# Desktop, tablet and mobile visual acceptance

Date: 2026-12-27. Base integration: `a60877f7c09ca25b17a243da6d1d2d6621875429`. Browser: **Chrome 159.0.8154.113**, driven by **Playwright 1.66.1**. Testing used newly created, isolated SQLite databases and private upload stores; the three workflow instances used separate database copies. No existing application database was reset.

**Result: PASS for the requested Chrome acceptance scope.** All twenty feature workflows passed at each requested viewport, and all six demonstration roles were exercised. The previous unavailable-browser blocker is resolved. PR #14 may be marked ready for owner review after the evidence commit is pushed. This does not authorize merging into main.

## Results

| Check group | Passed | Failed |
|---|---:|---:|
| Role/page layout and navigation sweep | 420 | 0 |
| Feature workflow runs, including six fresh logins per viewport | 84 | 0 |
| Native login validation, password toggle, menus, logout and certificate privacy verification | 44 | 0 |
| **Total browser checks** | **548** | **0** |

- Desktop: **1440 × 900**; tablet: **768 × 1024**; mobile: **390 × 844**. Full-page screenshots retain these layout widths while capturing content below the initial viewport height.
- Final sweep: no page-level horizontal overflow (maximum document widths 1440/768/390), no JavaScript page errors, and no failed asset requests. Bootstrap CDN assets loaded successfully during this run. Wide data tables remain inside their existing horizontal scroll containers; PDF/CSV download actions were successfully reached at every size.
- Workflow evidence: **12 downloads**—participant PDF, volunteer PDF, private receipt PDF and CSV at each viewport. All PDF payloads began with `%PDF-`; certificate recipient content and numeric CSV headers/metrics were checked. Both certificate types were rendered and visually inspected.
- **210 PNG screenshots**, two rendered certificate JPEG previews, five JSON reports and downloaded samples are committed under `docs/visual-acceptance/`. The screenshots include three defect-before captures, 96 final gallery captures and 111 workflow captures. [Artifact manifest and SHA-256 hashes](visual-acceptance/manifest.json).
- Complete PHP regression after fixes: **148 defined, 145 passed, 0 failed/errors, 3 MySQL-only skips**, 1,464 assertions. Those **3 MySQL concurrency tests passed separately**, with 20 assertions. Thus all 148 distinct automated PHP tests ran successfully across the two database runs.

## Confirmed defects and targeted corrections

| ID | Confirmed issue | Correction | Evidence |
|---|---|---|---|
| VA-01 | Expanded navigation exceeded the 1440 px viewport: admin document width 1861 px, organizer 1796 px, officer 1482 px and treasurer 1500 px. Three member links also shared one vertically stacked navigation item. | Allow existing navigation groups to wrap and place tasks/shifts/hours in individual navigation items. Preserve labels, destinations, permissions and design. | [Before](visual-acceptance/before/navigation-overflow.png) · [After](visual-acceptance/gallery/desktop-admin-dashboard.png) · [Mobile menu](visual-acceptance/gallery/mobile-admin-navigation-menu.png) |
| VA-02 | Membership approval persisted correctly but displayed no success confirmation because controllers flashed `success` and the shared layout rendered only `status`. | Render either flash key, retaining existing `status` precedence, escaping and toast behavior. | [Before](visual-acceptance/before/missing-success-message.png) · [After](visual-acceptance/desktop-workflows/F02-membership-approved.png) |
| VA-03 | Approved budgets showed add/delete controls although the existing server correctly rejected those operations with 409. | Hide item mutations outside draft/revision states and show deletion only for an authorized draft. No server authorization was relaxed. | [Before](visual-acceptance/before/approved-budget-mutation-controls.png) · [After](visual-acceptance/tablet-workflows/F16-budget-approved.png) |

The application change is limited to the shared navigation CSS/markup, shared flash partial and budget detail view. Four regression tests cover both flash keys and approved/draft budget controls. No controller, policy, model, migration, dependency or existing workflow was replaced.

## Six-role dashboard evidence

| Demonstration role | Desktop | Tablet | Mobile |
|---|---|---|---|
| admin | [desktop](visual-acceptance/gallery/desktop-admin-dashboard.png) | [tablet](visual-acceptance/gallery/tablet-admin-dashboard.png) | [mobile](visual-acceptance/gallery/mobile-admin-dashboard.png) |
| organizer | [desktop](visual-acceptance/gallery/desktop-organizer-dashboard.png) | [tablet](visual-acceptance/gallery/tablet-organizer-dashboard.png) | [mobile](visual-acceptance/gallery/mobile-organizer-dashboard.png) |
| officer | [desktop](visual-acceptance/gallery/desktop-officer-dashboard.png) | [tablet](visual-acceptance/gallery/tablet-officer-dashboard.png) | [mobile](visual-acceptance/gallery/mobile-officer-dashboard.png) |
| treasurer | [desktop](visual-acceptance/gallery/desktop-treasurer-dashboard.png) | [tablet](visual-acceptance/gallery/tablet-treasurer-dashboard.png) | [mobile](visual-acceptance/gallery/mobile-treasurer-dashboard.png) |
| member | [desktop](visual-acceptance/gallery/desktop-member-dashboard.png) | [tablet](visual-acceptance/gallery/tablet-member-dashboard.png) | [mobile](visual-acceptance/gallery/mobile-member-dashboard.png) |
| volunteer | [desktop](visual-acceptance/gallery/desktop-volunteer-dashboard.png) | [tablet](visual-acceptance/gallery/tablet-volunteer-dashboard.png) | [mobile](visual-acceptance/gallery/mobile-volunteer-dashboard.png) |

All six roles also completed fresh normal logins and real sign-outs. Navigation expansion, the Clubs dropdown, account menu reachability and Escape dismissal were tested at all three sizes. Member/officer access to administrator review and private receipt/task routes was checked server-side through the browser.

## F01–F20 evidence

Each feature below has a passing browser workflow at all three viewport sizes. The gallery links show populated feature pages; the workflow reports and screenshots show mutations, validation and resulting states.

| Feature | Browser workflow verified | Desktop | Tablet | Mobile |
|---|---|---|---|---|
| F01 | Proposal with constitution upload, administrator approval and directory visibility | [desktop](visual-acceptance/gallery/desktop-F01-admin.png) | [tablet](visual-acceptance/gallery/tablet-F01-admin.png) | [mobile](visual-acceptance/gallery/mobile-F01-admin.png) |
| F02 | Member application, officer approval and visible success toast | [desktop](visual-acceptance/gallery/desktop-F02-officer.png) | [tablet](visual-acceptance/gallery/tablet-F02-officer.png) | [mobile](visual-acceptance/gallery/mobile-F02-officer.png) |
| F03 | Eligible vote, recorded-vote presentation and administrator publication of ended-election results | [desktop](visual-acceptance/gallery/desktop-F03-member.png) | [tablet](visual-acceptance/gallery/tablet-F03-member.png) | [mobile](visual-acceptance/gallery/mobile-F03-member.png) |
| F04 | Bank-reference payment submission, treasurer review and receipt | [desktop](visual-acceptance/gallery/desktop-F04-treasurer.png) | [tablet](visual-acceptance/gallery/tablet-F04-treasurer.png) | [mobile](visual-acceptance/gallery/mobile-F04-treasurer.png) |
| F05 | Borrowing request and officer approval, issue and return | [desktop](visual-acceptance/gallery/desktop-F05-officer.png) | [tablet](visual-acceptance/gallery/tablet-F05-officer.png) | [mobile](visual-acceptance/gallery/mobile-F05-officer.png) |
| F06 | Draft/submission, required revision-feedback validation, revision and approval | [desktop](visual-acceptance/gallery/desktop-F06-admin.png) | [tablet](visual-acceptance/gallery/tablet-F06-admin.png) | [mobile](visual-acceptance/gallery/mobile-F06-admin.png) |
| F07 | Venue request and administrator approval | [desktop](visual-acceptance/gallery/desktop-F07-admin.png) | [tablet](visual-acceptance/gallery/tablet-F07-admin.png) | [mobile](visual-acceptance/gallery/mobile-F07-admin.png) |
| F08 | Session creation and published agenda | [desktop](visual-acceptance/gallery/desktop-F08-organizer.png) | [tablet](visual-acceptance/gallery/tablet-F08-organizer.png) | [mobile](visual-acceptance/gallery/mobile-F08-organizer.png) |
| F09 | Waitlist display, confirmed-seat cancellation and FIFO promotion | [desktop](visual-acceptance/gallery/desktop-F09-member.png) | [tablet](visual-acceptance/gallery/tablet-F09-member.png) | [mobile](visual-acceptance/gallery/mobile-F09-member.png) |
| F10 | Invalid code feedback and authorized code check-in | [desktop](visual-acceptance/gallery/desktop-F10-organizer.png) | [tablet](visual-acceptance/gallery/tablet-F10-organizer.png) | [mobile](visual-acceptance/gallery/mobile-F10-organizer.png) |
| F11 | Pending volunteer application accepted within capacity | [desktop](visual-acceptance/gallery/desktop-F11-organizer.png) | [tablet](visual-acceptance/gallery/tablet-F11-organizer.png) | [mobile](visual-acceptance/gallery/mobile-F11-organizer.png) |
| F12 | Shift/duties creation, accepted-volunteer assignment and own schedule | [desktop](visual-acceptance/gallery/desktop-F12-organizer.png) | [tablet](visual-acceptance/gallery/tablet-F12-organizer.png) | [mobile](visual-acceptance/gallery/mobile-F12-organizer.png) |
| F13 | Progress update, invalid binary rejection, valid PDF evidence upload and supervisor verification | [desktop](visual-acceptance/gallery/desktop-F13-volunteer.png) | [tablet](visual-acceptance/gallery/tablet-F13-volunteer.png) | [mobile](visual-acceptance/gallery/mobile-F13-volunteer.png) |
| F14 | Start/end period entry, calculated hours and organizer approval | [desktop](visual-acceptance/gallery/desktop-F14-organizer.png) | [tablet](visual-acceptance/gallery/tablet-F14-organizer.png) | [mobile](visual-acceptance/gallery/mobile-F14-organizer.png) |
| F15 | Participant/volunteer issuance, recipient PDF downloads, rendering and minimal public verification | [desktop](visual-acceptance/gallery/desktop-F15-organizer.png) | [tablet](visual-acceptance/gallery/tablet-F15-organizer.png) | [mobile](visual-acceptance/gallery/mobile-F15-organizer.png) |
| F16 | Budget submission, revision request, item correction, resubmission and approval | [desktop](visual-acceptance/gallery/desktop-F16-organizer.png) | [tablet](visual-acceptance/gallery/tablet-F16-organizer.png) | [mobile](visual-acceptance/gallery/mobile-F16-organizer.png) |
| F17 | Private receipt upload/download, approval and one manual reimbursement | [desktop](visual-acceptance/gallery/desktop-F17-admin.png) | [tablet](visual-acceptance/gallery/tablet-F17-admin.png) | [mobile](visual-acceptance/gallery/mobile-F17-admin.png) |
| F18 | Audience-targeted post, in-app notification/read state and due scheduled publication | [desktop](visual-acceptance/gallery/desktop-F18-member.png) | [tablet](visual-acceptance/gallery/tablet-F18-member.png) | [mobile](visual-acceptance/gallery/mobile-F18-member.png) |
| F19 | Verified attendee feedback, rating summary and improvement action | [desktop](visual-acceptance/gallery/desktop-F19-organizer.png) | [tablet](visual-acceptance/gallery/tablet-F19-organizer.png) | [mobile](visual-acceptance/gallery/mobile-F19-organizer.png) |
| F20 | Club-filtered numeric analytics and CSV download | [desktop](visual-acceptance/gallery/desktop-F20-admin.png) | [tablet](visual-acceptance/gallery/tablet-F20-admin.png) | [mobile](visual-acceptance/gallery/mobile-F20-admin.png) |

## Raw results and downloads

- [Final role/layout/navigation report](visual-acceptance/gallery/report.json)
- [Desktop workflow report and downloads](visual-acceptance/desktop-workflows/report.json)
- [Tablet workflow report and downloads](visual-acceptance/tablet-workflows/report.json)
- [Mobile workflow report and downloads](visual-acceptance/mobile-workflows/report.json)
- [Additional authentication/navigation/privacy report](visual-acceptance/navigation/report.json)
- [Rendered participant certificate](visual-acceptance/member-certificate-rendered.jpg) · [Rendered volunteer certificate](visual-acceptance/volunteer-certificate-rendered.jpg)

## Method and practical limits

The initial sweep captured 78 screenshots and 402 checks: 92 failures were repeated instances of the confirmed desktop navigation overflow. Initial workflow harness trials were corrected for actual radio/hidden form controls, expired copied sessions and MIME sniffing: a renamed text file is valid text evidence and is stored privately with a text extension, so the rejection test uses unsupported binary content. Those harness errors are not application defects and interrupted runs are excluded from the final pass counts. Final workflows perform fresh normal authentication and report 28/28 passes independently at every viewport.

The fixtures include ongoing, future and past fictional events and separate open/ended elections so real time-dependent screens can be exercised without changing the system clock or application authorization. The scheduled-publication test runs the real Artisan command with the matching disposable database. The three workflow runs never share approvals, payments, ballots or uploads.

This is real Chrome browser testing with desktop/tablet/mobile viewport emulation. It does not assert native iOS Safari, Android hardware, Firefox/WebKit coverage or formal WCAG certification. Existing finance entries remain manually verified records; no money was transferred. Existing documented historical-data and non-exhaustive concurrency limits remain unchanged.

Some workflow full-page screenshots retain the sticky header/toast position from the preceding interaction. The final gallery starts from fresh navigation; horizontal data-table clipping indicates a scroll container, not page overflow. No credentials, session cookies, application keys or database files are included in the evidence. All names, student IDs, references and uploaded documents are fictional.

## Reproduction

See [the browser harness instructions](../tests/Browser/README.md). The harness installs Playwright outside project dependencies and creates a new disposable workspace on every setup. Do not substitute an existing application database.
