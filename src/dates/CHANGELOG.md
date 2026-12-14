# Change Log
All notable changes to this project will be documented in this file.

[1.1.0] 2026-12-14
------------------

* acdfcf0 - Add Dates::MinDate()/MaxDate() and Date::MinDate()/MaxDate()

[1.0.2] 2026-12-14
------------------

* 077af98 - Date::compare()/daysFrom() no longer crash on invalid or null input
* c169c2d - Date::format()/toGmdate()/getId() return null on invalid date instead of silently formatting as today
* d87f613 - Dates::CountYears() no longer emits a PHP warning on every call, add tests
* 19bd6f0 - Fix silent year corruption in Dates::AddDays() beyond the 0001-9999 range, add tests

[1.0.1] 2023-10-11
------------------

* 0cc8c99 - Project is compatible with PHP>=5.6.0
* 6a0703a - Date::getUnixTimestamp() returns null if the date is also null

[1.0] 2019-07-12
----------------

First official release extracted from the ATK14 Framework
