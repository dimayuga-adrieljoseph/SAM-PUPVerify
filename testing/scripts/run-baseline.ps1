#!/usr/bin/env pwsh
<#
.SYNOPSIS
    Run baseline performance test

.DESCRIPTION
    Executes the k6 baseline test with 5 VUs for 30 seconds.
    Captures baseline metrics for response time, throughput, and error rate.

.PARAMETER OutputDir
    Directory for test results (default: testing/results)

.EXAMPLE
    .\run-baseline.ps1
    .\run-baseline.ps1 -OutputDir "custom/results"
#>

param(
    [string]$OutputDir = "testing/results"
)

$ErrorActionPreference = "Stop"

# Script metadata
$TestName = "baseline"
$Timestamp = Get-Date -Format "yyyy-MM-dd_HH-mm-ss"
$ScriptDir = Split-Path -Parent $PSCommandPath
$RootDir = Split-Path -Parent $ScriptDir

Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "  Baseline Performance Test" -ForegroundColor Cyan
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host ""

# Verify k6 is installed
Write-Host "Checking k6 installation..." -ForegroundColor Yellow
try {
    $k6Version = k6 version 2>&1 | Out-String
    Write-Host "✓ k6 is installed" -ForegroundColor Green
    Write-Host $k6Version.Trim()
} catch {
    Write-Host "✗ k6 is not installed or not in PATH" -ForegroundColor Red
    Write-Host "Install from: https://k6.io/docs/getting-started/installation/" -ForegroundColor Yellow
    exit 1
}

# Verify Docker containers are running
Write-Host "`nChecking Docker containers..." -ForegroundColor Yellow
$containers = docker ps --format "{{.Names}}" 2>&1
if ($LASTEXITCODE -ne 0) {
    Write-Host "✗ Docker is not running or not accessible" -ForegroundColor Red
    exit 1
}

$requiredContainers = @("pupverify-nginx", "pupverify-app-01", "pupverify-app-02")
$missingContainers = @()

foreach ($container in $requiredContainers) {
    if ($containers -notcontains $container) {
        $missingContainers += $container
    }
}

if ($missingContainers.Count -gt 0) {
    Write-Host "✗ Required containers are not running:" -ForegroundColor Red
    $missingContainers | ForEach-Object { Write-Host "  - $_" -ForegroundColor Red }
    Write-Host "`nStart containers with: docker-compose up -d" -ForegroundColor Yellow
    exit 1
}

Write-Host "✓ All required containers are running" -ForegroundColor Green

# Health check
Write-Host "`nPerforming health check..." -ForegroundColor Yellow
try {
    $health = Invoke-WebRequest -Uri "http://localhost/api/health" -UseBasicParsing -TimeoutSec 10
    if ($health.StatusCode -eq 200) {
        Write-Host "✓ Application is healthy" -ForegroundColor Green
    } else {
        Write-Host "✗ Application health check returned status: $($health.StatusCode)" -ForegroundColor Red
        exit 1
    }
} catch {
    Write-Host "✗ Health check failed: $($_.Exception.Message)" -ForegroundColor Red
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

# Output files
$RawOutput = Join-Path $RawDir "${TestName}_${Timestamp}.json"
$SummaryOutput = Join-Path $SummariesDir "${TestName}_${Timestamp}.txt"
$LogOutput = Join-Path $LogsDir "${TestName}_${Timestamp}.log"

Write-Host "`nTest Configuration:" -ForegroundColor Cyan
Write-Host "  Test Type: Baseline Performance" -ForegroundColor White
Write-Host "  Virtual Users: 5" -ForegroundColor White
Write-Host "  Duration: 30 seconds" -ForegroundColor White
Write-Host "  Threshold: p95 less than 500ms" -ForegroundColor White
Write-Host ""
Write-Host "Output Files:" -ForegroundColor Cyan
Write-Host "  Raw JSON: $RawOutput" -ForegroundColor White
Write-Host "  Summary: $SummaryOutput" -ForegroundColor White
Write-Host "  Log: $LogOutput" -ForegroundColor White
Write-Host ""

# Run the test
Write-Host "Starting baseline test..." -ForegroundColor Yellow
Write-Host "Press Ctrl+C to abort" -ForegroundColor Gray
Write-Host ""

$TestScript = Join-Path $RootDir "k6\baseline-test.js"

# Execute k6 with output capture
$k6Args = @(
    "run",
    "--out", "json=$RawOutput",
    "--summary-export=$SummaryOutput",
    $TestScript
)

Write-Host "Command: k6 $($k6Args -join ' ')" -ForegroundColor Gray
Write-Host ""

# Run k6 and capture output
$startTime = Get-Date
& k6 @k6Args 2>&1 | Tee-Object -FilePath $LogOutput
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
    Write-Host "✓ Baseline test passed all thresholds" -ForegroundColor Green
} else {
    Write-Host "✗ Baseline test failed - check thresholds" -ForegroundColor Red
}

Write-Host "`nResults saved to:" -ForegroundColor Cyan
Write-Host "  $RawOutput" -ForegroundColor White
Write-Host "  $SummaryOutput" -ForegroundColor White
Write-Host "  $LogOutput" -ForegroundColor White
Write-Host ""

exit $exitCode
