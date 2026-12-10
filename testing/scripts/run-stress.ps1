#!/usr/bin/env pwsh
<#
.SYNOPSIS
    Run stress test ramping up to 200 VUs

.DESCRIPTION
    Executes the k6 stress test with gradual ramp from 50 to 200 VUs.
    Identifies system breaking points and degradation thresholds.

.PARAMETER OutputDir
    Directory for test results (default: testing/results)

.EXAMPLE
    .\run-stress.ps1
#>

param(
    [string]$OutputDir = "testing/results"
)

$ErrorActionPreference = "Stop"

$TestName = "stress"
$Timestamp = Get-Date -Format "yyyy-MM-dd_HH-mm-ss"
$ScriptDir = Split-Path -Parent $PSCommandPath
$RootDir = Split-Path -Parent $ScriptDir

Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "  Stress Test (up to 200 VUs)" -ForegroundColor Cyan
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host ""

# Pre-flight checks
Write-Host "Running pre-flight checks..." -ForegroundColor Yellow

try {
    $null = k6 version 2>&1
    Write-Host "✓ k6 is available" -ForegroundColor Green
} catch {
    Write-Host "✗ k6 is not installed" -ForegroundColor Red
    exit 1
}

$containers = docker ps --format "{{.Names}}" 2>&1
$required = @("pupverify-nginx", "pupverify-app-01", "pupverify-app-02")
$missing = $required | Where-Object { $containers -notcontains $_ }

if ($missing.Count -gt 0) {
    Write-Host "✗ Missing containers: $($missing -join ', ')" -ForegroundColor Red
    exit 1
}
Write-Host "✓ All containers running" -ForegroundColor Green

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
Write-Host "  Stage 1: Ramp to 50 VUs (30s)" -ForegroundColor White
Write-Host "  Stage 2: Hold 50 VUs (1m)" -ForegroundColor White
Write-Host "  Stage 3: Ramp to 100 VUs (30s)" -ForegroundColor White
Write-Host "  Stage 4: Hold 100 VUs (1m)" -ForegroundColor White
Write-Host "  Stage 5: Ramp to 200 VUs (30s)" -ForegroundColor White
Write-Host "  Stage 6: Hold 200 VUs (1m)" -ForegroundColor White
Write-Host "  Stage 7: Ramp down to 0 (30s)" -ForegroundColor White
Write-Host "  Total Duration: ~4.5 minutes" -ForegroundColor White
Write-Host "  Threshold: p95 less than 2000ms" -ForegroundColor White
Write-Host ""

$TestScript = Join-Path $RootDir "k6\stress-test.js"

Write-Host "Starting stress test..." -ForegroundColor Yellow
Write-Host "This will take approximately 4.5 minutes" -ForegroundColor Gray
Write-Host "Watch for performance degradation at higher load" -ForegroundColor Gray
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
    Write-Host "✓ Stress test passed thresholds" -ForegroundColor Green
} else {
    Write-Host "⚠ Stress test exceeded thresholds (expected under high load)" -ForegroundColor Yellow
    Write-Host "  Review metrics to identify breaking points" -ForegroundColor Gray
}

Write-Host "`nResults saved to:" -ForegroundColor Cyan
Write-Host "  $RawOutput" -ForegroundColor White
Write-Host "  $SummaryOutput" -ForegroundColor White
Write-Host "  $LogOutput" -ForegroundColor White

exit $exitCode
