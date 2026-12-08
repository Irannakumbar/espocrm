# Week 6 Day 3 – Debug Sprint Evidence

See [CHANGELOG.md](../../CHANGELOG.md) for the complete W6D3 Debug Sprint report (issues, root causes, fixes, `EXPLAIN` findings, before/after timings, and test outcomes) and [CIA_Review_Log.txt](./CIA_Review_Log.txt) for AI review interactions.

## Screenshots Checklist (`week6/day3/screenshots/`)
Capture into `week6/day3/screenshots/` once Apache is started (`Start-Process "C:\Apache24\bin\httpd.exe" -WindowStyle Hidden`):
1. `01-smart-reminders-network.png` — Chrome DevTools Network tab on `#SmartReminders` showing single `SmartReminder/dashboard` call (no duplicate `SmartReminder/preferences` call) and instant client filtering.
2. `02-explain-before-after.png` — Terminal output showing PostgreSQL `EXPLAIN (ANALYZE, BUFFERS)` index plans & before/after timing comparison.
3. `03-phpunit-phpstan-pass.png` — Terminal output showing `php vendor/bin/phpunit tests/unit/Espo/Custom` (`83 tests, 437 assertions`) and `php vendor/bin/phpstan analyse` (`[OK] No errors`).
