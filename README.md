# dateAgo — human-readable relative dates for MODX Revolution 2 & 3

[![Tests](https://github.com/modx-pro/dateAgo/actions/workflows/phpunit.yml/badge.svg)](https://github.com/modx-pro/dateAgo/actions/workflows/phpunit.yml)
[![PHP versions](https://img.shields.io/badge/php-7.4%20%7C%208.0%20%7C%208.1%20%7C%208.2%20%7C%208.3%20%7C%208.4%20%7C%208.5-777BB4)](https://github.com/modx-pro/dateAgo/actions/workflows/phpunit.yml)
[![MODX](https://img.shields.io/badge/MODX-2.8%20%7C%203.x-10243E)](https://modx.com/)
[![Latest release](https://img.shields.io/github/v/release/modx-pro/dateAgo)](https://github.com/modx-pro/dateAgo/releases)
[![License: GPL-2.0](https://img.shields.io/badge/license-GPL--2.0-green)](core/components/dateago/docs/license.txt)

dateAgo is a single tiny MODX Revolution snippet that turns any date into a relative, human-readable label: **"5 minutes ago"**, **"2 hours ago"**, **"Yesterday at 22:10"** — falling back to a full localized date for anything older. It works as an output filter on resource fields (`publishedon`, `createdon`, TVs) and as a direct snippet call, on **MODX 2.8 and MODX 3.x** with **PHP 7.4–8.5**, in one transport package.

**Documentation:** [docs.modx.pro](https://docs.modx.pro/components/dateago) · [English](https://docs.modx.pro/en/components/dateago)

## Contents

- [Why dateAgo](#why-dateago)
- [Requirements](#requirements)
- [Installation](#installation)
- [Quick start](#quick-start)
- [Parameters](#parameters)
- [Placeholder cheat sheet](#placeholder-cheat-sheet)
- [How it works](#how-it-works)
- [Repository structure](#repository-structure)
- [Development and tests](#development-and-tests)
- [Contributing](#contributing)
- [License](#license)

## Why dateAgo

- **One snippet, zero dependencies.** No classes to wire up, no assets, no settings — install the package and use `[[+publishedon:dateAgo]]`.
- **Localized pluralization.** Minutes, hours, days and weeks inflect correctly in Russian (`1 минута`, `2 минуты`, `5 минут`) and Ukrainian, plus English, German, French, Italian and Kazakh; month names in the fallback date are localized too.
- **Predictable thresholds.** "Just now", minutes, hours and today/yesterday/tomorrow windows are plain numeric properties — tune them per call without editing code.
- **Deterministic in tests and previews.** The `current` property pins the reference "now", so output for a given input is fully reproducible.
- **Maintained for current stacks.** One package built on MODX 2.8.9 installs on MODX 2.8 and MODX 3.x; CI lints and unit-tests PHP 7.4–8.5 and integration-tests live installs on MODX 2.8.9/PHP 7.4 and MODX 3.2.4/PHP 8.2–8.5.

## Requirements

- **MODX Revolution 2.8.x or 3.x**
- **PHP 7.4–8.5** (the runtime code parses on PHP 7.4 and uses only APIs common to MODX 2 and MODX 3)

## Installation

1. Download `dateago-*.transport.zip` from [GitHub Releases](https://github.com/modx-pro/dateAgo/releases).
2. In the MODX manager, open **Extras → Installer**, upload the archive and install the package.
3. Use it as an output filter or a snippet call (see below) — no configuration needed.

## Quick start

As an output filter on a resource field:

```modx
[[+publishedon:dateAgo]]
[[+createdon:dateAgo]]
```

As a direct snippet call with an explicit input:

```modx
[[!dateAgo? &input=`2023-11-14 22:08:20`]]
[[!dateAgo? &input=`1700000000`]]
```

Adjust the windows and formats per call:

```modx
[[!dateAgo? &input=`[[+publishedon]]`
    &dateFormat=`d F Y, H:i`
    &dateNow=`60`
    &dateMinutes=`120`
    &dateHours=`48`
    &dateDay=`day, H:i`]]
```

Override several properties at once with a JSON `options` object:

```modx
[[!dateAgo? &input=`[[+publishedon]]` &options=`{"dateNow":60,"dateHours":24}`]]
```

In Fenom/pdoTools calls, pass `options` as a PHP array instead of JSON — same semantics (priority over same-named call parameters).

Pin the reference time (handy for previews):

```modx
[[!dateAgo? &input=`2023-11-14 22:08:20` &current=`1700000000`]]
```

Examples with `current=1700000000` (2023-11-14 22:13:20 UTC):

| Input | Output |
|---|---|
| 5 seconds ago | Just now |
| 5 minutes ago | 5 minutes ago |
| 3 hours ago | 3 hours ago |
| 1 day ago | Yesterday at 22:13 |
| 3 days ago | 11 november 2023, 22:13 |

## Parameters

| Property | Default | Description |
|---|---|---|
| `input` | — | Date to format: a Unix timestamp or any string `strtotime()` understands. As an output filter this is the placeholder value. |
| `dateFormat` | `d F Y, H:i` | Fallback format for older/farther dates. `F` is replaced with the localized month name. |
| `dateNow` | `10` | Seconds window rendered as "Just now". `0` disables. |
| `dateDay` | `day H:i` | Format for today/yesterday/tomorrow. The word `day` is replaced with the localized "Today at"/"Yesterday at"/"Tomorrow at". Empty disables. |
| `dateMinutes` | `59` | Minutes window: values rounding below this render as "N minutes ago". `0` disables. |
| `dateHours` | `10` | Hours window: values rounding below this render as "N hours ago". `0` disables. |
| `dateDays` | `0` | Days window (opt-in): values rounding below this render as "N days ago". `0` disables. |
| `dateWeeks` | `0` | Weeks window (opt-in): values rounding below this render as "N weeks ago". `0` disables. |
| `future` | `0` | `1` renders future dates symmetrically ("in 5 minutes", "через 5 минут") using the same windows; `0` keeps the today/tomorrow behaviour. |
| `timezone` | server TZ | IANA timezone (e.g. `Europe/Moscow`) for day boundaries and absolute formats. Empty/invalid = server timezone. |
| `wrapTime` | `0` | `1` wraps the result in `<time datetime="…">` with an RFC3339 date. |
| `intl` | `0` | `1` takes month names from `IntlDateFormatter` by `cultureKey` when ext-intl is available, falling back to lexicon months. |
| `onInvalid` | *(empty)* | `input` returns the original input unchanged for unparseable dates; anything else renders an empty string. |
| `current` | current time | Reference timestamp used as "now" for all calculations (a Unix timestamp or a `strtotime()` string). Empty = real now; `0` is a valid value (Unix epoch); an unparseable value falls back to real now and is logged. |

Property names also work in snake_case (`date_format`, `date_now`, `date_day`, `date_minutes`, `date_hours`, `date_days`, `date_weeks`); if both forms are given, the snake_case alias wins (it always beats the stored snippet defaults).

> **Escaping note:** `onInvalid=input` returns the raw input unescaped — use it only with trusted input. `wrapTime` wraps snippet-generated text (lexicon + formatted date), which is trusted by construction.

## Placeholder cheat sheet

dateAgo formats use the same PHP `date()` codes as MODX's built-in `date` output filter, with two differences: `F` is replaced by the **localized** month name, and the relative labels (just now / minutes / hours / today…) have no built-in equivalent.

| Goal | MODX built-in | dateAgo |
|---|---|---|
| Absolute date | `[[+publishedon:date=`d.m.Y, H:i`]]` | same via `&dateFormat=`d.m.Y, H:i`` |
| Localized month name | — (`F` gives English) | `F` → `da_months` lexicon or `intl=1` |
| "5 minutes ago" | — | `[[+publishedon:dateAgo]]` |
| "Yesterday at 22:13" | — | `dateDay` with the `day` placeholder: `&dateDay=`day H:i`` |
| Tune "just now" window | — | `&dateNow=`60`` (seconds) |
| Tune minutes/hours windows | — | `&dateMinutes=`, `&dateHours=` |
| Opt-in days/weeks labels | — | `&dateDays=`, `&dateWeeks=` |
| Pin "now" (tests/preview) | — | `&current=`1700000000`` |
| Display timezone | server TZ | `&timezone=`Europe/Moscow`` |
| Machine-readable `<time>` | — | `&wrapTime=`1`` |

Most-used `date()` codes in `dateFormat`/`dateDay`: `d` (01–31), `j` (1–31), `F` (localized full month), `m` (01–12), `Y` (2026), `H` (00–23), `i` (minutes), `s` (seconds). Escape a literal letter with a backslash as usual (`\F` prints an "F"). Note: only `F` is localized — `M` still prints the English short month from `date()`.

## How it works

For a parsed input timestamp and `delta = current - input`:

1. `delta < dateNow` (and `delta > 0`) → "Just now".
2. `round(delta / 60) < dateMinutes` → "N minutes ago" with localized pluralization (below a minute: "Less than a minute ago").
3. `round(delta / 3600) < dateHours` → "N hours ago" (below an hour: "Less than an hour ago").
4. With `dateDays`/`dateWeeks` enabled: below those windows → "N days/weeks ago".
5. Same, previous or next calendar day relative to `current` → the `dateDay` format with `day` replaced by "Today at"/"Yesterday at"/"Tomorrow at".
6. Otherwise → `dateFormat` with the localized month name.

Day boundaries and absolute formats follow the `timezone` property when set. With `future=1`, negative deltas run through the same windows and render symmetric phrases ("in 5 minutes") before the today/tomorrow step.

Notes:

- Minutes/hours labels are computed with `round()`, so boundaries follow rounding: at `dateHours=10`, 89 minutes render as "1 hour ago" and 90 minutes as "2 hours ago". This is the behaviour pinned by the golden-master tests; changing the boundary logic is tracked as a separate enhancement.
- Future dates only get the today/tomorrow treatment; farther in the future falls back to `dateFormat`.
- An empty or unparseable input renders an empty string.

## Repository structure

```
_build/                 transport package build (MODX 2.8 + 3.x)
    ci/                 version check, MODX download/setup, package install, HTTP smoke
core/components/dateago/
    elements/snippets/  snippet.dateago.php — the whole runtime
    include/            declension.php — localized pluralization helper
    lexicon/            en / ru / uk / de / fr / it / kz
    docs/               license.txt, readme.txt, changelog.txt
.github/workflows/      phpunit.yml (lint/unit/integration/coverage), package.yml, integration.yml, release.yml
tests/                  unit tests on a stub MODX + live integration tests
```

## Development and tests

```bash
composer install
composer test               # Unit: stub MODX, no database needed
MODX_TEST_BASE=/path/to/modx/ composer test:integration   # live MODX 2.8/3.x with the package installed
```

CI mirrors pdoTools3's layout: a PHP lint + unit matrix (7.4–8.5), an integration matrix that installs the built transport package on clean MODX 2.8.9/PHP 7.4 and MODX 3.2.4/PHP 8.2–8.5 sites and renders a smoke resource over HTTP, plus a coverage job. Releases build the package on MODX 2.8.9 with PHP 7.4 (a package built on MODX 2 installs on both major versions) and publish the zip with notes taken from `core/components/dateago/docs/changelog.txt`.

To build the transport package locally against an installed MODX:

```bash
MODX_ROOT=/path/to/modx/ php _build/ci/build-package.php
# → /path/to/modx/core/packages/dateago-<version>-pl.transport.zip
```

## Contributing

See [.github/CONTRIBUTING.md](.github/CONTRIBUTING.md). In short: code must parse on PHP 7.4 and run on both MODX 2.8 and 3.x, behaviour for existing valid calls must not change silently (golden-master tests pin it), lexicon changes go to all shipped languages, and user-visible changes need a changelog entry.

## License

GPL-2.0 — see [core/components/dateago/docs/license.txt](core/components/dateago/docs/license.txt). The original relative-date algorithm comes from the LiveStreet CMS project.
