# modular-pest: agent rules

Pest plugin for `internachi/modular`. Module boundaries are enforced with `nwidart/larch`, using each module's `composer.json` as the source of truth.

## Non-negotiable workflow
- **Never assume.** If anything is unclear, ask the maintainer before acting.
- **Tests first.** Write Pest tests in Arrange / Act / Assert form for every edge case *before* implementing.
- **Coverage ≥ 90%** (`composer test:coverage`). `composer lint` (Pint, Rector, Larastan max) must pass.
- **Conventional commits, always scoped**, e.g. `feat(boundaries): ...`, `test(plugin): ...`, `ci(github): ...`.
- **Every change goes through a PR** with a scoped conventional title. The maintainer reviews and merges; never merge yourself, never push to `main`.
- **No secrets or private data** in commits (tokens, emails, local paths, `.env`).

## Support matrix
- PHP `^8.3`, Laravel `^12.0|^13.0`, Pest `^4.3|^5.0`.
