#!/usr/bin/env pwsh
<#
.SYNOPSIS
    Collect test evidence and organize screenshots

.DESCRIPTION
    Automates collection of test evidence including:
    - Container status screenshots
    - Log file captures
    - Performance metrics visualization
    - Test result summaries
    - Evidence organization per testing/README.md checklist

.PARAMETER TestRun
    Identifier for this test run (default: timestamp)

.PARAMETER ScreenshotsDir
    Directory containing manual screenshots (default: testing/screenshots)

.PARAMETER OutputDir
    Directory for organized evidence (default: testing/results)

.EXAMPLE
    .\collect-test-evidence.ps1 -TestRun "baseline-001"
#>

param(
    [string]$TestRun = (Get-Date -Format "yyyy-MM-dd_HH-mm-ss"),
    [string]$ScreenshotsDir = "testing/screenshots",
    [string]$OutputDir = "testing/results"
)

$ErrorActionPreference = "Stop"

$ScriptDir = Split-Path -Parent $PSCommandPath
$RootDir = Split-Path -Parent $ScriptDir

Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "  Test Evidence Collection" -ForegroundColor Cyan
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Test Run: $TestRun" -ForegroundColor Yellow
Write-Host ""

# Create evidence directories
$EvidenceDir = Join-Path $OutputDir "evidence\$TestRun"
$LogsDir = Join-Path $EvidenceDir "logs"
$StatusDir = Join-Path $EvidenceDir "status"
$ScreenshotsOrg = Join-Path $EvidenceDir "screenshots"

@($EvidenceDir, $LogsDir, $StatusDir, $ScreenshotsOrg) | ForEach-Object {
    if (-not (Test-Path $_)) {
        New-Item -Path $_ -ItemType Directory -Force | Out-Null
    }
}

Write-Host "Evidence will be collected to:" -ForegroundColor Cyan
Write-Host "  $EvidenceDir" -ForegroundColor White
Write-Host ""

# 1. Capture container status
Write-Host "[1/7] Capturing container status..." -ForegroundColor Yellow

try {
    $containerStatus = docker ps -a --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}" | Out-String
    $containerStatusFile = Join-Path $StatusDir "container_status.txt"
    Set-Content -Path $containerStatusFile -Value $containerStatus
    Write-Host "  ✓ Container status saved" -ForegroundColor Green
} catch {
    Write-Host "  ✗ Failed to capture container status: $($_.Exception.Message)" -ForegroundColor Red
}

# 2. Capture container health
Write-Host "[2/7] Checking container health..." -ForegroundColor Yellow

$healthChecks = @()
$containers = @("pupverify-nginx", "pupverify-app-01", "pupverify-app-02", "pupverify-mysql", "pupverify-redis")

foreach ($container in $containers) {
    try {
        $inspect = docker inspect $container 2>&1 | ConvertFrom-Json
        $state = $inspect.State
        $healthChecks += [PSCustomObject]@{
            Container = $container
            Status = $state.Status
            Health = if ($state.Health) { $state.Health.Status } else { "N/A" }
            Running = $state.Running
            ExitCode = $state.ExitCode
        }
    } catch {
        $healthChecks += [PSCustomObject]@{
            Container = $container
            Status = "Error"
            Health = "Error"
            Running = $false
            ExitCode = -1
        }
    }
}

$healthFile = Join-Path $StatusDir "health_checks.csv"
$healthChecks | Export-Csv -Path $healthFile -NoTypeInformation
Write-Host "  ✓ Health checks saved ($($healthChecks.Count) containers)" -ForegroundColor Green

# 3. Collect Docker logs
Write-Host "[3/7] Collecting Docker logs..." -ForegroundColor Yellow

foreach ($container in $containers) {
    try {
        $logFile = Join-Path $LogsDir "${container}_logs.txt"
        docker logs $container --tail 500 2>&1 | Out-File -FilePath $logFile -Encoding utf8
        Write-Host "  ✓ $container logs saved" -ForegroundColor Green
    } catch {
        Write-Host "  ✗ Failed to capture logs for $container" -ForegroundColor Red
    }
}

# 4. Capture Nginx configuration
Write-Host "[4/7] Capturing Nginx configuration..." -ForegroundColor Yellow

try {
    $nginxConfDir = Join-Path $StatusDir "nginx_config"
    if (-not (Test-Path $nginxConfDir)) {
        New-Item -Path $nginxConfDir -ItemType Directory -Force | Out-Null
    }
    
    # Copy from container
    docker cp pupverify-nginx:/etc/nginx/conf.d/upstream.conf "$nginxConfDir/upstream.conf" 2>&1 | Out-Null
    docker cp pupverify-nginx:/etc/nginx/nginx.conf "$nginxConfDir/nginx.conf" 2>&1 | Out-Null
    
    Write-Host "  ✓ Nginx configuration captured" -ForegroundColor Green
} catch {
    Write-Host "  ⚠ Nginx config capture failed (continuing...)" -ForegroundColor Yellow
}

# 5. Organize screenshots
Write-Host "[5/7] Organizing screenshots..." -ForegroundColor Yellow

$screenshotCategories = @{
    "01" = "Container status overview"
    "02" = "Baseline test execution"
    "03" = "Load test results"
    "04" = "Stress test results"
    "05" = "Traffic distribution validation"
    "06" = "Container metrics dashboard"
    "07" = "Container failover simulation"
    "08" = "Service recovery validation"
    "09" = "Performance charts"
}

$organizedCount = 0
foreach ($category in $screenshotCategories.Keys) {
    $categoryDir = Join-Path $ScreenshotsDir $category
    $destDir = Join-Path $ScreenshotsOrg $category
    
    if (Test-Path $categoryDir) {
        if (-not (Test-Path $destDir)) {
            New-Item -Path $destDir -ItemType Directory -Force | Out-Null
        }
        
        $files = Get-ChildItem -Path $categoryDir -File
        foreach ($file in $files) {
            Copy-Item -Path $file.FullName -Destination $destDir -Force
            $organizedCount++
        }
    }
}

Write-Host "  ✓ $organizedCount screenshots organized" -ForegroundColor Green

# 6. Create screenshot index
Write-Host "[6/7] Creating screenshot index..." -ForegroundColor Yellow

$indexContent = @"
# Screenshot Index - Test Run: $TestRun
Generated: $(Get-Date -Format "yyyy-MM-dd HH:mm:ss")

## Screenshot Categories

"@

foreach ($category in ($screenshotCategories.Keys | Sort-Object)) {
    $categoryDir = Join-Path $ScreenshotsOrg $category
    $description = $screenshotCategories[$category]
    
    $indexContent += "`n### Category $category - $description`n`n"
    
    if (Test-Path $categoryDir) {
        $files = Get-ChildItem -Path $categoryDir -File | Sort-Object Name
        if ($files.Count -gt 0) {
            foreach ($file in $files) {
                $indexContent += "- ``$($file.Name)``  `n"
            }
        } else {
            $indexContent += "_No screenshots in this category_`n"
        }
    } else {
        $indexContent += "_Category directory not found_`n"
    }
}

$indexFile = Join-Path $EvidenceDir "SCREENSHOT_INDEX.md"
Set-Content -Path $indexFile -Value $indexContent
Write-Host "  ✓ Screenshot index created" -ForegroundColor Green

# 7. Generate evidence checklist
Write-Host "[7/7] Generating evidence checklist..." -ForegroundColor Yellow

$checklistContent = @"
# Evidence Checklist - Test Run: $TestRun
Generated: $(Get-Date -Format "yyyy-MM-dd HH:mm:ss")

## Required Evidence Items

### Docker & Infrastructure
- [ ] Container status (docker ps output)
- [ ] Container health checks
- [ ] Container logs (all 5 services)
- [ ] Nginx configuration files

### Performance Tests
- [ ] Baseline test results (5 VUs, 30s)
- [ ] Load test results (50 VUs, 3.5m)
- [ ] Stress test results (up to 200 VUs, 4.5m)
- [ ] Traffic distribution test results
- [ ] Container metrics (CPU/Memory) during tests

### Resilience Tests
- [ ] Failover test results (stop app-01)
- [ ] Recovery test results (restart app-01)
- [ ] Load distribution validation

### Screenshots (9 categories)
- [ ] 01 - Container status overview
- [ ] 02 - Baseline test execution
- [ ] 03 - Load test results
- [ ] 04 - Stress test results
- [ ] 05 - Traffic distribution validation
- [ ] 06 - Container metrics dashboard
- [ ] 07 - Container failover simulation
- [ ] 08 - Service recovery validation
- [ ] 09 - Performance charts

### Reports & Analysis
- [ ] Functional test matrix
- [ ] Performance report (response times, throughput, errors)
- [ ] Failure simulation report (failover, recovery)
- [ ] Test summary document

## Evidence Location

All evidence files are organized in:
``$EvidenceDir``

### Directory Structure
```
evidence/$TestRun/
├── logs/                     # Container logs
├── status/                   # Container status & health
├── screenshots/              # Organized screenshots (01-09)
├── SCREENSHOT_INDEX.md       # This index
└── EVIDENCE_CHECKLIST.md     # This checklist
```

## Notes

Add any test-specific notes or observations here:

"@

$checklistFile = Join-Path $EvidenceDir "EVIDENCE_CHECKLIST.md"
Set-Content -Path $checklistFile -Value $checklistContent
Write-Host "  ✓ Evidence checklist created" -ForegroundColor Green

# Summary
Write-Host ""
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "  Collection Complete" -ForegroundColor Cyan
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Evidence Summary:" -ForegroundColor Yellow
Write-Host "  Container Status: $StatusDir" -ForegroundColor White
Write-Host "  Logs: $LogsDir" -ForegroundColor White
Write-Host "  Screenshots: $ScreenshotsOrg" -ForegroundColor White
Write-Host ""
Write-Host "Generated Files:" -ForegroundColor Yellow
Write-Host "  - container_status.txt" -ForegroundColor White
Write-Host "  - health_checks.csv" -ForegroundColor White
Write-Host "  - Container logs (5 files)" -ForegroundColor White
Write-Host "  - SCREENSHOT_INDEX.md" -ForegroundColor White
Write-Host "  - EVIDENCE_CHECKLIST.md" -ForegroundColor White
Write-Host ""
Write-Host "Next Steps:" -ForegroundColor Cyan
Write-Host "1. Review EVIDENCE_CHECKLIST.md" -ForegroundColor White
Write-Host "2. Capture missing screenshots" -ForegroundColor White
Write-Host "3. Run remaining tests if needed" -ForegroundColor White
Write-Host "4. Generate performance charts" -ForegroundColor White
Write-Host ""
Write-Host "✓ Evidence collection completed" -ForegroundColor Green
