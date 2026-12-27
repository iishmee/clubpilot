# Roles and permissions

Platform roles and club roles are separate. `User::isAdmin()` recognizes the existing `role=admin`, the legacy `role=university_admin`, and `system_role=university_admin`. `isUniversityAdmin()` remains an alias. `isStudent()` permits non-administrator student accounts, including organizers who also participate in clubs. `isMember()` is the ordinary participant capability, excluding platform administrators and organizers; it also supports `role=student`. Privilege fields are not mass assignable or selectable on the login form.

Club privileges come from trusted `club_roles` assignments or the club-specific `club_position_assignments` used by elections. Winning Treasurer/Secretary positions do not grant university administrator access. Club role grants must be provisioned through a trusted administrator process; there is no new public role editor.

| Capability | Student/member | Organizer | Club officer/president/secretary | Treasurer | Supervisor/team leader | Expense reviewer | University administrator |
|---|---|---|---|---|---|---|---|
| Club proposals | Submit/view own | Submit/view own | Submit/view own | Submit/view own | Submit/view own | Submit/view own | Review all |
| Club directory | Read | Read | Read | Read | Read | Read | Read |
| Membership application | Own | Own | Own | Own | Own | Own | Review |
| Membership review/lifecycle | No | Assigned club role only | Assigned club only | Assigned club only | No by this grant alone | No by this grant alone | All clubs |
| Election administration/results publication | No | No | No by club grant alone | No by club grant alone | No | No | Yes |
| Nomination/voting | Active member, eligible position and period | Active member, eligible position and period | Same | Same | Same | Same | No student ballot privilege |
| Dues configuration/review | Own payment submission | Club treasurer/president grant only | President grant only | Assigned club only | No | No | All clubs |
| Equipment request | Own active membership | Own active membership | Own active membership | Own active membership | Own active membership | Own active membership | Administrative management |
| Equipment management | No | Assigned club grant only | Assigned club only | Assigned club only | No by this grant alone | No by this grant alone | All clubs |
| Event/agenda/registration/attendance management | No | Own events | No global event management grant | No global event management grant | No global event management grant | No | Review/admin policy permissions |
| Volunteer application | Own | No ordinary member application capability | Own as member | Own as member | Own as member | Own as member | No |
| Shifts/recruitment | Own schedule/application | Own events | No global grant | No global grant | Task/hour grant only | No | Read/admin policy permissions |
| Task assignment/evidence review | Submit evidence for own task | Own events | No by this grant alone | No | Assigned club's linked events | No | Read; no default supervisor grant |
| Service hours | Log own accepted volunteer work | Review own events | No by this grant alone | No | Assigned club's linked events; cannot approve own hours | No | Read totals/entries |
| Certificate issuance | Download own | Own events, eligible attendees/volunteers | No by club grant alone | No | No by this grant alone | No | Read/download |
| Budgets | No | Own approved events | No by club grant alone | No by this grant alone | No | No | Review; existing draft administration retained |
| Expense submission | No | Own approved events | Explicit representative grant | Assigned club's linked approved events | No | Review grant only | Review/reimburse |
| Expense approval/rejection | No | No | No by this grant alone | No by this grant alone | No | Assigned club; other users' claims only | Yes |
| Reimbursement record | No | No | No | No | No | No | Yes, once per approved claim |
| Announcement creation | No | Existing organizer capability; club-targeted posts require matching club grant | Assigned club only | Assigned club only | No by this grant alone | No by this grant alone | Yes |
| Announcement reading | Eligible audience/club only | Eligible audience/club or own posts | Same | Same | Same | Same | All |
| Feedback | Own verified attendance after event | Existing organizer feedback analysis | Ordinary member eligibility | Ordinary member eligibility | Ordinary member eligibility | Ordinary member eligibility | Analysis |
| Analytics/CSV | No | Own events; club metrics only with club grant | Assigned clubs | Assigned clubs | No by this grant alone | No by this grant alone | All |

The default officer-capability set is `officer`, `president`, `secretary`, `treasurer`, `organizer`. The separate supervisor set is `supervisor`, `team_leader`; finance uses `representative`, `treasurer`, `expense_reviewer` for their explicit permissions. Assigning one does not imply another. A platform organizer can still manage their historical events with free-text club names, preserving existing ownership semantics.

Authorization is enforced in controllers, policies and relevant transactional services. Hiding navigation is only presentation. Cross-club membership/dues/equipment/announcement/analytics checks and cross-user task/receipt checks are covered in the integration suites. See [test evidence](TEST_REPORT.md) for the scope and limitations.
