# Contributing to the Dashboard

Follow the [README](README.md) to run the application.

## Workflow

1. Create a branch from `staging`, for example `feature/player-overview`, `fix/login-limit` or `docs/deployment`.
   Every roadmap phase gets its own feature branch.
2. Make the change, including tests and documentation.
3. Open a pull request to `staging` and fill in the [template](.github/pull_request_template.md).
4. Test the change on the staging server.

`main` only receives changes from `staging`. Never force-push a shared branch.

## Code

- Put write logic in action classes in `app/Actions`, not in controllers or Livewire pages.
- Validate input on the server. Never trust prices, totals or permissions sent by the browser.
- Protect a page with a permission from `DashboardPermission`, never with a role.
- Put pages that need a linked player in the `linked` route group.
- Put texts in both `lang/en` and `lang/nl`. A test compares the keys of `dashboard.php`.
- Send events to the servers only after the database transaction is committed.
- Keep passwords, link codes, tokens and personal data out of logs.

`composer lint` fixes the code style.

## Tests

`composer test` runs the same style check, type check and tests as GitHub. While you work, run one file:

```sh
php artisan test tests/Feature/ProfileTest.php
```

- Test permissions, expected failures and normal use.
- Add a regression test for every bug you can reproduce.
- Do not hide PHPStan errors with a baseline or ignore comment. Fix the cause.

GitHub Actions also runs the tests on MariaDB, because the servers use it and SQLite handles some column types and
constraints differently. It runs for every pull request and after every push to `staging` or `main`. The workflow is
[build.yml](.github/workflows/build.yml).

## Migrations

Cities and Onboarding use this schema, so a change here can stop a plugin from working.

1. Add a new migration. Never edit one that is already on `staging`.
2. Prefer changes that the running plugin versions can handle, such as a new table or a column with a default.
3. Give a table with coordinates a `world` column. Include it in the unique keys and location indexes.
4. Describe the table in [docs/DATABASE.md](docs/DATABASE.md).
5. Name the migration in the pull request under **Before updating**.
6. After the merge, renew `schema.sql` in
   [CarbonNetworkCities](https://github.com/CarbonNetwork-MC/CarbonNetworkCities/blob/staging/CONTRIBUTING.md#database-changes).
   Its build fails while that file is outdated.

## Packages

Commit `composer.lock` and `package-lock.json` together with a package change. Check for known vulnerabilities:

```sh
composer audit
npm audit
```

Dependabot opens pull requests for updates every week. Review a new major version separately and read its upgrade
guide.

## Commits

Write commit messages as [Conventional Commits](https://www.conventionalcommits.org/):

```text
feat: add account linking and profile page
fix(seeder): create the development admin only in local environments
docs: explain the local setup
```
