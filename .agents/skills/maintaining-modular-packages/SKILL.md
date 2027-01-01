---
name: maintaining-modular-packages
description: "How the konanyhin/modular-* packages are developed and kept alike. Use before changing code, tests, CI, lint or agent setup in one of them, when opening a PR, or when creating a new modular-* package."
---

# Maintaining the modular packages

Each package has its own repository, and all of them are set up the same way. **Shared files** are byte-identical in every repository. `scripts/sync-shared.sh` holds the list.

## Change code

1. Read the `laravel-best-practices` and `testing-best-practices` skills. Where they describe an application, apply the rule to a package: bind in the service provider, and leave the user's app untouched until they opt in.
2. Work test-first with the `tdd` skill, in Arrange / Act / Assert form. Done when you have seen each new test fail for the reason it names. A test that is green before the code exists proves nothing yet.
3. Cover the change in the `Integration` suite when it depends on a real app or a real vendor package. Testbench does not run package discovery in tests and hides boot-order problems.
4. Run `composer lint`, `composer test:coverage` and `composer test:integration`. Done when all three pass.
5. Update `README.md` when the public API or a known limit changes.

## Open a PR

- Branch from `main`. Title and commits: `type(scope): summary`, such as `fix(registry): keep lazy commands`. CI checks both.
- Fill in `.github/pull_request_template.md`. Its headings win over those of the `pr` skill; use that skill for the content of the summary.
- Issues are tracked in GitHub Issues of the same repository.

## Change a shared file

1. Change it in one repository and run its checks.
2. Commit it there, then run `.agents/skills/maintaining-modular-packages/scripts/sync-shared.sh ../other-package` for every other package. It stops when the target has uncommitted changes.
3. Fix by hand what it still reports: the `scripts` in `composer.json` and the `Rules` section of `AGENTS.md`.
4. Open one PR per repository. Done when `sync-shared.sh --check ../other-package` passes for each of them.

Dependabot bumps of GitHub Actions are shared changes too.

## Update the agent setup

- **Boost** writes `laravel-best-practices`, `testing-best-practices` and the `<laravel-boost-guidelines>` block in `AGENTS.md`. Run `composer boost` after updating dependencies, and edit anything else there through `workbench/config/boost.php`.
- **mattpocock/skills** are pinned in `skills-lock.json`. Update them with `npx skills update`.
- Commit a skill only when work on these packages needs it. Personal workflow skills belong in your home directory.
- Skills live in `.agents/skills`. `.claude/skills` is a link to it, because Claude Code reads only that path.

## Create a package

1. Copy `composer.json`, `phpstan.neon.dist`, `AGENTS.md` and `README.md` from the newest package, and replace its name, namespace, dependencies and texts.
2. Run `sync-shared.sh` on the new repository, then `composer update` and `composer boost`.
3. Write the first test: the service provider is discovered.
4. Done when `--check` passes and CI is green on PHP 8.3 to 8.5 with Laravel 12 and 13.

## Gotchas

- As root, Composer skips plugins, and then Pest loads none of its own. Set `COMPOSER_ALLOW_SUPERUSER=1`.
- PAO shortens Pest output for agents. Set `PAO_DISABLE=1` when you need to read or assert on it.
- `prefer-lowest` is not the oldest supported Laravel: Composer skips versions with security advisories. Check older APIs in the framework source.
