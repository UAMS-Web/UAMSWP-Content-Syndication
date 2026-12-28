# Contributing to UAMSWP-Content-Syndication

<!-- uams-claude-skills:begin -->
## Branches and environments

Every change starts as an issue, is built on a branch linked to that issue, and reaches production through a pull request to `master`. This section covers that path and what each pull request's test plan has to cover.

| Branch | Role | Where its test plan runs |
| --- | --- | --- |
| `master` | Default branch, production | The local environment, before the pull request merges |

## From issue to merge

1. **File or pick up an issue.** The work is described there, with acceptance criteria.
2. **Create a branch from `master`, linked to the issue.** Use the issue's **Create a branch** link, or:

   ```sh
   gh issue develop <number> --base master --name <number>-<short-slug> --checkout
   ```

   The link shows the branch, and later its pull requests, on the issue.
3. **Open a pull request from the branch to `master`.** It carries the full description: what changed, why, and how it was verified. Its test plan is run on the local environment, and its boxes are checked before review.

## Test plans

Every pull request ends with a `## Test plan` checklist. Its first line names the environment it was run on, and every item is something a reviewer can check there:

- **Pull request to `master`:** "Run on the local environment." Items are things you checked yourself there: a page, a role, a save, a command. Check a box only for a check you actually ran.

The [pull request template](.github/pull_request_template.md) fills in the skeleton when a pull request is opened on GitHub.

## Changing code that has no tests

Before changing code that has no tests, add a test that captures what the code does now, whether or not that is what it should do, and see it pass. Commit that test on its own, then make the change. A test that now fails shows a behavior that changed: update the test if the change was intended, and fix the code if it was not.

The [`tests` skill](.claude/skills/tests/SKILL.md#pinning-legacy-behavior-before-a-change) has the detail: what to capture, how to show a test catches a change, and how to name it.

## Agents

Coding agents follow the same path. Their instructions are in [`AGENTS.md`](AGENTS.md) and the shared skills and rules under `.claude/`, which are synced from `UAMS-Web/uams-claude-skills`.
<!-- uams-claude-skills:end -->

## Running the tests

The unit suite is Pest 5 with WordPress functions mocked by Brain Monkey. It needs PHP 8.4.27 and Composer, with no database or WordPress install. The Composer dependencies are development-only and are not part of the plugin download.

```sh
composer install
composer setup:integration
composer test
```

Test files live in `tests/Unit` and are named `*Test.php`; a file named otherwise is not picked up. `composer test` remains the unit-only entry point. Its integration-bootstrap safety checks need the isolated Composer dependencies but do not connect to a database or install WordPress. The optional Shortcake-presence test runs in an isolated PHP process so its class alias cannot affect other cases. `composer test:coverage` measures the unit layer with PCOV or Xdebug, and `composer mutate` mutates active first-party PHP. A mutation score is not a pass until uncovered mutants and survivors have each been killed, removed or annotated.

The mutation command names each unit test file explicitly. With the locked Patchwork and Pest mutation stream wrappers, directory discovery inside mutant children fails on a directory-handle type error, which Pest incorrectly counts as a kill. Explicit file arguments avoid that failure; update the command when adding a unit test file. Composer's default five-minute cutoff is disabled for this script because a full run exceeds it; supply a deliberate wall-time budget when running the full population. Property-default mutants and hooks covered only in an isolated PHPUnit child lack test mappings and must be replayed explicitly rather than marked equivalent. A raw mutation score or successful exit alone is not sufficient evidence.

The integration suite runs separately on PHPUnit 9.6 against a real disposable WordPress database. Install its isolated lock before running integration tests or PHPStan:

```sh
composer setup:integration
```

Follow [`tests/Integration/README.md`](tests/Integration/README.md) for the matched WordPress 6.8.3 fixture, database safety requirements, and serial single-site and multisite commands. `composer test:integration` runs that separate suite after its environment is configured. The fixture version does not establish any deployed site's version.

Coverage and mutation explicitly exclude the six retained files in `includes/_unused`. They are unregistered retired implementations, not supported runtime behavior. The population is the plugin entry point, `includes/content-syndicate.php`, and the active base and News shortcode classes. This decision does not delete runtime files or change the download.

## Amp orbs

The executable [`.agents/setup`](.agents/setup) prepares Debian 12 Linux orbs with the exact development PHP from `composer.json`, PHP 8.2 for floor linting, PCOV, Composer, both locked dependency sets, and a clean WordPress core matching the integration lock. If the PHP pin is no longer available from the package repository, setup fails rather than silently selecting another version. Setup does not run tests or start database services.

[`.agents/resume`](.agents/resume) ensures the loopback-only MariaDB service declared in [`.amp/services.yaml`](.amp/services.yaml) is running and verifies a query using its restricted disposable account. No database portal is created. Fixture and database state live under ignored `.amp/state/`; rerunning setup or resume preserves existing test data. Integration tests themselves still rebuild their disposable tables on each run, so run the modes serially:

```sh
WP_TESTS_ABSPATH="$PWD/.amp/state/wordpress-6.8.3" composer test:integration
WP_TESTS_ABSPATH="$PWD/.amp/state/wordpress-6.8.3" WP_MULTISITE=1 composer test:integration
```

The fixture suffix is the locked `wp-phpunit/wp-phpunit` version, currently `6.8.3`. These lifecycle hooks are for Linux orbs only, not installation scripts for macOS or Windows workstations. They become automatic for future orbs after reaching the project's default branch, unless explicitly installed through Amp project setup settings.

## Running the code-quality checks

Rector, PHPStan and Pint run from the root Composer setup, in this order, and each must pass before pushing. PHPStan also needs `composer setup:integration` for the WordPress test classes:

```sh
composer test:refactor
composer stan
composer test:pint
```

`composer refactor` and `composer pint` apply what the first and third report. PHPStan runs at the level `phpstan.neon.dist` names (level 0 today) and rises one level per change, in the same pull request as the fixes for that level. `includes/_unused` is left out of all three tools because nothing loads it.

## Remote checks

The `CI` workflow ([`.github/workflows/ci.yml`](.github/workflows/ci.yml)) runs on every pull request, on every push to `master`, every Monday at 07:17 UTC, and on a manual run. It has four jobs and the aggregate `CI` check:

- **`checks`** calls the shared chain in `UAMS-Web/uams-ci-workflows`. Its checks report as `checks / <job>`:
  - `Composer validate (composer.lock freshness)`: `composer.json` is valid and `composer.lock` matches it.
  - `Synced files (no hand-edited rules or skills)`: the files the shared sync delivers match their source.
  - `No emoji in durable records`: no emoji in `.claude/`, `docs/`, `.github/`, `README.md`, `AGENTS.md` or `CLAUDE.md`.
  - `No em dashes in durable records`: no em dash (`U+2014`) in the same files, apart from the exceptions the synced `no-em-dashes` rule lists.
  - `Aggregate needs`: the `needs:` list of `CI` names every job in the workflow.
  - `Pint`, `Rector` and `PHPStan`: formatting, refactoring rules and static analysis.
  - `Floor lint (PHP 8.2)`: every PHP file the download holds parses on the PHP 8.2 floor (`scripts/lint-floor.php`).
  - `Download archive`: the download built from `.gitattributes` holds exactly what the plugin runs.
  - `Guard against tracked secrets or personal data`: fails when a tracked path looks like a key, an export or personal data, since the repository is public (#125).
  - `Pest`: the unit suite through `composer test` (`@test:unit`), with the job's skip-baseline check against `tests/skip-baseline.json` and its slowest-class check (#124), on Linux, macOS and Windows.
  - `Mutation`: `Mutation annotations (none inert)` checks every `@pest-mutate-ignore` annotation still suppresses something; `Mutation annotations (breadth)` checks each annotation removes exactly one mutant of each mutator it names; `Mutation score (changed files, with PCOV)` mutates the PHP files a pull request or push changes, and the weekly and manual runs mutate the whole plugin except `includes/_unused`. `Plan the mutation shards` and `Coverage report for the mutation shards` prepare it.
  - `Changed tests against base`: runs a pull request's changed test files against the base branch's source and reports each one; it fails only when the comparison cannot run.
  - `Chain result`: the chain's own verdict over its jobs.

  The chain's other jobs (among them PHP lint on the development PHP, PHPCS, JavaScript tests, a Vite build, the encoding guard and the mutation tooling smoke test) are switched off for this plugin and report `skipped`. Every chain job but Pest runs on Linux only. The chain installs the newest PHP 8.4 release, and `config.platform.php` in `composer.json` resolves the dependencies for PHP 8.4.27.
- **`WordPress integration`** runs the WordPress 6.8.3 integration fixture on PHP 8.4.27 against disposable MariaDB 10.11.19, single-site followed by multisite against one isolated database.
- **`Spell check`** runs `npm run spell`: cspell over the repository with `cspell.json` and `project-words.txt`, failing when it checks fewer files than `MINIMUM_FILES` in `scripts/spell.mjs`.
- **`Decision log order`** checks that `docs/DECISIONS.md` runs oldest first with a blank line before each dated heading, which a `merge=union` merge can break (#121).

The aggregate `CI` check `needs:` all four (`checks`, `integration`, `spell`, `decisions`) and fails unless every one succeeds, including every operating-system leg; a skipped or cancelled job does not count as passing. `master` requires `CI`, `Attribution footer` and `Closing keywords`.

The `Check commit session links` workflow runs on every pull request. Its `Commit session links` job reads each of the pull request's commit messages and fails when a trailer carries a tool session URL. A `Co-authored-by` trailer naming the tool is allowed. The workflow is a copy of the synced template in `.claude/skills/writing-pull-requests/templates/`; change it in `UAMS-Web/uams-claude-skills`, never here. The job is not a required check.

Run the local checks before pushing, then open the pull request as a draft. Mark it ready only after every remote check on its current head succeeds.

## The PHP floor

The plugin supports PHP 8.2 and later (`Requires PHP` in the plugin header and `require.php` in `composer.json`). Development, the tools and the suite run on PHP 8.4, which accepts syntax that 8.2 rejects, so the `Floor lint (PHP 8.2)` check parses every PHP file in the plugin download with PHP 8.2. To check locally, run `php -l` on each file with a PHP 8.2 binary. The integration suite on PHPUnit 9.6 installs on its own under `tests/Integration/`, and its `vendor/` is left out of Rector and PHPStan.
