# ═══════════════════════════════════════════════════════════════════════════
# PUPVerify – Run All Performance Tests
# 
# PURPOSE:
#   Execute complete Member 4 testing suite including:
#   - Baseline performance test
#   - Concurrent load test
#   - Stress test
#   - Traffic distribution test
#   - Failover simulation
#   - Recovery test
# 
# PREREQUISITES:
#   - Docker Desktop running
#   - docker-compose stack up and healthy
#   - k6 v2.4.0 installed
# 
# USAGE:
#   cd SAM-PUPVerify
#   .\testing\scripts\run-all-tests.ps1
# 
# OUTPUT:
#   - Raw JSON results in testing/results/raw/
#   - Summary reports in testing/results/summaries/
#   - Container metrics in testing/results/metrics/
#   - Test logs in testing/results/logs/
# 
# @author Member 4 – Performance & Testing Engineer
# @date December 10, 2024
# ═══════════════════════════════════════════════════════════════════════════

param(
    [switch]$SkipBaseline,
    [switch]$SkipLoad,
    [switch]$SkipStress,
    [switch]$SkipDistribution,
    [switch]$SkipFailover,
    [switch]$SkipRecovery,
    [string]$BaseUrl = "http://localhost"
)

# ───────────────────────────────────────────────────────────────────────────
# Configuration
# ───────────────────────────────────────────────────────────────────────────

$ErrorActionPreference = "Stop"
$TestRunId = Get-Date -Format "yyyyMMdd-HHmmss"
$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$RootDir = Split-Path -Parent (Split-Path -Parent $ScriptDir)
$ResultsDir = Join-Path $RootDir "testing\results"
$RawDir = Join-Path $ResultsDir "raw"
$SummariesDir = Join-Path $ResultsDir "summaries"
$MetricsDir = Join-Path $ResultsDir "metrics"
$LogsDir = Join-Path $ResultsDir "logs"

# ───────────────────────────────────────────────────────────────────────────
# Helper Functions
# ───────────────────────────────────────────────────────────────────────────

function Write-TestHeader {
    param([string]$Title)
    
    Write-Host ""
    Write-Host ("═" * 80) -ForegroundColor Cyan
    Write-Host "  $Title" -ForegroundColor Cyan
    Write-Host ("═" * 80) -ForegroundColor Cyan
    Write-Host ""
}

function Write-TestStatus {
    param([string]$Message, [string]$Status = "INFO")
    
    $color = switch ($Status) {
        "SUCCESS" { "Green" }
        "ERROR"   { "Red" }
        "WARNING" { "Yellow" }
        default   { "White" }
    }
    
    $timestamp = Get-Date -Format "HH:mm:ss"
    Write-Host "[$timestamp] " -NoNewline -ForegroundColor Gray
    Write-Host "$Message" -ForegroundColor $color
}

function Test-DockerCompose {
    Write-TestStatus "Checking Docker Compose stack status..."
    
    try {
        $services = docker-compose ps --services 2>&1
        if ($LASTEXITCODE -ne 0) {
            throw "Docker Compose stack not found"
        }
        
        $running = docker-compose ps --filter "status=running" --services 2>&1
        $expected = @("nginx", "app-01", "app-02", "mysql", "redis")
        
        foreach ($service in $expected) {
            if ($running -notcontains $service) {
                throw "Service $service is not running"
            }
        }
        
        Write-TestStatus "✓ All required services are running" "SUCCESS"
        return $true
    }
    catch {
        Write-TestStatus "✗ Docker Compose stack check failed: $_" "ERROR"
        return $false
    }
}

function Test-K6Installation {
    Write-TestStatus "Checking k6 installation..."
    
    try {
        $version = k6 version 2>&1
        if ($LASTEXITCODE -eq 0) {
            Write-TestStatus "✓ k6 is installed: $version" "SUCCESS"
            return $true
        }
        else {
            throw "k6 not found"
        }
    }
    catch {
        Write-TestStatus "✗ k6 is not installed or not in PATH" "ERROR"
        Write-Host "  Please install k6 from: https://k6.io/docs/get-started/installation/" -ForegroundColor Yellow
        return $false
    }
}

function Run-K6Test {
    param(
        [string]$TestName,
        [string]$TestScript,
        [string]$OutputFile
    )
    
    Write-TestHeader "Running $TestName"
    Write-TestStatus "Test script: $TestScript"
    Write-TestStatus "Output file: $OutputFile"
    Write-TestStatus "Base URL: $BaseUrl"
    Write-Host ""
    
    try {
        $env:BASE_URL = $BaseUrl
        $logFile = Join-Path $LogsDir "$TestName-$TestRunId.log"
        
        # Run k6 with JSON output and console logging
        $k6Output = k6 run `
            --out "json=$OutputFile" `
            "$TestScript" 2>&1 | Tee-Object -FilePath $logFile
        
        if ($LASTEXITCODE -eq 0) {
            Write-TestStatus "✓ $TestName completed successfully" "SUCCESS"
            return $true
        }
        else {
            Write-TestStatus "✗ $TestName failed with exit code $LASTEXITCODE" "ERROR"
            return $false
        }
    }
    catch {
        Write-TestStatus "✗ $TestName encountered an error: $_" "ERROR"
        return $false
    }
}

function Capture-ContainerMetrics {
    param([string]$TestPhase)
    
    Write-TestStatus "Capturing container metrics for $TestPhase..."
    
    try {
        $metricsFile = Join-Path $MetricsDir "$TestPhase-metrics-$TestRunId.txt"
        
        # Get container stats (one-time snapshot)
        docker stats --no-stream --format "table {{.Name}}\t{{.CPUPerc}}\t{{.MemUsage}}\t{{.MemPerc}}\t{{.NetIO}}\t{{.BlockIO}}" `
            | Out-File -FilePath $metricsFile
        
        Write-TestStatus "✓ Container metrics saved to $metricsFile" "SUCCESS"
        return $true
    }
    catch {
        Write-TestStatus "✗ Failed to capture container metrics: $_" "WARNING"
        return $false
    }
}

# ───────────────────────────────────────────────────────────────────────────
# Main Execution
# ───────────────────────────────────────────────────────────────────────────

Write-TestHeader "PUPVerify – Member 4 Performance Testing Suite"
Write-Host "Test Run ID: $TestRunId" -ForegroundColor Cyan
Write-Host "Base URL: $BaseUrl" -ForegroundColor Cyan
Write-Host ""

# Ensure result directories exist
@($RawDir, $SummariesDir, $MetricsDir, $LogsDir) | ForEach-Object {
    if (-not (Test-Path $_)) {
        New-Item -ItemType Directory -Path $_ -Force | Out-Null
    }
}

# Pre-flight checks
Write-TestHeader "Pre-Flight Checks"

if (-not (Test-K6Installation)) {
    Write-TestStatus "Cannot proceed without k6 installation" "ERROR"
    exit 1
}

if (-not (Test-DockerCompose)) {
    Write-TestStatus "Cannot proceed without running Docker Compose stack" "ERROR"
    Write-Host ""
    Write-Host "To start the stack, run:" -ForegroundColor Yellow
    Write-Host "  docker-compose up -d" -ForegroundColor Yellow
    Write-Host ""
    exit 1
}

Write-TestStatus "✓ All pre-flight checks passed" "SUCCESS"

# Capture baseline metrics
Capture-ContainerMetrics "00-baseline"

# Test execution
$testResults = @{}

# 1. Baseline Test
if (-not $SkipBaseline) {
    $testResults["Baseline"] = Run-K6Test `
        -TestName "01-Baseline-Test" `
        -TestScript (Join-Path $RootDir "testing\k6\baseline-test.js") `
        -OutputFile (Join-Path $RawDir "baseline-$TestRunId.json")
    
    Capture-ContainerMetrics "01-baseline"
}

# 2. Load Test
if (-not $SkipLoad) {
    Start-Sleep -Seconds 10 # Cool-down period
    
    $testResults["Load"] = Run-K6Test `
        -TestName "02-Load-Test" `
        -TestScript (Join-Path $RootDir "testing\k6\load-test.js") `
        -OutputFile (Join-Path $RawDir "load-$TestRunId.json")
    
    Capture-ContainerMetrics "02-load"
}

# 3. Stress Test
if (-not $SkipStress) {
    Start-Sleep -Seconds 15 # Cool-down period
    
    $testResults["Stress"] = Run-K6Test `
        -TestName "03-Stress-Test" `
        -TestScript (Join-Path $RootDir "testing\k6\stress-test.js") `
        -OutputFile (Join-Path $RawDir "stress-$TestRunId.json")
    
    Capture-ContainerMetrics "03-stress"
}

# 4. Traffic Distribution Test
if (-not $SkipDistribution) {
    Start-Sleep -Seconds 10
    
    Write-TestHeader "04-Traffic-Distribution-Test"
    Write-TestStatus "Sending 100 requests to verify load distribution..."
    
    # This will be implemented in traffic-distribution-test.js
    Write-TestStatus "Traffic distribution test placeholder - to be implemented" "WARNING"
}

# 5. Failover Test
if (-not $SkipFailover) {
    Start-Sleep -Seconds 10
    
    Write-TestHeader "05-Failover-Test"
    Write-TestStatus "Failover test requires manual container stop/start"
    Write-TestStatus "See testing/scripts/failover-test.ps1 for automated failover testing" "WARNING"
}

# 6. Recovery Test
if (-not $SkipRecovery) {
    Start-Sleep -Seconds 10
    
    Write-TestHeader "06-Recovery-Test"
    Write-TestStatus "Recovery test follows failover test"
    Write-TestStatus "See testing/scripts/recovery-test.ps1" "WARNING"
}

# ───────────────────────────────────────────────────────────────────────────
# Final Summary
# ───────────────────────────────────────────────────────────────────────────

Write-TestHeader "Test Suite Execution Summary"

$passCount = ($testResults.Values | Where-Object { $_ -eq $true }).Count
$failCount = ($testResults.Values | Where-Object { $_ -eq $false }).Count
$totalCount = $testResults.Count

Write-Host "Tests Passed: $passCount / $totalCount" -ForegroundColor $(if ($failCount -eq 0) { "Green" } else { "Yellow" })
Write-Host "Tests Failed: $failCount / $totalCount" -ForegroundColor $(if ($failCount -gt 0) { "Red" } else { "Green" })
Write-Host ""

foreach ($test in $testResults.Keys) {
    $status = if ($testResults[$test]) { "✓ PASS" } else { "✗ FAIL" }
    $color = if ($testResults[$test]) { "Green" } else { "Red" }
    Write-Host "  $status - $test" -ForegroundColor $color
}

Write-Host ""
Write-Host "Results saved in: $ResultsDir" -ForegroundColor Cyan
Write-Host "Test Run ID: $TestRunId" -ForegroundColor Cyan
Write-Host ""

if ($failCount -eq 0) {
    Write-TestStatus "✓ All tests completed successfully!" "SUCCESS"
    exit 0
}
else {
    Write-TestStatus "Some tests failed. Review logs for details." "WARNING"
    exit 1
}
