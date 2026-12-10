# W6D5 – 3-Minute Project Demonstration Script & Recording Guide

> **Recording Status:** `PENDING USER RECORDING` — Follow this script and checklist using OBS Studio or Windows Screen Recording. Do not publish or upload without mentor/user review.

---

## 1. Screen-Recording Sequence & Exact Tabs to Prepare

Before pressing **Record**, open these tabs/windows in order:
1. **Browser Tab 1**: Live Render production URL `https://espocrm-iranna.onrender.com/` (already signed in as `admin`, starting on Home Dashboard)
2. **Browser Tab 2**: Render Dashboard (`https://dashboard.render.com`) showing `espocrm-iranna` **`Live`**
3. **VS Code**: Repository `C:\Users\VERSH\OneDrive\Desktop\Cynaris Solutions\espocrm` showing `README.md` / `CHANGELOG.md` and terminal ready with `php vendor/bin/phpunit tests/unit/Espo/Custom`

---

## 2. Complete 180-Second Narration Script & Actions

### `00:00 – 00:20` | Project Introduction (Show Title / Live Homepage)
- **Screen**: Live browser on `https://espocrm-iranna.onrender.com/` login / Home Dashboard.
- **Narration**:  
  > "Hello! I am Iranna Kumbar, a Full Stack Development Intern at Cynaris Solutions. Over Weeks 5 and 6, I customized and deployed an open-source fork of EspoCRM 10.1.5 — adding AI summarization, Smart Lead Reminders with automated follow-up timing, PostgreSQL query optimizations, and a containerized cloud deployment on Render with Neon PostgreSQL."

### `00:20 – 00:50` | Application Overview & Architecture (Show VS Code `README.md` Architecture Diagram & `custom/` tree)
- **Screen**: Switch briefly to VS Code showing `README.md` architecture section and file explorer (`custom/Espo/Custom/` and `client/custom/src/`), then back to EspoCRM Dashboard.
- **Narration**:  
  > "Instead of modifying core EspoCRM files, all customizations live inside EspoCRM's native extension directories: `custom/Espo/Custom` for PHP REST endpoints, service classes, scheduled jobs, and JSON entity metadata; and `client/custom/src` for Backbone AMD frontend views. Every server-side integration reads secrets such as the Groq API key strictly from backend environment variables, keeping credentials hidden from the browser."

### `00:50 – 01:40` | Major Week 5 & Week 6 Features (Activity Dashboard + Groq AI Summarizer + REST API)
- **Screen**:
  1. Show the **Activity Dashboard Dashlet** on the EspoCRM Home Dashboard (`00:50–01:05`).
  2. Open a **Lead** record (`Iranna Kumbar`), click **AI Summarize** to open the Groq AI Summarizer modal (`01:05–01:25`).
  3. Show `week6/day4/API-TESTING.md` or run `.\week6\day4\scripts\test-api.ps1` output (`01:25–01:40`).
- **Narration**:  
  > "In Week 5, I built the Activity Dashboard dashlet backed by `GetActivityDashboard`, and integrated Groq AI summarization via `POST /api/v1/AiSummarizer/summarize` so sales reps can summarize a Lead's interaction history in one click. I also verified EspoCRM's `/api/v1/` REST API using a least-privilege API key (`w6d4_api_reader`) — confirming `200 OK` on Leads, Accounts, and Opportunities while blocking unauthorized writes with `403 Forbidden`."

### `01:40 – 02:20` | Smart Reminders Functionality (`#SmartReminders`, AI Timing & Preferences)
- **Screen**:
  1. Open `#SmartReminders` in the CRM navbar showing KPI summary cards (Total, Pending, Completed, Overdue) (`01:40–01:55`).
  2. Filter rows, show Snooze / Mark Completed / Refresh actions, and open the Lead **Smart Reminder** panel (`01:55–02:10`).
  3. Open **Reminder Settings** tab (`Inactivity Threshold`, `Preferred Time`, `Email/In-App Notifications`, `AI-Suggested Follow-Up Timing`) (`02:10–02:20`).
- **Narration**:  
  > "In Week 6 Days 1 and 2, I built Smart Lead Reminders: a scheduled cron job `ProcessSmartLeadReminders` detects inactive Leads across calls, meetings, emails, tasks, and notes, and uses Groq to suggest optimal follow-up timing. On the `#SmartReminders` dashboard, users view KPI counts, snooze or complete reminders, and persist per-user timezone and notification preferences in EspoCRM."

### `02:20 – 02:45` | Technical Implementation, Debug Sprint & Testing (`CHANGELOG.md` + Terminal PHPUnit/PHPStan + Render)
- **Screen**: Show `CHANGELOG.md` (`W6D3` `EXPLAIN` table) → run/show terminal `phpunit` (`83 tests, 437 assertions`) and `phpstan` (`0 errors`) → show Render `espocrm-iranna` Live tab.
- **Narration**:  
  > "During the Week 6 Day 3 debug sprint, I fixed a state bug where snoozing a Lead blocked future reminder emails, eliminated duplicate frontend API calls, replaced an `O(7N)` query loop with a single SQL `UNION ALL` batch query cutting dashboard load time from 11.4 seconds to 6.2 seconds, and added three composite PostgreSQL indexes verified via `EXPLAIN ANALYZE`. Automated tests pass with 83 custom PHPUnit tests, 21 core API tests, and PHPStan level 8 at zero errors, running live on Render."

### `02:45 – 03:00` | Conclusion & Future Improvements
- **Screen**: Back to live Render EspoCRM homepage + GitHub repo `feat/w6d5-3m-iranna` PR view.
- **Narration**:  
  > "Next improvements include adding external object storage for uploaded attachments and a dedicated background cron container in production. Everything is documented, tested, and ready on GitHub. Thank you for watching!"

---

## 3. Recording Checklist (OBS Studio or Windows)

### Option A: OBS Studio
- [ ] Set Base & Output Canvas to `1920x1080` at `30 FPS`.
- [ ] Add **Display Capture** (or **Window Capture**) + **Audio Input Capture** (microphone check: clear voice, no background hum).
- [ ] Close unrelated tabs/notifications (`Do Not Disturb` ON in Windows).
- [ ] Record one uninterrupted run targeting **2:45 – 3:00** total length.
- [ ] Review playback (`MP4` / `MKV` -> remux to `MP4`) to verify audio and legible text.

### Option B: Built-in Windows Recording (`Win + Alt + R` / Snipping Tool Video)
- [ ] Open Snipping Tool (`Win + Shift + S` → Video icon) or Xbox Game Bar (`Win + G`) on full screen.
- [ ] Enable microphone before starting recording.
- [ ] Keep pace steady along the timestamps above (`180 seconds` max).
- [ ] Upload only after reviewing (e.g., Unlisted YouTube or Google Drive) and add the verified link to the W6D5 PR description.
