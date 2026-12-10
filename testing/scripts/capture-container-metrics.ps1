#!/usr/bin/env pwsh
<#
.SYNOPSIS
    Capture Docker container metrics during test execution

.DESCRIPTION
    Monitors CPU and memory usage for all PUPVerify containers.
    Outputs CSV file with timestamped metrics for performance analysis.

.PARAMETER Duration
    Monitoring duration in seconds (default: 300)

.PARAMETER Interval
    Sampling interval in seconds (default: 2)

.PARAMETER OutputFile
    Path to output CSV file (default: testing/results/metrics/container_metrics_<timestamp>.csv)

.PARAMETER TestLabel
    Label to identify the test run (default: "manual")

.EXAMPLE
    .\capture-container-metrics.ps1 -Duration 180 -TestLabel "baseline"
    .\capture-container-metrics.ps1 -Duration 300 -Interval 5 -TestLabel "stress"
#>

param(
    [int]$Duration = 300,
    [int]$Interval = 2,
    [string]$OutputFile = "",
    [string]$TestLabel = "manual"
)

$ErrorActionPreference = "Stop"

$Timestamp = Get-Date -Format "yyyy-MM-dd_HH-mm-ss"
$ScriptDir = Split-Path -Parent $PSCommandPath
$RootDir = Split-Path -Parent $ScriptDir

# Default output file
if ([string]::IsNullOrEmpty($OutputFile)) {
    $MetricsDir = Join-Path $RootDir "results\metrics"
    if (-not (Test-Path $MetricsDir)) {
        New-Item -Path $MetricsDir -ItemType Directory -Force | Out-Null
    }
    $OutputFile = Join-Path $MetricsDir "container_metrics_${TestLabel}_${Timestamp}.csv"
}

Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "  Container Metrics Capture" -ForegroundColor Cyan
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Configuration:" -ForegroundColor Yellow
Write-Host "  Duration: $Duration seconds" -ForegroundColor White
Write-Host "  Interval: $Interval seconds" -ForegroundColor White
Write-Host "  Test Label: $TestLabel" -ForegroundColor White
Write-Host "  Output: $OutputFile" -ForegroundColor White
Write-Host ""

# Verify Docker is accessible
try {
    $null = docker ps 2>&1
    Write-Host "✓ Docker is accessible" -ForegroundColor Green
} catch {
    Write-Host "✗ Docker is not running or not accessible" -ForegroundColor Red
    exit 1
}

# Target containers
$TargetContainers = @(
    "pupverify-nginx",
    "pupverify-app-01",
    "pupverify-app-02",
    "pupverify-mysql",
    "pupverify-redis"
)

# Verify containers are running
Write-Host "`nVerifying containers..." -ForegroundColor Yellow
$runningContainers = docker ps --format "{{.Names}}" 2>&1
$missingContainers = @()

foreach ($container in $TargetContainers) {
    if ($runningContainers -notcontains $container) {
        $missingContainers += $container
        Write-Host "  ✗ $container - NOT RUNNING" -ForegroundColor Red
    } else {
        Write-Host "  ✓ $container" -ForegroundColor Green
    }
}

if ($missingContainers.Count -gt 0) {
    Write-Host "`n⚠ Warning: Some containers are not running" -ForegroundColor Yellow
    Write-Host "Proceeding with available containers..." -ForegroundColor Gray
}

# Initialize CSV with headers
$csvHeaders = "timestamp,test_label,container,cpu_percent,memory_usage_mb,memory_limit_mb,memory_percent,network_in_mb,network_out_mb,block_in_mb,block_out_mb"
Set-Content -Path $OutputFile -Value $csvHeaders

Write-Host "`nStarting metrics collection..." -ForegroundColor Yellow
Write-Host "Press Ctrl+C to stop early" -ForegroundColor Gray
Write-Host ""

$startTime = Get-Date
$samplesCollected = 0
$iterations = [math]::Ceiling($Duration / $Interval)

try {
    for ($i = 0; $i -lt $iterations; $i++) {
        $currentTime = Get-Date
        $elapsed = ($currentTime - $startTime).TotalSeconds
        
        # Get stats for all containers at once
        $statsOutput = docker stats --no-stream --format "{{.Name}},{{.CPUPerc}},{{.MemUsage}},{{.MemPerc}},{{.NetIO}},{{.BlockIO}}" 2>&1
        
        foreach ($line in $statsOutput) {
            # Parse docker stats output: name,cpu%,mem usage/limit,mem%,net in/out,block in/out
            $parts = $line -split ','
            if ($parts.Count -ge 6) {
                $containerName = $parts[0].Trim()
                
                # Only process target containers
                if ($TargetContainers -contains $containerName) {
                    $cpuRaw = $parts[1].Trim()
                    $memRaw = $parts[2].Trim()
                    $memPercRaw = $parts[3].Trim()
                    $netRaw = $parts[4].Trim()
                    $blockRaw = $parts[5].Trim()
                    
                    # Parse CPU (remove %)
                    $cpuPercent = $cpuRaw -replace '%', ''
                    
                    # Parse Memory (format: "123MiB / 456MiB" or "1.5GiB / 4GiB")
                    if ($memRaw -match '([\d.]+)([KMGT]?i?B)\s*/\s*([\d.]+)([KMGT]?i?B)') {
                        $memUsage = [double]$matches[1]
                        $memUsageUnit = $matches[2]
                        $memLimit = [double]$matches[3]
                        $memLimitUnit = $matches[4]
                        
                        # Convert to MB
                        $memUsageMB = switch ($memUsageUnit) {
                            { $_ -like '*GiB' } { $memUsage * 1024 }
                            { $_ -like '*MiB' } { $memUsage }
                            { $_ -like '*KiB' } { $memUsage / 1024 }
                            default { $memUsage }
                        }
                        
                        $memLimitMB = switch ($memLimitUnit) {
                            { $_ -like '*GiB' } { $memLimit * 1024 }
                            { $_ -like '*MiB' } { $memLimit }
                            { $_ -like '*KiB' } { $memLimit / 1024 }
                            default { $memLimit }
                        }
                    } else {
                        $memUsageMB = 0
                        $memLimitMB = 0
                    }
                    
                    # Parse Memory % (remove %)
                    $memPercent = $memPercRaw -replace '%', ''
                    
                    # Parse Network I/O (format: "1.2MB / 3.4MB")
                    if ($netRaw -match '([\d.]+)([KMGT]?B)\s*/\s*([\d.]+)([KMGT]?B)') {
                        $netIn = [double]$matches[1]
                        $netInUnit = $matches[2]
                        $netOut = [double]$matches[3]
                        $netOutUnit = $matches[4]
                        
                        $netInMB = switch ($netInUnit) {
                            'GB' { $netIn * 1024 }
                            'MB' { $netIn }
                            'kB' { $netIn / 1024 }
                            default { $netIn }
                        }
                        
                        $netOutMB = switch ($netOutUnit) {
                            'GB' { $netOut * 1024 }
                            'MB' { $netOut }
                            'kB' { $netOut / 1024 }
                            default { $netOut }
                        }
                    } else {
                        $netInMB = 0
                        $netOutMB = 0
                    }
                    
                    # Parse Block I/O (similar format)
                    if ($blockRaw -match '([\d.]+)([KMGT]?B)\s*/\s*([\d.]+)([KMGT]?B)') {
                        $blockIn = [double]$matches[1]
                        $blockInUnit = $matches[2]
                        $blockOut = [double]$matches[3]
                        $blockOutUnit = $matches[4]
                        
                        $blockInMB = switch ($blockInUnit) {
                            'GB' { $blockIn * 1024 }
                            'MB' { $blockIn }
                            'kB' { $blockIn / 1024 }
                            default { $blockIn }
                        }
                        
                        $blockOutMB = switch ($blockOutUnit) {
                            'GB' { $blockOut * 1024 }
                            'MB' { $blockOut }
                            'kB' { $blockOut / 1024 }
                            default { $blockOut }
                        }
                    } else {
                        $blockInMB = 0
                        $blockOutMB = 0
                    }
                    
                    # Write CSV row
                    $timestamp = $currentTime.ToString("yyyy-MM-dd HH:mm:ss")
                    $csvRow = "$timestamp,$TestLabel,$containerName,$cpuPercent,$([math]::Round($memUsageMB, 2)),$([math]::Round($memLimitMB, 2)),$memPercent,$([math]::Round($netInMB, 2)),$([math]::Round($netOutMB, 2)),$([math]::Round($blockInMB, 2)),$([math]::Round($blockOutMB, 2))"
                    Add-Content -Path $OutputFile -Value $csvRow
                    
                    $samplesCollected++
                }
            }
        }
        
        # Progress update
        $remaining = $Duration - [math]::Floor($elapsed)
        Write-Host "`r[$([math]::Floor($elapsed))s / ${Duration}s] Samples: $samplesCollected | Remaining: ${remaining}s" -NoNewline -ForegroundColor Cyan
        
        # Sleep until next interval
        if ($i -lt $iterations - 1) {
            Start-Sleep -Seconds $Interval
        }
    }
} catch {
    Write-Host "`n`n⚠ Collection interrupted: $($_.Exception.Message)" -ForegroundColor Yellow
} finally {
    Write-Host "`n"
}

$endTime = Get-Date
$actualDuration = ($endTime - $startTime).TotalSeconds

Write-Host ""
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "  Collection Complete" -ForegroundColor Cyan
Write-Host "=====================================" -ForegroundColor Cyan
Write-Host "Duration: $([math]::Round($actualDuration, 2))s" -ForegroundColor White
Write-Host "Samples Collected: $samplesCollected" -ForegroundColor White
Write-Host "Output File: $OutputFile" -ForegroundColor White
Write-Host ""

# Quick statistics summary
Write-Host "Generating summary statistics..." -ForegroundColor Yellow

$metrics = Import-Csv -Path $OutputFile
$containerGroups = $metrics | Group-Object -Property container

foreach ($group in $containerGroups) {
    $containerName = $group.Name
    $data = $group.Group
    
    if ($data.Count -gt 0) {
        $avgCPU = ($data.cpu_percent | Measure-Object -Average).Average
        $maxCPU = ($data.cpu_percent | Measure-Object -Maximum).Maximum
        $avgMem = ($data.memory_usage_mb | Measure-Object -Average).Average
        $maxMem = ($data.memory_usage_mb | Measure-Object -Maximum).Maximum
        
        Write-Host "`n$containerName:" -ForegroundColor Cyan
        Write-Host "  CPU: avg=$([math]::Round($avgCPU, 2))%, max=$([math]::Round($maxCPU, 2))%" -ForegroundColor White
        Write-Host "  Memory: avg=$([math]::Round($avgMem, 2))MB, max=$([math]::Round($maxMem, 2))MB" -ForegroundColor White
    }
}

Write-Host ""
Write-Host "✓ Metrics collection completed successfully" -ForegroundColor Green
