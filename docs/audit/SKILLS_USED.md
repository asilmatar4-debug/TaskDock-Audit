# TaskDock | Agent Skills used

[Final audit report](FINAL_AUDIT_REPORT.md) · [Regression ledger](BEFORE_AFTER.md)

Five user-level Codex skills guided the review. The links point to the public GitHub revisions used at installation. The skills supplied review guidance. Source inspection and PHPUnit outcomes provided the evidence for the findings.

| Installed skill and pinned source | Category | Application to TaskDock |
|---|---|---|
| [`security-reviewer`](https://github.com/Jeffallan/claude-skills/blob/ab0f6dd96682a455009982dc145517c0afc35634/skills/security-reviewer/SKILL.md) | Security | Compared route middleware, administrative privileges and resource ownership. Guided the F01–F04 review and separation of verified behavior from unresolved account rules. |
| [`laravel-specialist`](https://github.com/Jeffallan/claude-skills/blob/ab0f6dd96682a455009982dc145517c0afc35634/skills/laravel-specialist/SKILL.md) | Laravel and performance | Traced route binding and Eloquent relationships, including F05 foreign-key inference. Reviewed relationship loading and Laravel 10 policy discovery for F03 and F04. |
| [`database-optimizer`](https://github.com/Jeffallan/claude-skills/blob/ab0f6dd96682a455009982dc145517c0afc35634/skills/database-optimizer/SKILL.md) | Database | Compared project ownership, membership keys and nullable task creators against the migrations. Used schema guidance for F03 and F05. No database tuning or benchmark claims. |
| [`laravel-best-practices`](https://github.com/laravel/boost/blob/1caa4f209ed16a0d0cee120813db9f9af078c522/.ai/laravel/skill/laravel-best-practices/SKILL.md) | Laravel code quality | Checked consistency with neighboring routes, validation and model conventions. Guided the single dashboard registration, explicit owner key and controller authorization changes. |
| [`test-master`](https://github.com/Jeffallan/claude-skills/blob/ab0f6dd96682a455009982dc145517c0afc35634/skills/test-master/SKILL.md) | Testing | Designed positive and negative feature cases, isolated SQLite fixtures and before-and-after comparisons across F01–F05. Kept conflicting F04 expectations visible. |

## Source revisions and compatibility

- [Jeffallan/claude-skills](https://github.com/Jeffallan/claude-skills) at `ab0f6dd96682a455009982dc145517c0afc35634` supplied four skills under `skills/<name>/SKILL.md`. The pinned Laravel specialist explicitly includes Laravel 10. The project declares PHP ^8.1, so newer PHP guidance needs a compatibility check.
- [laravel/boost](https://github.com/laravel/boost) at `1caa4f209ed16a0d0cee120813db9f9af078c522` supplied `.ai/laravel/skill/laravel-best-practices/SKILL.md`. Review decisions followed TaskDock's installed Laravel version and existing code patterns.

The database skill emphasizes PostgreSQL and MySQL. Only transferable relational guidance was applied to SQLite. Performance observations from the wider review were outside these five fixes. The 71 tests measure functional behavior, not query latency, throughput or overall security assurance.
