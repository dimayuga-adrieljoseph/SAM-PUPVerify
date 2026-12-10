#!/usr/bin/env pwsh
<#
.SYNOPSIS
    Run load test with 50 concurrent users

.DESCRIPTION
    Executes the k6 load test simulating 50 concurrent users for 3.5 minutes.
    Measures system performance under sustained concurrent load.

.PARAMETER OutputDir
    Directory for test results (default: testing/results)

.EXAMPLE
    .\run-load.ps1
#>

param(
    [string]$OutputDir = "testing/results"
)

$ErrorActionPreference = "Stop"

$TestName = "load"
$Timestamp = Get-Date -Format "yyyy-MM-dd_HH-mm-ss"
$ScriptDir = Split-Path -Parent $PSCommandPath
$RootDir = Split-Path -Parent $ScriptDir

Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "  Load Test (50 VUs)" -ForegroundColor Cyan
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host ""

# Pre-flight checks
Write-Host "Running pre-flight checks..." -ForegroundColor Yellow

# k6 check
try {
    $null = k6 version 2>&1
    Write-Host "✓ k6 is available" -ForegroundColor Green
} catch {
    Write-Host "✗ k6 is not installed" -ForegroundColor Red
    exit 1
}

# Docker containers check
$containers = docker ps --format "{{.Names}}" 2>&1
$required = @("pupverify-nginx", "pupverify-app-01", "pupverify-app-02")
$missing = $required | Where-Object { $containers -notcontains $_ }

if ($missing.Count -gt 0) {
    Write-Host "✗ Missing containers: $($missing -join ', ')" -ForegroundColor Red
    exit 1
}
Write-Host "✓ All containers running" -ForegroundColor Green

# Health check
try {
    $health = Invoke-WebRequest -Uri "http://localhost/api/health" -UseBasicParsing -TimeoutSec 10
    Write-Host "✓ Application is healthy" -ForegroundColor Green
} catch {
    Write-Host "✗ Health check failed" -ForegroundColor Red
    exit 1
}

# Create output directories
$RawDir = Join-Path $OutputDir "raw"
$SummariesDir = Join-Path $OutputDir "summaries"
$LogsDir = Join-Path $OutputDir "logs"

@($RawDir, $SummariesDir, $LogsDir) | ForEach-Object {
    if (-not (Test-Path $_)) {
        New-Item -Path $_ -ItemType Directory -Force | Out-Null
    }
}

$RawOutput = Join-Path $RawDir "${TestName}_${Timestamp}.json"
$SummaryOutput = Join-Path $SummariesDir "${TestName}_${Timestamp}.txt"
$LogOutput = Join-Path $LogsDir "${TestName}_${Timestamp}.log"

Write-Host "`nTest Configuration:" -ForegroundColor Cyan
Write-Host "  Virtual Users: 50" -ForegroundColor White
Write-Host "  Duration: 3 minutes 30 seconds" -ForegroundColor White
Write-Host "  Ramp-up: 30s, Sustain: 2m30s, Ramp-down: 30s" -ForegroundColor White
Write-Host "  Threshold: p95 less than 1000ms" -ForegroundColor White
Write-Host ""

$TestScript = Join-Path $RootDir "k6\load-test.js"

Write-Host "Starting load test..." -ForegroundColor Yellow
Write-Host "This will take approximately 3.5 minutes" -ForegroundColor Gray
Write-Host ""

$startTime = Get-Date
& k6 run --out "json=$RawOutput" --summary-export="$SummaryOutput" $TestScript 2>&1 | Tee-Object -FilePath $LogOutput
$exitCode = $LASTEXITCODE
$endTime = Get-Date
$duration = ($endTime - $startTime).TotalSeconds

Write-Host ""
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "  Test Completed" -ForegroundColor Cyan
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "Duration: $([math]::Round($duration, 2))s" -ForegroundColor White
Write-Host "Exit Code: $exitCode" -ForegroundColor $(if ($exitCode -eq 0) { "Green" } else { "Red" })
Write-Host ""

if ($exitCode -eq 0) {
    Write-Host "✓ Load test passed all thresholds" -ForegroundColor Green
} else {
    Write-Host "✗ Load test failed - check thresholds" -ForegroundColor Red
}

Write-Host "`nResults saved to:" -ForegroundColor Cyan
Write-Host "  $RawOutput" -ForegroundColor White
Write-Host "  $SummaryOutput" -ForegroundColor White
Write-Host "  $LogOutput" -ForegroundColor White

exit $exitCode
