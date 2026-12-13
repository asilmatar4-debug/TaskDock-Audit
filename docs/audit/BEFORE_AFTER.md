# TaskDock | Before and after

[Final audit report](FINAL_AUDIT_REPORT.md) · [Skills used](SKILLS_USED.md)

**Final recorded run — 71 tests, 68 passed, 3 failed, 232 assertions.** The three F04 failures leave PHPUnit with a failing result. No tests were removed or skipped to improve the count.

## Regression ledger

Each “before” result was captured immediately before its own fix. Implementation order was F02, F01, F05, F03, F04. The baseline rows therefore represent different working-tree states. “After” uses the seven suites rerun after F04. Counts are recorded test outcomes, not coverage percentages.

| Finding and test file | Before passed | Before failed | After passed | After failed | Final assertions |
|---|---:|---:|---:|---:|---:|
| F01 [ProjectAuthorizationTest](../../tests/Feature/ProjectAuthorizationTest.php) | 2 | 6 | 8 | 0 | 23 |
| F02 [DashboardTest](../../tests/Feature/DashboardTest.php) | 2 | 2 | 4 | 0 | 11 |
| F03 [ProjectOwnershipTest](../../tests/Feature/ProjectOwnershipTest.php) | 7 | 3 | 10 | 0 | 32 |
| F03 [TaskOwnershipTest](../../tests/Feature/TaskOwnershipTest.php) | 7 | 7 | 14 | 0 | 45 |
| F03 [ProjectMembershipAuthorizationTest](../../tests/Feature/ProjectMembershipAuthorizationTest.php) | 5 | 4 | 9 | 0 | 32 |
| F04 [UserRoleValidationTest](../../tests/Feature/UserRoleValidationTest.php) | 9 | 11 | 17 | 3 | 80 |
| F05 [ProjectOwnerRelationshipTest](../../tests/Feature/ProjectOwnerRelationshipTest.php) | 1 | 5 | 6 | 0 | 9 |

F03 combined improved from **19 passed / 14 failed** to **33 passed / 0 failed**. The 51 earlier tests all passed again after F04. The F04 suite improved from 9 to 17 passing tests.

## Observable changes

| Finding | Before | After |
|---|---|---|
| F01 | Guests and regular users saw the edit form. A regular-user update persisted changes. | Guests redirect to login, regular users are denied and the authorized administrator workflow succeeds. |
| F02 | A guest received 500. The resolved route lacked authentication. | A guest redirects to login. Both authenticated roles see the dashboard. |
| F03 | Unrelated administrators could manage records. Related project, assignee and member checks were incomplete. | Owner and creator checks deny unrelated management. Validation limits eligible related records. |
| F04 | Six malformed role cases returned 500. Both public signup cases produced administrators. | Validation rejects invalid input. Both signup cases produce regular accounts. All five valid administrator scenarios pass. |
| F05 | Eloquent inferred `owner_id`. Direct and eager-loaded owner lookups returned null. | Eloquent uses `user_id` and resolves the expected owner. |

## Unresolved F04 tests

All three remain **failed** in [UserRoleValidationTest.php](../../tests/Feature/UserRoleValidationTest.php). They express unresolved business-rule assumptions. The audit did not classify them as confirmed security defects.

| ID and assertion line | Exact test method | Expected | Actual |
|---|---|---|---|
| R18, line 193 | `test_admin_cannot_change_unrelated_account_role` | Target remains `user` | Target became `admin` |
| R19, line 201 | `test_admin_cannot_change_own_role_through_adminspace` | Acting account remains `admin` | Acting account became `user` |
| R20, line 211 | `test_admin_cannot_manage_unrelated_accounts` | Edit and delete both return 403, account retained | Edit returned 200, delete returned 302, account removed |

R18 and R19 failed on persisted values before their later response assertions. The approved F04 change restricts who may assign roles without imposing creator-exclusive or self-management rules. Preserve the cases pending a documented decision.

## How verification was isolated

The recorded runs used Laravel 10.50.2, PHP 8.4.12 and PHPUnit 10.5.64. Each linked test file ran separately against synthetic fixtures. The runner disabled PHPUnit result caching and used an ephemeral application key and temporary compiled views.

- [phpunit.xml](../../phpunit.xml) lines 21–26 force the testing environment, SQLite and `:memory:` with an empty database URL.
- [tests/CreatesApplication.php](../../tests/CreatesApplication.php) lines 17–36 reject cached configuration, check the resolved connection and inspect `PRAGMA database_list` before database refresh. A file-backed connection fails the guard.
- The development SQLite file retained its SHA-256, size and modification time during the recorded runs. Environment-file checks compared metadata only.

## Original baseline artifacts

The original [PHPUnit XML](phpunit-before.xml) and [npm audit JSON](npm-audit-before.json) are preserved separately. They predate the targeted regression suites. The ledger transcribes the staged PHPUnit results and does not derive its counts from either original artifact. No dependency or performance improvement is inferred.
