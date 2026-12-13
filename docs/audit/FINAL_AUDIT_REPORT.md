# TaskDock | Open Source AI Agent Skills Audit

**Final regression result — 68 passed and 3 failed out of 71 tests.** The suite remains failing. All three failures concern administrator account-management rules that TaskDock has yet to define. They remain in the suite as unresolved business-rule assumptions. The audit did not establish them as security defects.

[Before and after results](BEFORE_AFTER.md) · [Agent Skills and sources](SKILLS_USED.md)

## Scope and evidence

This report covers the five prioritized findings in the Laravel 10.50.2 working tree. The implementation and regression tests were uncommitted when reviewed. Source locations below refer to that working tree unless marked **before**, which refers to Git base `c6c9c6f`. Severity reflects the original exposure, including evidence discovered during regression testing.

The review combined source inspection with staged PHPUnit feature tests using synthetic records in SQLite memory. The numbers come from recorded runs. The documentation review checked the Git diffs, new policies and test files without rerunning the suites.

| Finding | Severity | Before, passed / total | Final, passed / total | Assessment |
|---|---|---:|---:|---|
| F01 Project management middleware | High | 2/8 | 8/8 | Verified |
| F02 Dashboard authentication | High | 2/4 | 4/4 | Verified |
| F03 Project, task and membership ownership | High | 19/33 | 33/33 | Verified within scope |
| F04 Role validation and public registration | High | 9/20 | 17/20 | Approved changes verified, three rules unresolved |
| F05 Project owner relationship | Medium | 1/6 | 6/6 | Verified |

## F01 — Project editing lacked consistent access checks

**Evidence.** Before, `routes/web.php:40–47` applied administrator middleware to creation and deletion but omitted it from edit and update. Guest and regular-user edit requests returned HTTP 200. The guest update returned 500. A regular-user update changed the synthetic project's fields and owner.

**Fix.** `routes/web.php:42–47` now applies `auth` and `admin` to both routes. The existing role check at `app/Http/Middleware/AdminMiddleware.php:18–21` redirects regular users back with an error. F03 adds the separate owner check.

**Verification.** All eight project authorization cases passed. Guests go to login, denied writes preserve the project, and an administrator can edit and update an owned project.

## F02 — Duplicate dashboard registration

**Evidence.** Before, `routes/web.php:26–28,38` registered the same named GET route twice. The resolved controller route lacked `auth`. A guest received HTTP 500. The controller reads the current user's tasks at `app/Http/Controllers/DashboardController.php:18–20`.

**Fix.** `routes/web.php:34–36` keeps one `DashboardController::index` route with `auth` and `verified`.

**Verification.** All four dashboard cases passed, including the login redirect, middleware and controller checks, and successful dashboard rendering for both roles. The user model at `app/Models/User.php:5,11` does not implement `MustVerifyEmail`. The tests establish middleware presence only for email verification. Mandatory email verification remains a product decision.

## F03 — Missing ownership checks on projects, tasks and membership

**Evidence.** Administrators saw scoped lists, but unrelated administrators could open edit forms and change or delete synthetic resources. Membership forms returned 200 for unrelated administrators. Validation checked record existence without checking eligibility. Fourteen baseline cases failed across project operations (3), task operations (7) and membership (4).

**Fix.** The existing routes at `routes/web.php:41–47,56–65,67–73` retain their middleware. Laravel discovers the policies by convention.

| Resource | Implementation and scope |
|---|---|
| Projects | `app/Policies/ProjectPolicy.php:10–23` requires an administrator matching `projects.user_id`. `app/Http/Controllers/ProjectController.php:66,75,81–85,94` authorizes edit, update and deletion and omits ownership reassignment from ordinary updates. |
| Tasks | `app/Policies/TaskPolicy.php:10–18` requires an administrator matching a non-null `tasks.created_by`. `app/Http/Controllers/TaskController.php:49–59,68,102,114–116,140` enforces ownership and restricts project selection to owned projects. Assignees may be the administrator, a managed user or null. |
| Membership | `app/Http/Controllers/ProjectUserController.php:24,34–37,70,79–82` checks `manageMembers` on the project, limits additions to managed users and validates removals against existing membership. |

**Verification.** All 33 cases passed, including denials for unrelated administrators, unchanged records after rejected writes, owner workflows, self-assignment and personal task visibility. These resource rules do not define administrative authority over user accounts.

## F04 — Unvalidated roles and privileged registration default

**Evidence.** Before, `app/Http/Controllers/AdminCreatedUserController.php:51–63,91–101` persisted a role omitted from validation. Six invalid-input cases returned 500. The users migration at `database/migrations/2014_10_12_000000_create_users_table.php:20–21` permits `admin` and `user`, defaults to `admin` and allows a nullable creator. Before, `app/Http/Controllers/Auth/RegisteredUserController.php:39–43` omitted the role. Both public registration cases produced administrators. That evidence raised the original Medium validation finding to High.

**Fix.** `app/Http/Controllers/AdminCreatedUserController.php:50–64,91–103` authorizes role assignment and persists validated fields. Both operations require a string in the two-role allowlist. `app/Policies/UserPolicy.php:9–12` limits assignment to administrators. `app/Http/Controllers/Auth/RegisteredUserController.php:39–44` explicitly sets `role` to `user` regardless of submitted role. No creator-only account rule was introduced.

**Verification.** All six invalid-input tests now pass. Both registration tests persisted regular users, including when the request asked for administrator privileges. The five legitimate administrator workflows and four guest, regular-user and profile protections remained passing. Three assertions still fail under the approved scope.

### Decisions outstanding

The admin listing uses `createdUsers` at `app/Http/Controllers/AdminCreatedUserController.php:20`. The creator column records a relationship. Neither the listing nor the schema establishes exclusive account-management rights. `README.md:28–47` describes administrative role management without resolving the following questions.

| Test | Observed in isolated fixtures | Decision for the product owner |
|---|---|---|
| R18 | An administrator changed an account created by another administrator from user to admin. | Should role assignment be global or limited to a defined set of accounts? |
| R19 | An administrator changed their own role to user. | Permit self-demotion? What protects the last administrator? |
| R20 | An unrelated administrator could open the edit form and delete the account. | Who may edit or delete accounts, including those with no creator? |

Keep all three tests visible and unchanged until these rules are documented. Then review implementation and test expectations together. The [test ledger](BEFORE_AFTER.md#unresolved-f04-tests) records the original assertions.

## F05 — Project owner relationship used the wrong key

**Evidence.** Before, `app/Models/Project.php:14–16` let Eloquent infer `owner_id`. The projects migration defines `user_id` at `database/migrations/2026_08_10_225044_create_projects_table.php:16`. Owner lookup returned null while the inverse relationship at `app/Models/User.php:48–50` worked.

**Fix.** `app/Models/Project.php:15` now calls `belongsTo(User::class, 'user_id')`. The schema and membership relationship stayed unchanged.

**Verification.** All six cases passed, covering the foreign key, owner lookup, inverse relationship, multiple owners, eager loading and the distinction between ownership and membership.

## Limits and next steps

1. Resolve R18–R20 with the product owner and record the account-management rules before changing tests or permissions.
2. Review the privileged schema default and define trusted first-administrator provisioning. Consider a separately reviewed migration to a least-privilege default. Public registration no longer provisions administrators. Existing accounts were not reclassified.
3. Decide whether email verification must be mandatory and define a recovery process for tasks without a creator. Ordinary task management denies those tasks.
4. Run the broader application suite before release. These seven files cover selected behaviors only. The audit did not measure line coverage, run performance benchmarks, verify production configuration or establish dependency remediation. Recorded integrity checks found no change to the development database across the isolated runs.
