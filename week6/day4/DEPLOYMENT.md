# W6D4 – Docker & Railway Production Deployment Guide

## 1. Local Docker Configuration (`docker-compose.yml` + `Dockerfile`)

Files created in repository root based on the official EspoCRM Docker guidelines (`https://docs.espocrm.com/administration/docker/installation/`) for EspoCRM **`10.1.5`**:

- [Dockerfile](../../Dockerfile): Extends `espocrm/espocrm:10.1.5-apache`, bakes fork customizations (`custom/Espo/Custom` and `client/custom`) into the image with `www-data` ownership, and installs [docker/railway-entrypoint.sh](../../docker/railway-entrypoint.sh) so Apache dynamically honors Railway's `$PORT` while delegating to the official `docker-entrypoint.sh`.
- [docker-compose.yml](../../docker-compose.yml): Orchestrates three services with healthchecks and named volumes:
  1. `espocrm-db` (`mariadb:11`, `espocrm-db:/var/lib/mysql`, `healthcheck.sh --connect --innodb_initialized`)
  2. `espocrm` (`espocrm-fork:10.1.5-apache`, waits for `espocrm-db` `service_healthy`, persists `/var/www/html/data`)
  3. `espocrm-daemon` (`entrypoint: docker-daemon.sh`, runs EspoCRM cron & background jobs sharing the volumes)
- [docker.env.example](../../docker.env.example): Safe template without secrets.
- [.dockerignore](../../.dockerignore): Excludes `.git`, `.env`, `data/`, `vendor/`, `node_modules/`, `tests/`, `week5/`, and `week6/` from build context.

### Required Environment Variables (Set Values Privately — Never Commit)

| Variable | Target Service | Purpose |
|---|---|---|
| `MARIADB_DATABASE` | `espocrm-db`, `espocrm` | Database schema name (e.g., `espocrm`) |
| `MARIADB_USER` | `espocrm-db`, `espocrm` | Non-root DB user |
| `MARIADB_PASSWORD` | `espocrm-db`, `espocrm` | DB user password (`ESPOCRM_DATABASE_PASSWORD` must match) |
| `MARIADB_ROOT_PASSWORD` | `espocrm-db` | MariaDB root password |
| `ESPOCRM_DATABASE_PLATFORM` | `espocrm` | `Mysql` for MariaDB/MySQL |
| `ESPOCRM_DATABASE_HOST` | `espocrm` | Hostname of MariaDB container (`espocrm-db` or Railway private domain) |
| `ESPOCRM_DATABASE_NAME` | `espocrm` | Matches `MARIADB_DATABASE` |
| `ESPOCRM_DATABASE_USER` | `espocrm` | Matches `MARIADB_USER` |
| `ESPOCRM_DATABASE_PASSWORD` | `espocrm` | Matches `MARIADB_PASSWORD` |
| `ESPOCRM_ADMIN_USERNAME` | `espocrm` | Initial CRM administrator username |
| `ESPOCRM_ADMIN_PASSWORD` | `espocrm` | Strong initial CRM administrator password |
| `ESPOCRM_SITE_URL` | `espocrm` | Local (`http://localhost:8080`) or HTTPS Railway domain |
| `GROQ_API_KEY` | `espocrm` | Optional secret for W5D5/W6 Groq AI features |
| `GROQ_MODEL` | `espocrm` | Groq model identifier (`openai/gpt-oss-20b`) |

### Local Docker Execution Status: `BLOCKED`
Docker Desktop / Docker CLI is **not installed** on the local Windows machine (`docker` command not found; `C:\Program Files\Docker\Docker\Docker Desktop.exe` absent). Once installed (`wsl --install` + Docker Desktop for Windows):

```powershell
Copy-Item docker.env.example .env.docker
# Edit .env.docker with strong passwords
docker compose --env-file .env.docker config
docker compose --env-file .env.docker up -d
docker compose ps
```

---

## 2. Cloud Production Deployment — Render + Neon PostgreSQL (Deployed) & Railway Config

> **Live Deployment**: Deployed via Docker on **Render** at `https://espocrm-iranna.onrender.com/` backed by **Neon PostgreSQL (`espocrm_prod`)**. Railway configuration (`docker/railway-entrypoint.sh`) is also supported without changes.

### Render + Neon PostgreSQL Setup Used
1. Created an empty Neon PostgreSQL database `espocrm_prod` (kept local dev `neondb` separate).
2. Deployed `Irannakumbar/espocrm` (`feat/w6d4-3m-iranna`) on Render (`Runtime: Docker`, `Region: Oregon`).
3. Configured production environment variables (values kept private in Render):
   - `ESPOCRM_DATABASE_PLATFORM=Postgresql`
   - `ESPOCRM_DATABASE_HOST=<neon-host>`
   - `ESPOCRM_DATABASE_PORT=5432`
   - `ESPOCRM_DATABASE_NAME=espocrm_prod`
   - `ESPOCRM_DATABASE_USER=<neon-user>`
   - `ESPOCRM_DATABASE_PASSWORD=<neon-password>`
   - `ESPOCRM_ADMIN_USERNAME=admin`
   - `ESPOCRM_ADMIN_PASSWORD=<strong-password>`
   - `ESPOCRM_SITE_URL=https://espocrm-iranna.onrender.com`
4. **Ephemeral Disk Reconnect (`docker/bootstrap-existing-db.php`)**: Because Render Free containers discard `/var/www/html/data` when spinning down, `docker/railway-entrypoint.sh` runs `docker/bootstrap-existing-db.php` before `docker-entrypoint.sh`. When the `"user"` table already exists in `espocrm_prod`, it restores `config.php` and `config-internal.php` (`isInstalled => true`) so `docker-entrypoint.sh` executes `actionMigrate` cleanly instead of failing on duplicate install.

---

## 3. Railway Production Deployment Alternative (`https://railway.com/`)

> **Production Status: `BLOCKED`** — Railway deployment requires an authenticated Railway account/project in your browser or `railway login`. Configuration files are ready in this repository.

### Step A: Create Project & MariaDB Database Service
1. Sign in to Railway and click **New Project → Deploy from GitHub repo** → select `Irannakumbar/espocrm` (branch `feat/w6d4-3m-iranna`) — or start with **Empty Project** and add services.
2. Add a **MariaDB** database service (`mariadb:11`):
   - Attach a **Railway Volume** mounted at **`/var/lib/mysql`** so database records survive container restarts/redeploys.
   - Verify Railway generates `MARIADB_DATABASE`, `MARIADB_USER`, `MARIADB_PASSWORD`, `MARIADB_ROOT_PASSWORD`, and private networking hostname (e.g., `mariadb.railway.internal`, port `3306`). Keep MariaDB private (no HTTP public domain).

### Step B: Configure the EspoCRM App Service
1. Deploy your repo service (`Dockerfile` at repo root is auto-detected by Railway).
2. Attach a **Railway Volume** mounted at **`/var/www/html/data`** so `data/config.php`, uploads, and installation state persist across restarts.
3. In **Service → Variables**, set (using Railway variable references to the MariaDB service where supported):
   - `ESPOCRM_DATABASE_PLATFORM=Mysql`
   - `ESPOCRM_DATABASE_HOST=${{MariaDB.RAILWAY_PRIVATE_DOMAIN}}`
   - `ESPOCRM_DATABASE_NAME=${{MariaDB.MARIADB_DATABASE}}`
   - `ESPOCRM_DATABASE_USER=${{MariaDB.MARIADB_USER}}`
   - `ESPOCRM_DATABASE_PASSWORD=${{MariaDB.MARIADB_PASSWORD}}`
   - `ESPOCRM_ADMIN_USERNAME=admin`
   - `ESPOCRM_ADMIN_PASSWORD=<strong-production-password>`
   - `ESPOCRM_SITE_URL=https://<your-generated-domain>.up.railway.app`
   - Optional AI: `GROQ_API_KEY=<secret>`, `GROQ_MODEL=openai/gpt-oss-20b`
4. Wait for **Networking → Generate Domain** (automatic HTTPS TLS termination; `docker/railway-entrypoint.sh` binds Apache to Railway's injected `$PORT`). Update `ESPOCRM_SITE_URL` if generated after first deploy and redeploy.

### Step C: Post-Deploy Verification Checklist
1. Open `https://<your-domain>.up.railway.app` over HTTPS and log in as admin.
2. Confirm database connectivity and verify creating/reading a Lead.
3. Restart the EspoCRM service in Railway and confirm the Lead & config remain intact (Volume persistence check).
4. Re-run `.\week6\day4\scripts\test-api.ps1` setting `$env:ESPOCRM_BASE_URL = "https://<your-domain>.up.railway.app"` (using an API key created on the production instance).

### Compatibility Note (MariaDB vs PostgreSQL)
- Custom entity definitions and W6D3 metadata indexes (`Lead.json`, `Note.json`, `Email.json`) apply via EspoCRM ORM cleanly on both PostgreSQL and MariaDB.
- In `LeadHistoryReader::readLastContactedBatch()`, the raw `UNION ALL` SQL uses double-quoted table identifiers (`FROM "call"`), which work on PostgreSQL and on MariaDB when `ANSI_QUOTES` is enabled; if standard MySQL/MariaDB mode rejects quotes, the method catches `Throwable` cleanly and falls back safely.
