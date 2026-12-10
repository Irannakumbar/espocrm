# EspoCRM Enterprise Customization & Production Deployment

[![PHPStan level 8](https://img.shields.io/badge/PHPStan-level%208-brightgreen)](#15-testing-and-verification)
[![License: AGPL v3](https://img.shields.io/badge/License-GNU%20AGPLv3-blue.svg)](./LICENSE.txt)

## 1. Project Title and Overview

**EspoCRM 10.1.5 — Cynaris Solutions Full Stack Development Internship Fork**

This repository is an extended fork of [EspoCRM](https://www.espocrm.com) (`10.1.5`), an open-source PHP/JavaScript CRM platform. Over Weeks 5 and 6 of the Cynaris Solutions 3-month Full Stack Development Internship, the fork was extended with an **Activity Summary Dashboard Dashlet**, **Groq AI Record Summarizer**, **Smart Lead Reminders** (automation rules, scheduled job, AI-suggested follow-up timing, CRM dashboard SPA, and user preference settings), **PostgreSQL query & N+1 optimizations**, and a **containerized cloud deployment** on Render + Neon PostgreSQL.

- **Live Production URL**: https://espocrm-iranna.onrender.com/ *(verified HTTP `200` on `/`, `/api/v1/Settings`, `/api/v1/I18n?default=true`, and custom JS bundles; login/interactive dashboard actions should be verified in Chrome as `admin`)*
- **GitHub Fork**: https://github.com/Irannakumbar/espocrm
- **Upstream Source**: https://github.com/espocrm/espocrm

---

## 2. Project Objectives

1. Configure and understand enterprise EspoCRM architecture, Entity Manager, Roles/RBAC, Workflows, and Scheduled Jobs.
2. Design and test REST API integrations (`/api/v1/`) with least-privilege `X-Api-Key` authentication.
3. Build custom full-stack CRM extensions following EspoCRM's native AMD/Backbone frontend and PHP DI service architecture without modifying core files unnecessarily.
4. Integrate Groq LLM inference safely on the server side (`GROQ_API_KEY` never exposed to browser clients).
5. Profile database bottlenecks (`EXPLAIN (ANALYZE, BUFFERS)`), fix genuine state bugs, eliminate `N+1` queries, and add composite schema indexes.
6. Containerize the fork using official EspoCRM Docker guidelines and deploy to a public HTTPS URL with automated regression tests and technical documentation.

---

## 3. Features Implemented

### A. Activity Dashboard Dashlet (`W5D4`)
- Custom EspoCRM home dashlet ([activity-dashboard.js](client/custom/src/views/dashlets/activity-dashboard.js)) powered by [ReportService.php](custom/Espo/Custom/Tools/ActivityDashboard/ReportService.php) and `GET /api/v1/ActivityDashboard` ([GetActivityDashboard.php](custom/Espo/Custom/Api/GetActivityDashboard.php)).
- Displays aggregated Calls, Meetings, and Emails metrics cleanly using native EspoCRM dashlet metadata ([ActivityDashboard.json](custom/Espo/Custom/Resources/metadata/dashlets/ActivityDashboard.json)).

### B. Groq AI Summarizer (`W5D5`)
- Server-side Groq chat-completions client ([GroqClient.php](custom/Espo/Custom/Tools/AiSummarizer/GroqClient.php), [GroqConfig.php](custom/Espo/Custom/Tools/AiSummarizer/GroqConfig.php), [SummarizationService.php](custom/Espo/Custom/Tools/AiSummarizer/SummarizationService.php)) exposed via `POST /api/v1/AiSummarizer/summarize` ([PostAiSummarize.php](custom/Espo/Custom/Api/PostAiSummarize.php)).
- Frontend modal & record action handler ([ai-summarizer.js](client/custom/src/handlers/ai-summarizer.js), [views/modals/ai-summarizer.js](client/custom/src/views/modals/ai-summarizer.js)) allowing users to generate AI summaries on Leads/CRM records while keeping API credentials strictly server-side.

### C. Smart Lead Reminders — Automation + AI Timing + Dashboard UI (`W6D1`–`W6D3`)
- **Automated Reminder Engine**: [SmartReminderService.php](custom/Espo/Custom/Tools/SmartReminder/SmartReminderService.php) evaluates Lead inactivity using [LeadHistoryReader.php](custom/Espo/Custom/Tools/SmartReminder/LeadHistoryReader.php) across Calls, Meetings, Emails, Tasks, and Stream Notes, dispatched via [ProcessSmartLeadReminders.php](custom/Espo/Custom/Jobs/ProcessSmartLeadReminders.php) and [EspoReminderEmailDispatcher.php](custom/Espo/Custom/Tools/SmartReminder/EspoReminderEmailDispatcher.php).
- **AI-Suggested Follow-Up Timing**: [FollowUpRecommendationService.php](custom/Espo/Custom/Tools/SmartReminder/FollowUpRecommendationService.php) uses lead interaction history and Groq AI to recommend optimal follow-up times (`POST /api/v1/SmartReminder/suggestTiming`).
- **Smart Reminders Dashboard SPA & Preferences**: Dedicated CRM route `#SmartReminders` ([controllers/smart-reminders.js](client/custom/src/controllers/smart-reminders.js), [views/smart-reminders/index.js](client/custom/src/views/smart-reminders/index.js)) + Lead detail panel ([smart-reminder.js](client/custom/src/views/lead/record/panels/smart-reminder.js)) with KPI summary cards, filterable Lead table, Mark Completed / Snooze / Refresh actions, and per-user preferences (`Preferences` entity extensions + timezone-aware scheduling).
- **W6D3 Bug Fixes & Performance Optimizations**:
  - Fixed snooze overwriting `smartReminderLastContactReference`, which previously blocked reminders after snooze expiry.
  - Replaced `O(7N)` per-Lead dashboard queries with `LeadHistoryReader::readLastContactedBatch()` (`UNION ALL` SQL) and batch `User` loading (`11,403.95 ms` → `6,203.03 ms` for 2 Leads against remote Neon PostgreSQL), plus eliminated duplicate frontend `GET /SmartReminder/preferences` calls (`1,733.72 ms`).
  - Added 3 composite indexes via EspoCRM ORM metadata (`idx_lead_smart_reminder_queue`, `idx_note_parent_type_post_created`, `idx_email_parent_deleted_date_sent`).

### D. Containerization & Cloud Deployment (`W6D4`)
- Production `Dockerfile` extending `espocrm/espocrm:10.1.5-apache`, `docker-compose.yml` (`mariadb:11` + `espocrm` + `espocrm-daemon`), `.dockerignore`, and `docker.env.example`.
- Custom startup scripts [docker/railway-entrypoint.sh](docker/railway-entrypoint.sh) (dynamic `$PORT` binding) and [docker/bootstrap-existing-db.php](docker/bootstrap-existing-db.php) (restores `data/config.php` and `data/config-internal.php` cleanly when ephemeral free-tier containers wake up against an already-initialized database).

---

## 4. Week 5 and Week 6 Development Summary

| Week / Day | Branch | Summary of Deliverables |
|---|---|---|
| **W5D1** | `feat/w5d1-3m-iranna` | EspoCRM `10.1.5` setup, database connection, initial Leads/Accounts/Contacts/Opportunities evidence (`week5/day1/`) |
| **W5D2** | `feat/w5d2-3m-iranna` | REST API documentation & endpoint testing (`week5/day2/`) |
| **W5D3** | `feat/w5d3-3m-iranna` | Enterprise CRM API exploration (`Lead`, `Account`, `Opportunity`, `Task`) & `PR #1` (`week5/day3/`) |
| **W5D4** | `feat/w5d4-3m-iranna` | Activity Dashboard dashlet backend + frontend & SQL verification (`week5/day4/`) |
| **W5D5** | `feat/w5d5-3m-iranna` | Groq AI Summarizer integration (`custom/Espo/Custom/Tools/AiSummarizer/`, `week5/day5/`) |
| **W6D1** | `feat/w6d1-3m-iranna` | Smart Reminders backend automation, scheduled job, AI follow-up timing (`week6/day1/`) |
| **W6D2** | `feat/w6d2-3m-iranna` | Smart Reminders Dashboard UI, user preference persistence, unit tests (`week6/day2/`) |
| **W6D3** | `feat/w6d3-3m-iranna` | Debug sprint: snooze state fix, `UNION ALL` N+1 optimization, 3 PostgreSQL indexes, `CHANGELOG.md` (`week6/day3/`) |
| **W6D4** | `feat/w6d4-3m-iranna` | Dockerization, Render + Neon PostgreSQL deployment, 4 CRM records & least-privilege API testing (`week6/day4/`, `PR #2`) |
| **W6D5** | `feat/w6d5-3m-iranna` | Comprehensive README, `docs/w6d5/evidence/`, 180s demo script, CIA mentor review prompts, final verification & PR |

---

## 5. Technology Stack

- **Backend**: PHP `8.4`–`8.5` (verified on `8.5.12`), EspoCRM `10.1.5` DI Container & ORM
- **Frontend**: EspoCRM Native SPA (Backbone.js, RequireJS/AMD modules, Handlebars/Bull templates, Bootstrap CSS)
- **Databases**: PostgreSQL `15+` (verified on Neon PostgreSQL `18.7`) and MariaDB `10.6+` / MySQL `8.0+` (`mariadb:11` in Docker Compose)
- **AI Integration**: Groq REST API (`openai/gpt-oss-20b` configurable via environment variables)
- **Testing & Quality**: PHPUnit `11.5`, PHPStan Level 8
- **Infrastructure & Deployment**: Apache HTTP Server (`2.4`), Docker / Docker Compose (`espocrm/espocrm:10.1.5-apache`), Render (Docker Web Service), Neon (Serverless PostgreSQL)

---

## 6. System Architecture

```mermaid
flowchart LR
    Browser["EspoCRM SPA (Backbone / AMD JS)"] -->|"HTTPS /api/v1/* (X-Api-Key / Auth)"| Apache["Apache 2.4 + PHP 8.5"]
    Apache --> Controllers["Custom API Controllers (custom/Espo/Custom/Api)"]
    Controllers --> Services["Tools Services (SmartReminder, AiSummarizer, ActivityDashboard)"]
    Cron["Scheduled Job (ProcessSmartLeadReminders)"] --> Services
    Services --> ORM["EspoCRM ORM & PDO"]
    ORM -->|"TLS / TCP 5432 or 3306"| DB[("Neon PostgreSQL 18.7 / MariaDB 11")]
    Services -->|"Server-side HTTPS + GROQ_API_KEY"| Groq["Groq Chat Completions API"]
```

- **Custom PHP Code**: `custom/Espo/Custom/` (API endpoints, Tools services, Scheduled Jobs, JSON metadata, i18n)
- **Custom Frontend Views**: `client/custom/src/` (controllers, handlers, dashlets, Lead panel, Smart Reminders SPA)
- **Container & Cloud Config**: `Dockerfile`, `docker-compose.yml`, `docker/railway-entrypoint.sh`, `docker/bootstrap-existing-db.php`, `.dockerignore`
- **Weekly Internship Evidence**: `week5/`, `week6/`, `docs/w6d5/`, and [CHANGELOG.md](./CHANGELOG.md)

---

## 7. Installation Requirements

### Local Bare-Metal (Windows / Apache / PHP)
- **PHP**: `8.4` or `8.5` with extensions: `bcmath`, `curl`, `dom`, `exif`, `fileinfo`, `gd`, `iconv`, `json`, `mbstring`, `openssl`, `pdo`, `pdo_pgsql` (or `pdo_mysql`), `pgsql` (or `mysqlnd`), `session`, `simplexml`, `sodium`, `xml`, `xmlreader`, `xmlwriter`, `zip`, `zlib`
- **Web Server**: Apache HTTP Server `2.4` with `mod_rewrite` enabled pointing DocumentRoot to `public/` (or repo root per EspoCRM config)
- **Database**: PostgreSQL `15+` (e.g., Neon) or MariaDB `10.6+` / MySQL `8.0+`
- **Dev Tools**: Composer, Node.js/npm (optional if rebuilding core assets), Git

### Containerized (Docker)
- Docker Engine / Docker Desktop with Docker Compose v2 (`docker compose`)

---

## 8. Local Setup Instructions

```powershell
# 1. Clone your fork
git clone https://github.com/Irannakumbar/espocrm.git
cd espocrm

# 2. Checkout the W6D5 branch
git checkout feat/w6d5-3m-iranna

# 3. Install PHP dependencies (if vendor/ is not present)
composer install --no-interaction --prefer-dist

# 4. Configure environment variables (never commit .env)
Copy-Item .env.example .env
# Edit .env with your GROQ_API_KEY and optional settings

# 5. Clear EspoCRM cache and rebuild ORM/metadata
php command.php clear-cache
php command.php rebuild
```

---

## 9. Database Configuration

- **Local Development**: Configured via `data/config-internal.php` (`platform => 'Postgresql'`, excluded by `.gitignore`) connected to Neon PostgreSQL `18.7`.
- **Docker Compose**: Uses `mariadb:11` (`ESPOCRM_DATABASE_PLATFORM=Mysql`) with healthcheck (`healthcheck.sh --connect --innodb_initialized`) and persistent volume `espocrm-db:/var/lib/mysql`.
- **Schema Indexes**: Custom composite indexes are declared in metadata under `custom/Espo/Custom/Resources/metadata/entityDefs/` (`Lead.json`, `Note.json`, `Email.json`) and applied via `php command.php rebuild`.

---

## 10. Environment Variables

Never commit `.env`, `.env.docker`, or real credentials. See [.env.example](./.env.example) and [docker.env.example](./docker.env.example).

| Variable | Used By | Purpose |
|---|---|---|
| `GROQ_API_KEY` | PHP Backend | Server-side Groq API key (optional; AI features degrade gracefully if empty) |
| `GROQ_MODEL` | PHP Backend | Model name (default: `openai/gpt-oss-20b`) |
| `GROQ_API_URL` | PHP Backend | Chat completions endpoint (`https://api.groq.com/openai/v1/chat/completions`) |
| `GROQ_TIMEOUT_SECONDS` | PHP Backend | HTTP timeout for Groq API calls (`30`) |
| `ESPOCRM_DATABASE_PLATFORM` | Docker / Cloud | `Postgresql` or `Mysql` |
| `ESPOCRM_DATABASE_HOST` | Docker / Cloud | Database hostname (no protocol prefix) |
| `ESPOCRM_DATABASE_PORT` | Docker / Cloud | `5432` (PostgreSQL) or `3306` (MariaDB/MySQL) |
| `ESPOCRM_DATABASE_NAME` | Docker / Cloud | Target database name (e.g. `espocrm_prod`) |
| `ESPOCRM_DATABASE_USER` | Docker / Cloud | Database username |
| `ESPOCRM_DATABASE_PASSWORD` | Docker / Cloud | Database password |
| `ESPOCRM_ADMIN_USERNAME` | Docker / Cloud | Initial admin username (`admin`) |
| `ESPOCRM_ADMIN_PASSWORD` | Docker / Cloud | Initial admin password |
| `ESPOCRM_SITE_URL` | Docker / Cloud | Public base URL (`https://espocrm-iranna.onrender.com` or `http://localhost:8080`) |

---

## 11. How to Run the Application

### Option A: Local Apache (Windows)
```powershell
Start-Process "C:\Apache24\bin\httpd.exe" -WindowStyle Hidden
# Access at http://localhost
```

### Option B: Docker Compose (Linux / macOS / Windows with Docker Desktop)
```powershell
Copy-Item docker.env.example .env.docker
# Edit .env.docker with strong passwords
docker compose --env-file .env.docker config
docker compose --env-file .env.docker up -d
# Access at http://localhost:8080
```

---

## 12. Deployment Instructions

> **Platform Suitability Note**: EspoCRM is a stateful PHP `8.4`/`8.5` + Apache application backed by MariaDB/PostgreSQL and persistent `data/` uploads/config. Serverless static/Node hosts such as **Vercel** are not suitable for direct native PHP + Apache hosting without external container/API separation; **Render** (Docker Web Service) or **Railway** (Dockerfile + MariaDB + persistent Volumes) should be used.

### Render + Neon PostgreSQL (Live Production Method Used)
1. Create a fresh empty PostgreSQL database in Neon (e.g. `espocrm_prod`) so first-boot installation does not collide with local development tables.
2. On Render, create a **New Web Service** connected to `Irannakumbar/espocrm`, branch `feat/w6d4-3m-iranna` (or `feat/w6d5-3m-iranna`), runtime **Docker**.
3. Configure the `ESPOCRM_DATABASE_*`, `ESPOCRM_ADMIN_*`, and `ESPOCRM_SITE_URL` environment variables (with Neon **Connection pooling OFF** for initial migrations).
4. Render builds [Dockerfile](./Dockerfile) and runs [docker/railway-entrypoint.sh](./docker/railway-entrypoint.sh) + [docker/bootstrap-existing-db.php](./docker/bootstrap-existing-db.php) so subsequent free-tier sleep/wake cycles automatically reconnect to the populated database without failing on `actionInstall`.

*(Railway deployment instructions and persistent volume configuration are also documented in [week6/day4/DEPLOYMENT.md](./week6/day4/DEPLOYMENT.md).)*

---

## 13. Production Deployment URL

- **Render URL**: https://espocrm-iranna.onrender.com/
- **Verified Status Checks**:
  - `GET https://espocrm-iranna.onrender.com/` → `HTTP 200` (`9546` bytes)
  - `GET https://espocrm-iranna.onrender.com/api/v1/Settings` → `HTTP 200` (`349` bytes)
  - `GET https://espocrm-iranna.onrender.com/api/v1/I18n?default=true` → `HTTP 200` (`36837` bytes)
  - `GET https://espocrm-iranna.onrender.com/api/v1/App/user` → `HTTP 401 (Unauthorized)` (expected pre-login API response)
  - Custom JS assets (`views/smart-reminders/index.js`, `views/dashlets/activity-dashboard.js`, `handlers/ai-summarizer.js`, `views/lead/record/panels/smart-reminder.js`) → `HTTP 200`

---

## 14. Screenshots

Real application screenshots already captured across Week 5 and Week 6:
- **Core Entities (`W5D1` & `W5D3`)**: [Lead.png](./week5/day1/screenshots/Lead.png), [accounts.png](./week5/day1/screenshots/accounts.png), [opportunity.png](./week5/day1/screenshots/opportunity.png), [Tasks.png](./week5/day3/screenshots/Tasks.png)
- **REST API (`W5D2`)**: [lead-api.png](./week5/day2/screenshots/lead-api.png), [account-api.png](./week5/day2/screenshots/account-api.png), [opportunity-api.png](./week5/day2/screenshots/opportunity-api.png)
- **Groq AI Summarizer (`W5D5`)**: [01-ai-summarizer.png](./week5/day5/screenshots/01-ai-summarizer.png)
- **Smart Reminders (`W6D1`–`W6D2`)**: [smart-reminder-panel.png](./week6/day1/screenshots/smart-reminder-panel.png), [ai-suggested.png](./week6/day1/screenshots/ai-suggested.png), [Scheduled-job-config.png](./week6/day1/screenshots/Scheduled-job-config.png), [reminder-dashboard.png](./week6/day2/screenshots/reminder-dashboard.png), [reminder-settings.png](./week6/day2/screenshots/reminder-settings.png)
- **W6D5 Verification Evidence**: See [docs/w6d5/evidence/README.md](./docs/w6d5/evidence/README.md) and [docs/w6d5/evidence/verification-output.txt](./docs/w6d5/evidence/verification-output.txt).

---

## 15. Testing and Verification

Run automated tests and static analysis locally:

```powershell
# Custom Week 5 / Week 6 unit tests
php vendor/bin/phpunit tests/unit/Espo/Custom

# Core API regression tests
php vendor/bin/phpunit tests/unit/Espo/Core/Api

# Static analysis (PHPStan level 8 across custom PHP modules)
php vendor/bin/phpstan analyse custom/Espo/Custom/Api custom/Espo/Custom/Jobs custom/Espo/Custom/Tools/SmartReminder custom/Espo/Custom/Tools/AiSummarizer

# Live REST API endpoint smoke test (requires ESPOCRM_API_KEY env var)
.\week6\day4\scripts\test-api.ps1
```

Verified results are archived in [docs/w6d5/evidence/verification-output.txt](./docs/w6d5/evidence/verification-output.txt), [week6/day4/API-TESTING.md](./week6/day4/API-TESTING.md), and [CHANGELOG.md](./CHANGELOG.md).

---

## 16. Known Limitations

1. **Render Free Tier Behavior**: Services spin down after 15 minutes of inactivity (causing ~30–60s cold-start delays) and use ephemeral local storage (which resets file uploads placed inside `/var/www/html/data/upload`, even though DB state persists in Neon and config files are restored by `docker/bootstrap-existing-db.php`).
2. **Docker Desktop Not Installed Locally**: `docker-compose.yml` was generated cleanly from official EspoCRM specifications, while container execution was verified on Render cloud rather than local Docker Desktop.
3. **Browser UI & Cron Container Execution**: Automated headless browser console inspection on the authenticated `#SmartReminders` UI and standalone `espocrm-daemon` background scheduling on Render Free (single web container) remain manual / environment-constrained.
4. **Raw Batch SQL Dialects**: `LeadHistoryReader::readLastContactedBatch()` uses double-quoted table identifiers (`"call"`), designed for PostgreSQL; non-ANSI MySQL/MariaDB setups safely trigger its `try/catch` fallback.

---

## 17. Troubleshooting

- **Login returns `401 Unauthorized` on Render**: Ensure you sign in with username `admin` (`ESPOCRM_ADMIN_USERNAME`), not an email address.
- **Render shows `503` or `No or bad 'version' in config` after sleeping**: Fixed by [docker/bootstrap-existing-db.php](./docker/bootstrap-existing-db.php), which seeds `data/config.php` from `defaults/config.php` and sets `isInstalled => true` in `data/config-internal.php`.
- **Groq AI errors or timeouts**: Verify `GROQ_API_KEY` is set in `.env` (or Render environment variables) and check `data/logs/`.
- **Cache/metadata changes not appearing**: Run `php command.php clear-cache; php command.php rebuild`.

---

## 18. Future Improvements

- Add persistent object storage (S3/R2) or a mounted paid disk for `/var/www/html/data/upload` attachments in production.
- Add a dedicated background worker container (`docker-daemon.sh`) for automated scheduled job processing (`ProcessSmartLeadReminders`) in production.
- Consolidate `ActivityDashboard\ReportService` 3 separate count queries into a single SQL `UNION ALL` query.
- Unify `LeadHistoryReader::readLastContactedBatch()` SQL quoting via Doctrine/EspoCRM DBAL identifier quoting for native MySQL compatibility.

---

## 19. Developer Information

- **Intern**: Iranna Kumbar (`ikumbar59@gmail.com`)
- **Program**: Cynaris Solutions — 3-Month Full Stack Development Internship (Weeks 5–6)
- **Repository Fork**: https://github.com/Irannakumbar/espocrm

---

## 20. Credits and Original Project Attribution

- **EspoCRM**: Built on [EspoCRM](https://www.espocrm.com) (`espocrm/espocrm`, version `10.1.5`), licensed under [GNU Affero General Public License v3 (AGPLv3)](./LICENSE.txt). See [docs.espocrm.com](https://docs.espocrm.com) for official documentation and [espocrm/cla](https://github.com/espocrm/cla) for upstream contribution guidelines.
- **AI & Cloud Services**: Groq API (`openai/gpt-oss-20b`), Neon Serverless PostgreSQL, and Render.
