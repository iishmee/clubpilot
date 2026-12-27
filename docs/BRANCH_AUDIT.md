# Branch audit

All 22 remote branches were inventoried after fetch. Numbers compare each tip with `origin/main` at `c8ca1c6`; “history retained” means the branch tip is an ancestor of the integration branch after the volunteer merge. Upload branches were not blindly merged.

| Branch | Commits ahead of main | Files differing from main | History retained | Decision |
|---|---:|---:|---|---|
| `origin/Feature-1` | 1 | 124 | No | Earlier upload snapshot; reviewed file inventory, not merged over newer functional code |
| `origin/Moriam-Akter-patch-1` | 1 | 118 | No | Earlier upload snapshot; reviewed file inventory, not merged over newer functional code |
| `origin/f12-updated` | 4 | 133 | Yes | Retained through main or the volunteer merge |
| `origin/feature-2` | 1 | 124 | No | Earlier upload snapshot; reviewed file inventory, not merged over newer functional code |
| `origin/feature/event-budget-feedback` | 0 | 0 | Yes | Retained through main or the volunteer merge |
| `origin/feature/f06-f07` | 0 | 129 | Yes | Retained through main or the volunteer merge |
| `origin/feature/f07-admin-approval` | 0 | 117 | Yes | Retained through main or the volunteer merge |
| `origin/feature/f08-f09-f10` | 0 | 96 | Yes | Retained through main or the volunteer merge |
| `origin/feature/f11` | 2 | 122 | Yes | Retained through main or the volunteer merge |
| `origin/feature/f12` | 3 | 132 | Yes | Retained through main or the volunteer merge |
| `origin/feature/f13` | 4 | 140 | Yes | Retained through main or the volunteer merge |
| `origin/feature/f14` | 5 | 149 | Yes | Retained through main or the volunteer merge |
| `origin/feature/f15` | 6 | 159 | Yes | Retained through main or the volunteer merge |
| `origin/feature/f17-expense-reimbursement` | 0 | 42 | Yes | Retained through main or the volunteer merge |
| `origin/feature/f18-announcements-notifications` | 0 | 43 | Yes | Retained through main or the volunteer merge |
| `origin/feature/f20-analytics` | 0 | 49 | Yes | Retained through main or the volunteer merge |
| `origin/feature/login-dashboard` | 0 | 144 | Yes | Retained through main or the volunteer merge |
| `origin/feature/ui-ux-polish` | 0 | 55 | Yes | Retained through main or the volunteer merge |
| `origin/feature1,2,3,4,5` | 1 | 220 | No | Selectively import F01–F05; preserve original source reference and co-author credit |
| `origin/feature1,2,5` | 1 | 9094 | No | Earlier upload snapshot; reviewed file inventory, not merged over newer functional code |
| `origin/main` | 0 | 0 | Yes | Retained through main or the volunteer merge |
| `origin/merge-f11-f15` | 13 | 44 | Yes | Retained through main or the volunteer merge |

The F01–F05 branch differs in 220 files and deletes working event/finance/UI/test files. Only its relevant club controllers/models/services/policies/requests/views and additive migrations were imported. The earlier `feature1,2,5` snapshot differs in 9,094 files, including uploaded project dependencies; it was not used as a replacement application.
