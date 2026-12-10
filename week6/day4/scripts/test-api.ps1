param(
    [string]$BaseUrl = $(if ($env:ESPOCRM_BASE_URL) { $env:ESPOCRM_BASE_URL.TrimEnd('/') } else { 'http://localhost' }),
    [string]$ApiKey = $env:ESPOCRM_API_KEY
)

$ErrorActionPreference = 'Stop'

if ([string]::IsNullOrWhiteSpace($ApiKey)) {
    Write-Error 'ESPOCRM_API_KEY environment variable (or -ApiKey parameter) is required.'
    exit 1
}

$headers = @{
    'X-Api-Key' = $ApiKey
    'Accept'    = 'application/json'
}

$endpoints = @(
    @{ Name = 'Lead'; Path = '/api/v1/Lead?maxSize=10' },
    @{ Name = 'Account'; Path = '/api/v1/Account?maxSize=10' },
    @{ Name = 'Opportunity'; Path = '/api/v1/Opportunity?maxSize=10' }
)

$allPassed = $true

foreach ($ep in $endpoints) {
    $uri = "$BaseUrl$($ep.Path)"
    try {
        $resp = Invoke-WebRequest -Uri $uri -Method Get -Headers $headers -UseBasicParsing -TimeoutSec 45
        $statusCode = [int]$resp.StatusCode
        $json = $resp.Content | ConvertFrom-Json

        if ($null -eq $json -or $null -eq $json.list) {
            throw "Invalid JSON structure returned from $uri"
        }

        $sampleNames = @($json.list | Select-Object -First 3 | ForEach-Object { $_.name }) -join ', '
        Write-Output "[PASS] GET $($ep.Path) -> HTTP $statusCode | total=$($json.total) | returned=$($json.list.Count) | records=[$sampleNames]"
    }
    catch {
        $allPassed = $false
        $code = 'N/A'
        if ($_.Exception.Response) {
            $code = [int]$_.Exception.Response.StatusCode
        }
        Write-Output "[FAIL] GET $($ep.Path) -> HTTP $code | error=$($_.Exception.Message)"
    }
}

# Verify least-privilege enforcement: write attempt must be rejected (403 Forbidden)
try {
    $writeBody = @{ firstName = 'Unauthorized'; lastName = 'WriteCheck' } | ConvertTo-Json
    $writeHeaders = @{
        'X-Api-Key'    = $ApiKey
        'Content-Type' = 'application/json'
        'Accept'       = 'application/json'
    }
    $unexpected = Invoke-WebRequest -Uri "$BaseUrl/api/v1/Lead" -Method Post -Headers $writeHeaders -Body $writeBody -UseBasicParsing -TimeoutSec 45
    $allPassed = $false
    Write-Output "[FAIL] POST /api/v1/Lead unexpectedly succeeded with HTTP $([int]$unexpected.StatusCode)"
}
catch {
    $code = 0
    if ($_.Exception.Response) {
        $code = [int]$_.Exception.Response.StatusCode
    }
    if ($code -eq 403) {
        Write-Output "[PASS] POST /api/v1/Lead rejected as expected -> HTTP 403 Forbidden (least-privilege verified)"
    }
    else {
        $allPassed = $false
        Write-Output "[FAIL] POST /api/v1/Lead returned unexpected HTTP $code | error=$($_.Exception.Message)"
    }
}

if (-not $allPassed) {
    exit 1
}
