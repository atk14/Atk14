# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

`atk14/dates` is a small PHP library for date manipulation, extracted from the ATK14 framework. It is pure PHP with no runtime dependencies — everything lives in two files under `src/`:

- `src/dates.php` — `Dates`, a static utility class. Dates are represented as plain ISO strings (`YYYY-mm-dd`); all methods are static and take/return strings (or `false`/`null` on invalid input). The only valid year range is `0001`-`9999` (matching `CheckDate()`'s regex) — arithmetic that would step outside it returns `false` rather than producing a corrupted date. `Dates::MinDate()`/`Dates::MaxDate()` (and their `Date::MinDate()`/`Date::MaxDate()` counterparts) expose these two edges (`"0001-01-01"`/`"9999-12-31"`) directly — use them instead of re-hardcoding the literals elsewhere.
- `src/date.php` — `Date`, an object-oriented wrapper around a single ISO date string, built on top of `Dates`.

Autoloading is classmap-based (`composer.json` → `"autoload": {"classmap": ["src"]}`), not PSR-4 — there is no namespace, just the two global classes `Date` and `Dates`.

## Commands

Install dependencies (dev dependency is `atk14/tester`, a PHPUnit wrapper):

```
composer update --dev
```

Run the full test suite:

```
cd test && ../vendor/bin/run_unit_tests
```

Run a single test case file:

```
cd test && ../vendor/bin/run_unit_tests tc_date
cd test && ../vendor/bin/run_unit_tests tc_dates
```

Run a single test method (comma-separate for several):

```
cd test && ../vendor/bin/run_unit_tests tc_date.php::test_date
```

CI (`.github/workflows/tests.yml`) runs this exact command across a PHP matrix from 5.6 through 8.5+, via `composer update` then `cd test && ../vendor/bin/run_unit_tests`. Code must stay compatible with PHP >=5.6 (see `composer.json` `require.php`) — avoid syntax/features newer than that (e.g. no typed properties, no arrow functions, no union types).

## Architecture

### `Dates` (src/dates.php) — the engine

All date arithmetic is implemented here using **integer-encoded dates**, not PHP's `DateTime`/timestamp math, to stay correct and fast across the full day range the library targets:

- `_ToInt($date)` / `_ToString($int_date)` / `_ToAr($date)` convert between the ISO string form and an internal integer encoding (`year*10000 + month*100 + day`), which makes comparison a plain integer comparison.
- `_AddDays($int_date, $days)` is the lowest-level day-arithmetic primitive: it walks day-by-day (incrementing/decrementing), using `checkdate()` to roll over month/year boundaries correctly, including leap years. It explicitly rejects results outside year `0001`-`9999` (the range `CheckDate()`'s regex accepts) and returns `false` rather than letting the year silently overflow/underflow — `_ToString()` also zero-pads the year to 4 digits for the same reason. `Dates::AddDays()` wraps `_AddDays()` with input validation; its own result check must test `$int_date===false` specifically, not `is_int()`/`is_float()` — `_AddDays()`'s success return goes through `floor()`, so it's actually a `float`, and a type check gets this wrong silently.
- `AddMonths()` / `AddYears()` do *not* go through `_AddDays()` — they compute the target year/month directly via `_ToAr()` and reassemble with `MakeDate()`, falling back to the last valid day of the target month when the original day doesn't exist there (e.g. Jan 31 + 1 month → Feb 28/29, using a cascading `||` fallback trying day, day-1, day-2, day-3).
- `CountDays()` prefers PHP's built-in `DateTime::diff()` when available (`class_exists("DateTime")`) for performance, falling back to a manual day-by-day loop via `_AddDays()` only if `DateTime` is unavailable. `GetDifference()` is built on top of `CountDays()` but adjusts the off-by-one so that identical dates yield `0` instead of `1` (`CountDays` treats identical dates as a 1-day span; `GetDifference` is a true delta).
- `CheckDate()` is the single source of truth for date validity (regex-anchored `YYYY-MM-DD` + `checkdate()`) and is called defensively at the top of nearly every other method — invalid input generally produces `false`/`null` rather than throwing.
- Comments and internal variable names in this file are a mix of Czech and English (this is a Czech-originated library) — don't be surprised by non-English comments when reading `dates.php`; the public API itself is all English.

### `Date` (src/date.php) — the object wrapper

Wraps a single `$_Date` ISO string and delegates all real arithmetic to the static `Dates` methods. Key conventions to preserve when extending this class:

- **Mutating vs. copying method pairs**: `addX()`/`remX()` mutate the instance in place; `plusX()`/`minusX()` return a new `Date` instance (via `copy()`) leaving the original untouched. Every new unit of time arithmetic added to this class should follow this same pairing (see `addDays`/`plusDays`/`minusDays` as the template), plus `nextX`/`prevX` aliases where it reads naturally (e.g. `nextDay()`/`prevDay()`).
- **Construction**: prefer `Date::ByDate()` over `new Date()` directly — the constructor silently nulls out the internal date on invalid input (so the object exists but is "empty"), whereas `ByDate()` returns `null` for invalid/unparseable input, which is usually what calling code actually wants to check.
- **Week-day navigation** (`getNextMonday()`, `getCurrentWeekFriday()`, `getPrevWeekSunday()`, etc.) is implemented through three private helpers at the bottom of the class — `_getNextDay()`, `_getCurrentWeekDay()`, `_getNextWeekDay()`/`_getPrevWeekDay()` — all keyed by ISO weekday number (1=Monday .. 7=Sunday). The large block of `getNextX()`/`getCurrentWeekX()`/`getNextWeekX()`/`getPrevWeekX()` methods per weekday are thin wrappers around these three; add new weekday-based accessors the same way rather than writing new day-walking logic.
- `compare()`/`isOlderThan()`/`isNewerThan()`/`isTheSame()` and friends all funnel through `Dates::Compare()`; `daysFrom()`/`daysFromToday()` funnel through `Dates::GetDifference()`. Both `Dates::Compare()` and `Dates::GetDifference()` use `false` (not an exception) as their invalid-input sentinel, so `_toString($date)`/`daysFrom($date)` must tolerate `$date` being `null` or any non-`Date` value (e.g. the `null` that `Date::ByDate()` returns on bad input) without calling `->getDate()` on it — and `isTheSame()` must compare the result with `===0`, not `==0`, since `false==0` is `true` in PHP.
- **Invalid-date formatting asymmetry (by design)**: `toString()` always returns a `string` (`""` for an invalid date) because `__toString()` can't return `null`; `format()`, `toGmdate()` and `getId()` return `null` instead. None of them fall back to `date($format, null)`/`gmdate($format, null)`, which PHP silently interprets as "now" — `getUnixTimestamp()` is checked for `null` first in all four.

### Testing conventions (`test/`)

Tests use `atk14/tester` (a PHPUnit-version-compatibility wrapper — see `vendor/atk14/tester/CLAUDE.md` for how its runner works internally). Conventions specific to this repo:

- `test/initialize.php` is loaded before every test run; it requires the autoloader and sets the timezone to `Europe/Prague` (`date_default_timezone_set`). Tests that assert on exact Unix timestamps (e.g. `tc_date.php`'s `getUnixTimestamp()` assertions) are timezone-dependent and rely on this being set.
- Test case files are named `tc_date.php` / `tc_dates.php` and classes `TcDate extends TcBase` / `TcDates extends TcBase` — one test case file per `src/` file, mirroring the name.
- Assertions lean on concrete example dates (e.g. `"2008-04-21"` as a known Monday) rather than computing expected values dynamically — follow this pattern when adding test cases so results stay human-verifiable without reimplementing the logic under test.
