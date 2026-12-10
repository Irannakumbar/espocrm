# Week 6 Day 4 – Deploy EspoCRM Fork to Production

## 1. Project Overview & Objective
- **Project**: EspoCRM `10.1.5` Fork (`Irannakumbar/espocrm`, synced with `upstream/espocrm`)
- **Branch**: `feat/w6d4-3m-iranna`
- **Objective**: Containerize the EspoCRM fork with official Docker + MariaDB configuration, verify CRM record operations and least-privilege REST API endpoints, prepare production Railway deployment configuration, document CIA reviews, and prepare for internship viva evaluation.

---

## 2. Technologies Used
- **Backend / App**: EspoCRM `10.1.5`, PHP `8.5.12`, Apache HTTP Server
- **Databases**: PostgreSQL `18.7` (local Neon dev verification), MariaDB `11` (Docker & Railway config)
- **Containerization / Cloud**: Docker (`espocrm/espocrm:10.1.5-apache`, `mariadb:11`), Docker Compose, Railway
- **API & Verification**: REST API (`/api/v1/`), `X-Api-Key` authentication, PowerShell (`test-api.ps1`), PHPUnit `11.5`, PHPStan

---

## 3. Docker & Production Setup Summary
- Added [Dockerfile](../../Dockerfile), [docker-compose.yml](../../docker-compose.yml), [docker.env.example](../../docker.env.example), [.dockerignore](../../.dockerignore), and [docker/railway-entrypoint.sh](../../docker/railway-entrypoint.sh).
- Full local Docker & Railway step-by-step instructions are documented in [DEPLOYMENT.md](./DEPLOYMENT.md).
- **Important Honest Limitation**: Docker Desktop is not installed on the local Windows system (`BLOCKED`), and Railway account deployment has not been triggered yet (`BLOCKED`). All live CRM & API tests below were executed against the real local Apache + PHP `8.5.12` + Neon PostgreSQL `18.7` instance (`http://localhost`).

---

## 4. CRM Records Created (Phase 5)
Created using EspoCRM ORM / database validation on `http://localhost` (with exact entity metadata adaptations noted):

| Entity | Created Record Data | EspoCRM Metadata Adaptation | Verified Record ID |
|---|---|---|---|
| **Lead** | `Iranna Kumbar`, `iranna.test@example.com`, Status: `New`, Source: `Web Site` | `Lead.json` uses `"Web Site"` (space) instead of `"Website"` | `ab0e4ed047bd6e767` |
| **Account** | `Iranna Technologies`, Type: `Customer`, Industry: `Technology` | `Account.json` built-in options have `"Technology"` instead of `"IT"` | `5aaafc5574bda991c` |
| **Opportunity** | `Website Development Project`, Amount: `50000 USD`, Stage: `Prospecting`, Probability: `20%`, Close Date: `2027-01-08` | `Opportunity.json` marks `closeDate` as `required: true`; linked to `Iranna Technologies` | `c08cf80ede555e688` |
| **Activity (Task)** | `Follow up with customer`, Status: `Not Started`, Priority: `Normal` | `Task.json` requires `assignedUser` (`admin`: `fbe96ed90e8712871`); linked to `Iranna Technologies` | `ce04b940a6990f29f` |

---

## 5. REST API Testing Summary (Phase 6)
- Configured least-privilege API user `w6d4_api_reader` with Role `W6D4 API ReadOnly` (`read=all` on `Lead`, `Account`, `Opportunity`; all writes denied).
- Tested live via [scripts/test-api.ps1](./scripts/test-api.ps1) against `http://localhost`:
  - `GET /api/v1/Lead?maxSize=10` → **`200 OK`** (`total=3`, `returned=3`)
  - `GET /api/v1/Account?maxSize=10` → **`200 OK`** (`total=3`, `returned=3`)
  - `GET /api/v1/Opportunity?maxSize=10` → **`200 OK`** (`total=4`, `returned=4`)
  - `POST /api/v1/Lead` → **`403 Forbidden`** (read-only RBAC verified)
- See full report in [API-TESTING.md](./API-TESTING.md).

---

## 6. Evidence & Screenshots Checklist (`week6/day4/evidence/`)
Screenshots cannot be captured automatically while Chrome remote debugging and Docker/Railway environments are inactive. Capture manually when open:
- `lead.png`, `opportunity.png`, `account.png`, `activity.png` — UI views at `http://localhost`
- `api-lead.png`, `api-account.png`, `api-opportunity.png` — Terminal / API output
- `docker-status.png` — `docker compose ps` output once Docker Desktop is installed
- `railway-deployment.png` — Railway deployment & live domain once deployed

---

## 7. Challenges & Solutions
1. **No Local Docker Desktop**: Prepared production-grade `Dockerfile`, `docker-compose.yml`, and `DEPLOYMENT.md` cleanly and executed all CRM + REST API verification against the working local Apache + Neon PostgreSQL stack.
2. **Metadata Field Mismatches**: Inspected `Lead.json`, `Account.json`, `Opportunity.json`, and `Task.json` directly before inserting records, preventing validation failures (`Web Site`, `Technology`, `closeDate`, `assignedUser`).
3. **Railway `$PORT` Injection**: Added `docker/railway-entrypoint.sh` so Apache binds dynamically to Railway's assigned port without breaking local Docker port `80`.
4. **Apache Windows Job Lifetime**: Started `httpd.exe -DFOREGROUND` as an Apache daemon so local `http://localhost/api/v1/*` requests remained reachable during PowerShell tests.
5. **Render Free Ephemeral Disk Wake-Up Fix**: After Render Free spun down overnight, restarting without `/var/www/html/data/config-internal.php` caused `docker-entrypoint.sh` to attempt `actionInstall` against an already-populated `espocrm_prod` Neon DB (`503` timeout). Added `docker/bootstrap-existing-db.php` to detect existing `"user"` tables via PDO and restore `config.php` / `config-internal.php` (`isInstalled => true`) before `docker-entrypoint.sh` runs.

---

## 8. Phase 11 – Final Verification Status

| Check | Status | Notes |
|---|---|---|
| Git branch (`feat/w6d4-3m-iranna`) | **PASS** | Created cleanly from `feat/w6d3-3m-iranna` |
| Git status & secret hygiene | **PASS** | `.env` & real keys excluded; `.dockerignore` added |
| Docker container status (`docker compose up`) | **BLOCKED** | Docker Desktop not installed locally (configs ready) |
| Local CRM accessibility (`http://localhost`) | **PASS** | Verified live via Apache + PHP `8.5.12` + Neon PostgreSQL |
| Admin login (live browser UI) | **NOT TESTED** | Chrome remote debugging disabled (`admin` verified in DB) |
| Lead creation (`Iranna Kumbar`) | **PASS** | Saved & retrieved (`ab0e4ed047bd6e767`) |
| Account creation (`Iranna Technologies`) | **PASS** | Saved & retrieved (`5aaafc5574bda991c`) |
| Opportunity creation (`Website Development Project`) | **PASS** | Saved & retrieved (`c08cf80ede555e688`) |
| Activity creation (`Follow up with customer`) | **PASS** | Saved (`ce04b940a6990f29f`, Task) |
| API Endpoint 1 (`GET /api/v1/Lead`) | **PASS** | HTTP `200 OK` |
| API Endpoint 2 (`GET /api/v1/Account`) | **PASS** | HTTP `200 OK` |
| API Endpoint 3 (`GET /api/v1/Opportunity`) | **PASS** | HTTP `200 OK` |
| Production URL (Render + Neon PostgreSQL) | **DEPLOYED / FIXING WAKE-UP** | Deployed live on `https://espocrm-iranna.onrender.com/` (`HTTP 200` on initial deploy); added `docker/bootstrap-existing-db.php` to handle free-tier sleep/wake cycles |
| Database persistence (local Neon DB / Docker volume config) | **PASS** | Local DB persistence verified; `/var/lib/mysql` & `/var/www/html/data` configured |
| Documentation & CIA review | **PASS** | `README.md`, `API-TESTING.md`, `DEPLOYMENT.md`, `CIA_Review_Log.txt` |
| Evidence screenshots | **NOT TESTED** | Pending manual browser/Docker/Railway capture |
| Commit history & Pull Request | **PASS** | Branch `feat/w6d4-3m-iranna` pushed to `origin`; PR links ready in `DEPLOYMENT.md` |

---

## 9. Internship Viva Preparation (Simple Q&A)

1. **What is EspoCRM Entity Manager?**  
   Entity Manager is EspoCRM's metadata-driven tool in Admin (or JSON files under `custom/Espo/Custom/Resources/metadata/`) used to create or customize entities (tables), fields, relationships, and layouts without writing raw SQL manually.

2. **How is Entity Manager different from a standard ORM?**  
   A standard ORM only maps classes to database tables in code. EspoCRM's Entity Manager sits on top of the ORM and automatically updates **database schema, REST API endpoints, UI layouts, ACL permissions, and search filters** from JSON metadata.

3. **How does EspoCRM's permission system control data access?**  
   Through **Roles** and **Teams** (RBAC). An Admin creates a Role defining `create`, `read`, `edit`, and `delete` scopes (`all`, `team`, `own`, `no`) per entity, then assigns that Role to regular or API users (like `W6D4 API ReadOnly`).

4. **What is the difference between Workflow and BPM?**  
   - **Workflow**: Simple rule-based automation ("If trigger happens and condition matches, run action now").  
   - **BPM (Business Process Management)**: Multi-step visual flowcharts that can wait for approvals, split into parallel branches, use timers, and track a process over days or weeks.

5. **What is Docker?**  
   Docker packages an application along with its runtime (PHP, Apache, extensions, and code) into an isolated, portable **container** so it runs the same way on a laptop, teammate's PC, or cloud server.

6. **Why is Docker Compose used?**  
   Real apps need multiple containers working together (e.g., EspoCRM web app + MariaDB database + cron daemon). Docker Compose defines all services, networks, environment variables, and persistent volumes in one YAML file started with `docker compose up -d`.

7. **What is a REST API?**  
   REST API is a standard HTTP interface where clients (like scripts, mobile apps, or frontends) send methods like `GET`, `POST`, `PUT`, and `DELETE` to resource URLs (like `/api/v1/Lead`) and exchange structured JSON data.

8. **What is API authentication?**  
   It proves who is calling the API before returning or modifying CRM data. EspoCRM supports `X-Api-Key` headers mapped to dedicated API Users whose permissions are restricted by Roles.

9. **What is a database volume?**  
   Containers are temporary—data inside a container is wiped if it is removed or rebuilt. A **volume** maps persistent host/cloud storage (like `/var/lib/mysql`) outside the container lifecycle so database rows survive restarts and upgrades.

10. **What is production deployment?**  
    Running the application on a reliable public server/cloud platform over HTTPS with secure environment variables, persistent database/file storage, and background workers so real users can access it safely.

11. **Why is Railway used?**  
    Railway automates building from a GitHub repo (`Dockerfile`), provisioning managed MariaDB with persistent volumes, injecting secrets cleanly as environment variables, and giving a public HTTPS domain without manual Linux server setup.

12. **What happens if the database container stops?**  
    EspoCRM cannot read or save records, so UI pages and REST API calls fail with database connection/HTTP 500 errors until the database starts again. If persistent volumes (`/var/lib/mysql`) are attached, existing data remains intact when it restarts.
