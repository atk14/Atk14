Dates
=====

[![Tests](https://github.com/atk14/Dates/actions/workflows/tests.yml/badge.svg)](https://github.com/atk14/Dates/actions/workflows/tests.yml)

A small, dependency-free PHP library for date manipulation. Dates are plain
calendar days (no time component) represented internally as ISO strings
(`YYYY-mm-dd`), with a `Date` object wrapper for a fluent, chainable API.

Installation
------------

    composer require atk14/dates

Quick start
-----------

```php
$d = Date::ByDate("2008-01-01"); // returns null on an invalid date, instead of a broken object

$d->toString();        // "2008-01-01"
$d->toString("j.n.Y"); // "1.1.2008"
$d->isTuesday();       // true
```

Creating dates:

```php
$today     = Date::Today();
$yesterday = Date::Yesterday();
$tomorrow  = Date::Tomorrow();
$min       = Date::MinDate(); // 0001-01-01, the smallest date the library can work with
$max       = Date::MaxDate(); // 9999-12-31, the largest date the library can work with

$d = Date::ByDate("2008-01-01");                                // from an ISO string
$d = Date::ByDate("2008-01-01 12:30:00");                       // time is cut off
$d = Date::ByDate(["year" => 2008, "month" => 1, "day" => 1]);   // from an array
```

Arithmetic — `addX()`/`remX()` mutate the instance, `plusX()`/`minusX()` return a new one:

```php
$d = Date::ByDate("2008-01-01");

$d->addDay();      // $d is now 2008-01-02
$d->addDays(10);
$d->remMonth();
$d->addYears(-2);

$next_week = $d->plusWeek();   // $d stays untouched, $next_week is a new Date
$next_month = $d->plusMonth();
```

Comparisons:

```php
$d1 = Date::Today();
$d2 = Date::Tomorrow();

$d1->isOlderThan($d2);       // true
$d1->isNewerThan($d2);       // false
$d1->isTheSame($d2);         // false
$d1->compare($d2);           // -1 (0 if equal, 1 if $d1 is newer)
$d1->daysFrom($d2);          // -1
```

Weekdays and calendar navigation:

```php
$d->isWeekend();              // true on Sat/Sun
$d->isMonday();               // isTuesday(), isWednesday(), ...
$d->getIsoWeekDay();          // 1 (Monday) .. 7 (Sunday)

$d->getNextFriday();          // closest Friday after $d
$d->getCurrentWeekMonday();   // Monday of the same week as $d
$d->getNextWeekMonday();      // Monday of next week
$d->getPrevWeekFriday();      // Friday of previous week

$d->getMonthFirstDay();       // first day of $d's month
$d->getMonthLastDay();        // last day of $d's month
```

The static `Dates` class offers the same logic as plain functions over ISO
date strings, without needing a `Date` object:

```php
Dates::CheckDate("2004-01-01");            // true
Dates::AddDays("2004-01-01", 10);          // "2004-01-11"
Dates::AddMonths("2008-01-31", 1);         // "2008-02-29" (falls back to the month's last day)
Dates::CountDays("2004-01-31", "2004-02-10"); // 11
Dates::CountYears("1977-07-25", "2007-10-23"); // 30.246575342466
Dates::Compare("2008-01-01", "2008-01-02");    // -1
```

Invalid input
-------------

The library favors returning `false`/`null`/`""` over throwing, and never
silently substitutes today's date for an invalid one:

* `Date::ByDate()` and `Dates::` methods return `null`/`false` on invalid or
  out-of-range input (years outside `0001`-`9999` are out of range —
  `Date::MinDate()`/`Date::MaxDate()` and `Dates::MinDate()`/`Dates::MaxDate()`
  expose these two edges directly).
* `Date::toString()` always returns a string, `""` for an invalid date;
  `Date::format()`, `getId()` and `toGmdate()` return `null` instead.
* Comparing or diffing against an invalid/`null` date (e.g. the `null`
  returned by `Date::ByDate()`) returns `false` rather than raising an error.

Testing
-------

Install required dependencies for development:

    composer update --dev

Run tests:

    cd test
    ../vendor/bin/run_unit_tests

Changelog
---------

See [CHANGELOG.md](CHANGELOG.md).

License
-------

Dates is free software distributed [under the terms of the MIT license](http://www.opensource.org/licenses/mit-license)

[//]: # ( vim: set ts=2 et: )
