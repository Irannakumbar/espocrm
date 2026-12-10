# W6D5 – Verification Evidence & Screenshots Index

## 1. Automated & Production Verification Output
See [verification-output.txt](./verification-output.txt) for exact captured outputs from:
- Live HTTPS checks against `https://espocrm-iranna.onrender.com/` (Homepage `HTTP 200`, `/api/v1/Settings` `HTTP 200`, `/api/v1/I18n?default=true` `HTTP 200`, `/api/v1/App/user` `HTTP 401`, and custom JS modules `HTTP 200`).
- `php vendor/bin/phpunit tests/unit/Espo/Custom`
- `php vendor/bin/phpunit tests/unit/Espo/Core/Api`
- `php vendor/bin/phpstan analyse custom/Espo/Custom/Api custom/Espo/Custom/Jobs custom/Espo/Custom/Tools/SmartReminder custom/Espo/Custom/Tools/AiSummarizer`

---

## 2. Existing Real Application Screenshots in Repository

| Feature / Milestone | Screenshot Path |
|---|---|
| Core Entities (`W5D1`) | [Lead.png](../../../week5/day1/screenshots/Lead.png), [accounts.png](../../../week5/day1/screenshots/accounts.png), [contacts.png](../../../week5/day1/screenshots/contacts.png), [opportunity.png](../../../week5/day1/screenshots/opportunity.png) |
| REST API (`W5D2`) | [lead-api.png](../../../week5/day2/screenshots/lead-api.png), [account-api.png](../../../week5/day2/screenshots/account-api.png), [opportunity-api.png](../../../week5/day2/screenshots/opportunity-api.png) |
| CRM Workflow (`W5D3`) | [Leads.png](../../../week5/day3/screenshots/Leads.png), [Accounts.png](../../../week5/day3/screenshots/Accounts.png), [Opportunities.png](../../../week5/day3/screenshots/Opportunities.png), [Tasks.png](../../../week5/day3/screenshots/Tasks.png) |
| Groq AI Summarizer (`W5D5`) | [01-ai-summarizer.png](../../../week5/day5/screenshots/01-ai-summarizer.png) |
| Smart Reminders Panel & Cron (`W6D1`) | [smart-reminder-panel.png](../../../week6/day1/screenshots/smart-reminder-panel.png), [ai-suggested.png](../../../week6/day1/screenshots/ai-suggested.png), [Scheduled-job-config.png](../../../week6/day1/screenshots/Scheduled-job-config.png), [phpunit-test-output.png](../../../week6/day1/screenshots/phpunit-test-output.png) |
| Smart Reminders Dashboard & Settings (`W6D2`) | [reminder-dashboard.png](../../../week6/day2/screenshots/reminder-dashboard.png), [reminder-settings.png](../../../week6/day2/screenshots/reminder-settings.png) |

---

## 3. Manual Screenshots Pending User Capture (`docs/w6d5/evidence/`)
Capture these screens in Chrome and save into `docs/w6d5/evidence/`:
1. `01-render-homepage-login.png` — `https://espocrm-iranna.onrender.com/` login page over HTTPS.
2. `02-render-dashboard-logged-in.png` — EspoCRM Home Dashboard logged in as `admin` on Render (with DevTools Console showing 0 critical errors).
3. `03-render-smart-reminders.png` — `#SmartReminders` Dashboard & Settings on live Render URL.
4. `04-render-service-live.png` — Render Dashboard showing `espocrm-iranna` status **`Live`**.
