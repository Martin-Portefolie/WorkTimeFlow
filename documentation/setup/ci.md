# Continuous integration

`.github/workflows/ci.yml` runs on pushes and pull requests targeting `main`
and supports manual runs. The workflow pins third-party actions to commit IDs.

The `Architecture boundaries` job compares the pull request with its base and
rejects new database query construction or execution in services/controllers,
and new HTML markup generated in PHP or JavaScript. Repositories own database
queries, Twig owns HTML, and Stimulus owns events and DOM coordination. Existing
findings are reported as a baseline so this check can be adopted incrementally;
moving an old query or HTML fragment is still encouraged as separate cleanup.

The test job uses PHP 8.6.1, Composer 2, Symfony 8.2 and MariaDB 11.4.
It checks platform requirements, requires MIT for each registered Symfony
bundle and audits Composer and ImportMap packages for known advisories. It validates Composer files,
PHP syntax, Symfony configuration, Twig templates, database migrations and PHPUnit
tests. An empty test suite fails the build. It also builds ImportMap and Tailwind
assets before rendering pages in the tests.

The `Changelog updated` job requires each pull request to add a nonempty bullet
under `## [Unreleased]` in `CHANGELOG.md`, compared with the merge base. Changing
only older release notes or whitespace is insufficient. Push and manual runs do
not enforce a PR-specific changelog diff.

The site tests render Danish and English home/login pages, submit the login form,
open the admin page and execute Todo list/show against the migrated test database.
They also verify that an anonymous visitor cannot execute admin commands. These
are Symfony HTTP tests; they do not execute browser JavaScript or validate every
application feature.

The separate [Panther suite](../../docs/browser-tests.md) exercises the admin and profile
interfaces in Chrome against its own SQLite database. Both suites fail on
warnings, notices and deprecations. Test mail goes to a null transport and
queued messages stay in memory.

Branch protection on `main` requires `Changelog updated` and `Symfony and tests`.
Keep the test job name stable when upgrading PHP so GitHub can match the required check.
The workflow also runs `Architecture boundaries`.

MariaDB is an isolated GitHub Actions service with disposable credentials.
Doctrine's test suffix changes the configured database name `worktimeflow` to
`worktimeflow_test`, which the service creates before migrations run.
No development or production database is used.

Composer scripts are disabled during installation because they also install
frontend assets. Symfony validation is run explicitly. This workflow does not
deploy the application or publish releases.

Run the checks locally after installing dependencies:

```sh
composer validate --strict --no-check-publish
composer check-platform-reqs
php .github/scripts/check_bundle_licenses.php
composer audit --locked
php bin/console importmap:audit
php bin/console lint:yaml config translations .github --parse-tags
php bin/console lint:container --env=test
php bin/console lint:twig templates --env=test
php bin/phpunit --fail-on-empty-test-suite
```

Only run migrations against a separate test database. The GitHub Actions job
always starts with a fresh database and applies all committed migrations.
