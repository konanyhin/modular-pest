# Contributing

Contributions are welcome and will be fully credited.

## Before you start

- **Bugs:** open an issue with the steps to reproduce it, and your PHP, Laravel and package versions.
- **Features:** open an issue first, so we can agree on the idea before you write code.

## Pull requests

- **Write the test first.** Every change needs tests, in Arrange / Act / Assert form.
- **Keep it small.** One pull request per feature or fix.
- **Update the docs.** Change `README.md` when the behaviour changes.
- **Use scoped [Conventional Commits](https://www.conventionalcommits.org)** for commits and the pull request title, such as `fix(config): keep the values of the app`. CI checks both.

## Development

```bash
composer install
```

| Command | What it does |
| --- | --- |
| `composer test` | Runs the unit and feature tests |
| `composer test:coverage` | Runs them with the required 90% coverage |
| `composer test:integration` | Runs the integration tests |
| `composer refactor` | Applies Rector |
| `composer format` | Fixes the code style with Pint |
| `composer lint` | Checks Pint, Rector and Larastan |

`composer lint`, `composer test:coverage` and `composer test:integration` must pass before a pull request can be merged.

Working with an AI agent? It finds its rules in [AGENTS.md](../AGENTS.md).

**Happy coding!**
