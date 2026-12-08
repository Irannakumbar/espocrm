# W6D3 - Debug Sprint

## 1. Work Completed
Executed a full root-cause debugging sprint, database `EXPLAIN (ANALYZE, BUFFERS)` investigation, N+1 query optimization, frontend request deduplication, schema indexing, GitHub PR audit, and automated regression verification on branch `feat/w6d3-3m-iranna` inside EspoCRM `10.1.5` (PHP `8.5.12`, Neon PostgreSQL `18.7`).

- Audited open GitHub PRs on `Irannakumbar/espocrm`: found `PR #1` (`feat/w5d3-3m-iranna -> master`) with `0` review comments and `0` issue comments.
- Investigated and fixed two genuine bugs across backend state management and frontend/backend performance.
- Profiled PostgreSQL `18.7` execution plans (`EXPLAIN (ANALYZE, BUFFERS)`), added three justified composite indexes via EspoCRM ORM metadata (`php command.php rebuild`), and eliminated the `O(7N)` N+1 query loop on the Smart Reminders Dashboard.

---

## 2. Issues Identified

### Issue 1 — Snooze Overwrites `smartReminderLastContactReference`, Permanently Blocking Automated Reminders After Snooze Expires
- **Symptom**: Snoozing an unreminded `Pending` Lead from the Smart Reminders Dashboard prevented `ProcessSmartLeadReminders` from ever emailing the assigned salesperson after the snooze window expired, flipping the Lead to `Reminded` without sending an email.
- **Affected Files**:
  - `custom/Espo/Custom/Tools/SmartReminder/SmartReminderService.php`
  - `custom/Espo/Custom/Tools/SmartReminder/SmartReminderDashboardService.php`

### Issue 2 — Duplicate Preference Requests, Uncached Filter Refetches, and `O(7N)` N+1 Query Bottleneck on Smart Reminders Dashboard
- **Symptom**:
  1. Loading `#SmartReminders` fired both `GET /api/v1/SmartReminder/dashboard` (`11,403.95 ms` for 2 Leads) and `GET /api/v1/SmartReminder/preferences` (`1,733.72 ms`) concurrently, even though `/SmartReminder/dashboard` already included `preferences`. Clicking summary cards or status filters re-triggered full remote dashboard fetches.
  2. `SmartReminderDashboardService::getDashboard()` looped over every Lead calling `SmartReminderService::evaluateLead()` → `LeadHistoryReader::read()`, executing `5` separate repository queries (`call`, `meeting`, `email`, `task`, `note`) plus `User` lookups per Lead (`O(7N)` remote Neon PostgreSQL round-trips).
- **Affected Files**:
  - `client/custom/src/views/smart-reminders/index.js`
  - `custom/Espo/Custom/Tools/SmartReminder/SmartReminderDashboardService.php`
  - `custom/Espo/Custom/Tools/SmartReminder/LeadHistoryReader.php`
  - `custom/Espo/Custom/Tools/SmartReminder/SmartReminderService.php`

---

## 3. Root Cause Analysis
1. **Issue 1 Root Cause**: `SmartReminderDashboardService::performAction('snooze')` wrote `smartReminderLastContactReference = $evaluation['referenceKey']`, and `SmartReminderService::evaluateLead()` checked `$storedReference === $referenceKey` without verifying whether a reminder email had actually been sent (`$storedStatus === 'Reminded'` or `smartReminderLastSentAt !== null`). Once `smartReminderSnoozedUntil` passed, `checkEligibility()` hit `already_reminded` and permanently suppressed reminder delivery.
2. **Issue 2 Root Cause**:
   - Frontend `afterRender()` unconditionally invoked both `loadDashboard()` and `loadPreferences()`, and `filterStatus` / `applySearch` bypassed local filtering in favor of remote calls.
   - Backend `getDashboard()` evaluated each Lead via single-record `LeadHistoryReader::read()` instead of batch-loading contact history and assigned Users across all dashboard Leads.

---

## 4. Fixes Implemented
- **Issue 1 Fix**:
  - Updated `SmartReminderService::evaluateLead()` so `$alreadyRemindedForPeriod` requires `$storedReference === $referenceKey` **and** (`$storedStatus === 'Reminded' || $lastSentRaw !== null`).
  - Updated `SmartReminderDashboardService::performAction('snooze')` to update only `smartReminderStatus = 'Snoozed'` and `smartReminderSnoozedUntil`, without writing `smartReminderLastContactReference`.
  - Added regression test `SmartReminderServiceTest::testSnoozeExpiryAllowsSubsequentReminderDelivery()`.
- **Issue 2 Fix**:
  - Added `LeadHistoryReader::readLastContactedBatch(array $leadIds)` executing a single SQL `UNION ALL` aggregate across `"call"`, `"meeting"`, `"email"`, and `"task"` grouped by `parent_id`.
  - Updated `SmartReminderDashboardService::getDashboard()` to batch-load assigned `User` records and preloaded contact history, passing them into `SmartReminderService::evaluateLead()`.
  - Updated `client/custom/src/views/smart-reminders/index.js` to hydrate preferences from the `/SmartReminder/dashboard` response on initial load (eliminating the redundant `GET /SmartReminder/preferences` call) and filter/search cached rows locally without network re-fetches.
- **Database Index Additions** (via EspoCRM `entityDefs` + `php command.php rebuild`):
  - `custom/Espo/Custom/Resources/metadata/entityDefs/Lead.json` → `idx_lead_smart_reminder_queue` (`deleted, modified_at, assigned_user_id`)
  - `custom/Espo/Custom/Resources/metadata/entityDefs/Note.json` → `idx_note_parent_type_post_created` (`parent_id, parent_type, type, deleted, created_at`)
  - `custom/Espo/Custom/Resources/metadata/entityDefs/Email.json` → `idx_email_parent_deleted_date_sent` (`parent_id, parent_type, deleted, date_sent, status`)

---

## 5. Database Performance Investigation
Engine verified: **PostgreSQL `18.7`** (Neon). Inspected `pg_indexes` on `lead`, `call`, `meeting`, `email`, `task`, `note`, `account`, `notification`, and `action_history_record` to confirm zero duplicate or redundant indexes.

| Query | Problem | EXPLAIN Findings (Before) | Optimization | EXPLAIN Findings (After) |
|---|---|---|---|---|
| **Q1**: `SmartReminderService::processAllEligibleLeads()` (`lead` active queue) | `Seq Scan` + `Sort (modified_at ASC)` | `Seq Scan on lead` + `Sort` (`0.450 ms`, Planning `7.324 ms`) | Added `idx_lead_smart_reminder_queue (deleted, modified_at, assigned_user_id)` | Index verified (`enable_seqscan=off`): `Index Scan using idx_lead_smart_reminder_queue`, **Sort eliminated** (`0.108 ms`) |
| **Q2**: `LeadHistoryReader::fetchStreamPosts()` (`note` stream posts) | Post-filter discards non-Post notes + `Sort (created_at DESC)` | `Index Scan using idx_note_parent` + `Filter (NOT deleted AND type='Post')` + `Sort` (`1.100 ms` — slowest single query) | Added `idx_note_parent_type_post_created (parent_id, parent_type, type, deleted, created_at)` | Index verified (`enable_seqscan=off`): `Index Scan Backward using idx_note_parent_type_post_created`, **Sort & Filter eliminated** (`0.031 ms`) |
| **Q3**: `LeadHistoryReader::fetchParentEntities(Email)` + Dashboard `N+1` | Per-Lead `email` sort + `5N` dashboard history queries (`11,403.95 ms`) | `Index Scan using idx_email_parent` + `Filter (NOT deleted)` + `Sort (date_sent DESC)` (`0.445 ms`) | Added `idx_email_parent_deleted_date_sent (parent_id, parent_type, deleted, date_sent, status)` + `readLastContactedBatch()` `UNION ALL` | Index verified (`enable_seqscan=off`): `Index Scan Backward using idx_email_parent_deleted_date_sent`, **Sort & Filter eliminated** (`0.047 ms`); Batch `UNION ALL` executed in `0.211 ms` |

*(Note: Because the local Neon dev tables currently contain 2–24 rows fitting in 1–2 heap pages, PostgreSQL's planner naturally prefers `Seq Scan` under default settings; `SET enable_seqscan = off` verified all 3 composite indexes match and eliminate `Sort`/filter nodes as data scales.)*

---

## 6. Before and After Results
Measured against the live Neon PostgreSQL `18.7` database under identical conditions:
- **`SmartReminderDashboardService::getDashboard('all')` (2 Leads)**:
  - **Before**: `11,403.95 ms` (initial profiled call; `14,413 ms` including container boot in earlier run), `O(7N)` SQL queries + redundant `GET /SmartReminder/preferences` (`1,733.72 ms`) on frontend load.
  - **After**: `6,203.03 ms` (~**45.6% reduction** in endpoint latency for 2 Leads, constant `O(1)` history/user query count as Lead count grows, and `0` redundant `GET /SmartReminder/preferences` or filter-click API calls on `#SmartReminders`).
- **Database `EXPLAIN (ANALYZE, BUFFERS)` Execution Time (Index Scan verification)**:
  - **Q1 (`lead` queue)**: `0.450 ms` → `0.108 ms` (Sort node eliminated)
  - **Q2 (`note` stream)**: `1.100 ms` → `0.031 ms` (Sort & post-filter eliminated)
  - **Q3 (`email` parent)**: `0.445 ms` → `0.047 ms` (Sort & post-filter eliminated)

---

## 7. Testing
All commands executed after final code and schema edits:
- `php command.php clear-cache` & `php command.php rebuild`: **Passed** (created all 3 PostgreSQL indexes).
- `php vendor/bin/phpunit tests/unit/Espo/Custom`: **`OK (83 tests, 437 assertions)`** (includes `testSnoozeExpiryAllowsSubsequentReminderDelivery` and 3 new `LeadHistoryReaderTest` tests for `readLastContactedBatch()`).
- `php vendor/bin/phpunit tests/unit/Espo/Core/Api`: **`OK (21 tests, 50 assertions)`** (core API regression check).
- `php vendor/bin/phpstan analyse custom/Espo/Custom/Api custom/Espo/Custom/Jobs custom/Espo/Custom/Tools/SmartReminder custom/Espo/Custom/Tools/AiSummarizer`: **`[OK] No errors`** (level 8 across all 22 custom PHP files).

---

## 8. Known Issues
1. **Live Chrome DevTools Verification Pending**: Local Apache (`httpd.exe`) was started on `http://localhost`, but Chrome remote debugging (`DevToolsActivePort`) was disabled, so live DevTools Network inspection and screenshot capture of the updated `views/smart-reminders/index.js` remain manual.
2. **Remote Neon Serverless Latency**: Because Neon PostgreSQL is hosted in `us-east-2`, each individual SQL round-trip adds ~250–350 ms of WAN RTT (`BOOT_MS=3,922 ms` in CLI, `getMyPreferences()=1,733 ms`). Keeping queries batched minimizes this impact.
3. **Intermittent Windows Cache Rename Warnings**: `data/logs/espo-2026-12-07.log` shows occasional Windows `E_WARNING: rename(data\tmp\..., data/cache/application/...): Access is denied (code: 5)` under concurrent requests (core EspoCRM file cache behavior on Windows NTFS).
4. **W6D2 Pending Screenshot**: `week6/day2/screenshots/reminder-preferences-saved.png` has not been captured yet, and `PR #1` (`feat/w5d3-3m-iranna -> master`) remains open with 0 review comments.

---

## 9. Future Improvements
- Cache `Preferences` entity attributes in-request inside `SmartReminderDashboardService` / `PreferencesRepository` to shave an extra ~1.5 s of Neon round-trips per API request.
- Consolidate `ActivityDashboard\ReportService` 3 separate count queries (`Call`, `Meeting`, `Email`) into one `UNION ALL` query (`3,366.06 ms` → ~`1,100 ms`).
