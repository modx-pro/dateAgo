# Contributing to dateAgo

dateAgo targets **MODX Revolution 2.8 and 3.x** on **PHP 7.4–8.5** with a
single transport package. Code must parse on PHP 7.4 and use only APIs common
to MODX 2 and MODX 3 (`lexicon`, `fromJSON`, `getOption`).

## Tests

Run the local equivalent of GitHub Actions (PHP lint + PHPUnit) before
opening a pull request:

```bash
composer install
composer test   # Unit: stub MODX, no database needed
```

Integration checks (install `dateAgo-*.transport.zip` on a clean MODX 2.8 /
MODX 3 tree and render `[[+publishedon:dateAgo]]`) run in CI.

## Pull requests

- Branch from `master` with a prefixed name: `fix/<short-topic>` or
  `feat/<short-topic>`.
- Fill in the pull request template and link the issue (`Closes #…`).
- For user-visible changes, add an entry under `## [Unreleased]` in
  `core/components/dateago/docs/changelog.txt`.
- Lexicon changes go to all shipped languages (en, ru, uk, de, fr, it, kz).
- Snippet parameter changes must keep
  `_build/properties/properties.dateago.php` in sync with the runtime
  defaults.
- Behaviour for existing valid calls must not change silently — golden-master
  tests in `tests/` pin the current output.

## Issues

Use the issue templates: exact snippet call or output filter with parameters,
input value, versions (dateAgo / MODX / PHP), expected vs actual output, and
relevant lines from `core/cache/logs/error.log`.
