# W6D4 – EspoCRM REST API Testing Report

## 1. Test Configuration
- **Target Base URL**: `http://localhost` (local Apache HTTP Server `httpd.exe` + PHP `8.5.12` + Neon PostgreSQL `18.7`)
- **API Base Path**: `/api/v1/`
- **Authentication Method**: EspoCRM API Key (`X-Api-Key` HTTP request header)
- **API User**: `w6d4_api_reader` (ID: `b8d077b6fabc03e29`, `type: api`, `authMethod: ApiKey`)
- **Assigned Least-Privilege Role**: `W6D4 API ReadOnly`
  - `Lead`: `read = all`, `create = no`, `edit = no`, `delete = no`
  - `Account`: `read = all`, `create = no`, `edit = no`, `delete = no`
  - `Opportunity`: `read = all`, `create = no`, `edit = no`, `delete = no`
- **Test Script**: [scripts/test-api.ps1](./scripts/test-api.ps1) (reads `ESPOCRM_BASE_URL` and `ESPOCRM_API_KEY` from environment variables; no hardcoded secrets)

---

## 2. How to Run the Script Safely

```powershell
$env:ESPOCRM_BASE_URL = "http://localhost"
$env:ESPOCRM_API_KEY  = "<your_api_key_from_admin_ui>"
.\week6\day4\scripts\test-api.ps1
```

Sample cURL / PowerShell header usage (never commit real keys):
```powershell
$headers = @{
    "X-Api-Key" = $env:ESPOCRM_API_KEY
    "Accept"    = "application/json"
}
Invoke-RestMethod -Uri "$env:ESPOCRM_BASE_URL/api/v1/Lead?maxSize=10" -Headers $headers
```

---

## 3. Executed API Endpoints & Observed Results

| # | Method | Endpoint | Purpose | HTTP Status | Observed Response Summary | Result |
|---|---|---|---|---|---|---|
| 1 | `GET` | `/api/v1/Lead?maxSize=10` | Retrieve Lead records & verify new `Iranna Kumbar` Lead | `200 OK` | `total=3`, `returned=3`, names: `[Iranna Kumbar, Rahul Sharma, Iranna Kumbar]` (includes W6D4 ID `ab0e4ed047bd6e767`) | **PASS** |
| 2 | `GET` | `/api/v1/Account?maxSize=10` | Retrieve Account records & verify `Iranna Technologies` | `200 OK` | `total=3`, `returned=3`, names: `[Iranna Technologies, TechSolutions India, Tech Solutions]` (includes W6D4 ID `5aaafc5574bda991c`) | **PASS** |
| 3 | `GET` | `/api/v1/Opportunity?maxSize=10` | Retrieve Opportunity records & verify `Website Development Project` | `200 OK` | `total=4`, `returned=4`, names: `[Website Development Project, TechSolutions Website Project, Tech Solutions Software Deal]` (includes W6D4 ID `c08cf80ede555e688`) | **PASS** |
| 4 | `POST` | `/api/v1/Lead` | Negative security test confirming read-only Role blocks writes | `403 Forbidden` | Write request rejected as unauthorized | **PASS** |

---

## 4. Raw Sanitized Terminal Output

```text
RECORD_LEAD_ID=ab0e4ed047bd6e767
RECORD_ACCOUNT_ID=5aaafc5574bda991c
RECORD_OPPORTUNITY_ID=c08cf80ede555e688
RECORD_TASK_ID=ce04b940a6990f29f
API_USER_ID=b8d077b6fabc03e29 (username=w6d4_api_reader)
---API-TEST-OUTPUT---
[PASS] GET /api/v1/Lead?maxSize=10 -> HTTP 200 | total=3 | returned=3 | records=[Iranna Kumbar, Rahul Sharma, Iranna Kumbar]
[PASS] GET /api/v1/Account?maxSize=10 -> HTTP 200 | total=3 | returned=3 | records=[Iranna Technologies, TechSolutions India, Tech Solutions]
[PASS] GET /api/v1/Opportunity?maxSize=10 -> HTTP 200 | total=4 | returned=4 | records=[Website Development Project, TechSolutions Website Project, Tech Solutions Software Deal]
[PASS] POST /api/v1/Lead rejected as expected -> HTTP 403 Forbidden (least-privilege verified)
```
