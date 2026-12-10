# ═══════════════════════════════════════════════════════════════════════════
# PUPVerify – Container Resource Monitoring Script
# 
# PURPOSE:
#   Continuously monitor Docker container resource utilization during tests.
#   Addresses the gap identified in the manuscript: CPU and memory metrics
#   were not captured in previous test executions.
# 
# METRICS CAPTURED:
#   - CPU percentage per container
#   - Memory usage (MB)
#   - Memory percentage
#   - Network I/O
#   - Block I/O
# 
# USAGE:
#   # Start monitoring (runs in foreground)
#   .\testing\scripts\monitor-containers.ps1 -Duration 300 -Interval 5
#   
#   # Save to CSV
#   .\testing\scripts\monitor-containers.ps1 -Duration 180 -OutputCSV monitoring-results.csv
# 
# OPTIONS:
#   -Duration    : Monitoring duration in seconds (default: 60)
#   -Interval    : Sampling interval in seconds (default: 2)
#   -OutputCSV   : Save results to CSV file
#   -OutputJSON  : Save results to JSON file
#   -Services    : Specific services to monitor (default: all PUPVerify services)
# 
# @author Member 4 – Performance & Testing Engineer
# @date December 10, 2024
# ═══════════════════════════════════════════════════════════════════════════

param(
    [int]$Duration = 60,
    [int]$Interval = 2,
    [string]$OutputCSV = "",
    [string]$OutputJSON = "",
    [string[]]$Services = @("pupverify-nginx", "pupverify-app-01", "pupverify-app-02", "pupverify-mysql", "pupverify-redis")
)

# ───────────────────────────────────────────────────────────────────────────
# Configuration
# ───────────────────────────────────────────────────────────────────────────

$ErrorActionPreference = "Continue"
$results = @()
$startTime = Get-Date

# ───────────────────────────────────────────────────────────────────────────
# Helper Functions
# ───────────────────────────────────────────────────────────────────────────

function Write-MonitorHeader {
    Clear-Host
    Write-Host "═══════════════════════════════════════════════════════════════════════════" -ForegroundColor Cyan
    Write-Host "  PUPVerify – Container Resource Monitor" -ForegroundColor Cyan
    Write-Host "═══════════════════════════════════════════════════════════════════════════" -ForegroundColor Cyan
    Write-Host ""
    Write-Host "Monitoring Duration: $Duration seconds" -ForegroundColor Yellow
    Write-Host "Sampling Interval: $Interval seconds" -ForegroundColor Yellow
    Write-Host "Start Time: $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')" -ForegroundColor Yellow
    if ($OutputCSV) {
        Write-Host "Output CSV: $OutputCSV" -ForegroundColor Yellow
    }
    if ($OutputJSON) {
        Write-Host "Output JSON: $OutputJSON" -ForegroundColor Yellow
    }
    Write-Host ""
    Write-Host "Press Ctrl+C to stop monitoring early" -ForegroundColor Gray
    Write-Host "───────────────────────────────────────────────────────────────────────────" -ForegroundColor Gray
    Write-Host ""
}

function Parse-DockerStats {
    param([string]$StatsLine)
    
    # Docker stats format: NAME CPU % MEM USAGE / LIMIT MEM % NET I/O BLOCK I/O
    $parts = $StatsLine -split '\s{2,}' # Split by 2+ spaces
    
    if ($parts.Count -ge 7) {
        try {
            $memUsage = $parts[2] -replace '[^0-9.]', ''
            $memLimit = ($parts[2] -split '/')[1] -replace '[^0-9.]', ''
            
            return [PSCustomObject]@{
                Name = $parts[0].Trim()
                CPU = $parts[1].Trim() -replace '%', ''
                MemoryUsageMB = [math]::Round([double]$memUsage, 2)
                MemoryLimitMB = if ($memLimit) { [math]::Round([double]$memLimit, 2) } else { 0 }
                MemoryPercent = $parts[3].Trim() -replace '%', ''
                NetworkIO = $parts[4].Trim()
                BlockIO = $parts[5].Trim()
                Timestamp = Get-Date -Format 'yyyy-MM-dd HH:mm:ss'
            }
        }
        catch {
            return $null
        }
    }
    return $null
}

function Display-CurrentMetrics {
    param([array]$Metrics)
    
    Write-Host "`n$(' ' * 10)Container$(' ' * 15)CPU %$(' ' * 5)Memory (MB)$(' ' * 5)Mem %$(' ' * 5)Net I/O$(' ' * 10)Block I/O"
    Write-Host ("─" * 100) -ForegroundColor Gray
    
    foreach ($metric in $Metrics) {
        if ($metric) {
            $containerDisplay = $metric.Name.PadRight(25)
            $cpuDisplay = $metric.CPU.PadLeft(8)
            $memDisplay = "$($metric.MemoryUsageMB)".PadLeft(12)
            $memPctDisplay = $metric.MemoryPercent.PadLeft(8)
            $netDisplay = $metric.NetworkIO.PadRight(20)
            $blockDisplay = $metric.BlockIO.PadRight(15)
            
            Write-Host "$containerDisplay $cpuDisplay $memDisplay $memPctDisplay $netDisplay $blockDisplay"
        }
    }
}

function Save-ResultsToCSV {
    param([array]$Data, [string]$FilePath)
    
    try {
        $Data | Export-Csv -Path $FilePath -NoTypeInformation -Force
        Write-Host "`n✓ Results saved to CSV: $FilePath" -ForegroundColor Green
    }
    catch {
        Write-Host "`n✗ Failed to save CSV: $_" -ForegroundColor Red
    }
}

function Save-ResultsToJSON {
    param([array]$Data, [string]$FilePath)
    
    try {
        $Data | ConvertTo-Json -Depth 3 | Out-File -FilePath $FilePath -Force
        Write-Host "✓ Results saved to JSON: $FilePath" -ForegroundColor Green
    }
    catch {
        Write-Host "✗ Failed to save JSON: $_" -ForegroundColor Red
    }
}

function Calculate-Statistics {
    param([array]$Data, [string]$ContainerName)
    
    $containerData = $Data | Where-Object { $_.Name -eq $ContainerName }
    
    if ($containerData.Count -eq 0) {
        return $null
    }
    
    $cpuValues = $containerData | ForEach-Object { [double]$_.CPU }
    $memValues = $containerData | ForEach-Object { [double]$_.MemoryUsageMB }
    $memPctValues = $containerData | ForEach-Object { [double]$_.MemoryPercent }
    
    return [PSCustomObject]@{
        Container = $ContainerName
        SampleCount = $containerData.Count
        AvgCPU = [math]::Round(($cpuValues | Measure-Object -Average).Average, 2)
        MinCPU = [math]::Round(($cpuValues | Measure-Object -Minimum).Minimum, 2)
        MaxCPU = [math]::Round(($cpuValues | Measure-Object -Maximum).Maximum, 2)
        AvgMemoryMB = [math]::Round(($memValues | Measure-Object -Average).Average, 2)
        MinMemoryMB = [math]::Round(($memValues | Measure-Object -Minimum).Minimum, 2)
        MaxMemoryMB = [math]::Round(($memValues | Measure-Object -Maximum).Maximum, 2)
        AvgMemoryPct = [math]::Round(($memPctValues | Measure-Object -Average).Average, 2)
    }
}

# ───────────────────────────────────────────────────────────────────────────
# Main Monitoring Loop
# ───────────────────────────────────────────────────────────────────────────

Write-MonitorHeader

$iterations = [math]::Floor($Duration / $Interval)
$currentIteration = 0

while ($currentIteration -lt $iterations) {
    $elapsed = ((Get-Date) - $startTime).TotalSeconds
    
    Write-Host "`rElapsed: $([math]::Floor($elapsed))s / ${Duration}s | Samples: $($currentIteration + 1) / $iterations" -NoNewline -ForegroundColor Cyan
    
    # Get current stats
    $statsOutput = docker stats --no-stream --format "{{.Name}}\t\t{{.CPUPerc}}\t\t{{.MemUsage}}\t\t{{.MemPerc}}\t\t{{.NetIO}}\t\t{{.BlockIO}}" 2>&1
    
    if ($LASTEXITCODE -eq 0) {
        $currentMetrics = @()
        
        foreach ($line in $statsOutput -split "`n") {
            if ($line.Trim() -eq "") { continue }
            
            $metric = Parse-DockerStats $line
            if ($metric -and $Services -contains $metric.Name) {
                $results += $metric
                $currentMetrics += $metric
            }
        }
        
        # Display current snapshot
        Write-Host "`n"
        Display-CurrentMetrics $currentMetrics
    }
    else {
        Write-Host "`n✗ Failed to get Docker stats" -ForegroundColor Red
    }
    
    $currentIteration++
    
    if ($currentIteration -lt $iterations) {
        Start-Sleep -Seconds $Interval
    }
}

# ───────────────────────────────────────────────────────────────────────────
# Final Summary
# ───────────────────────────────────────────────────────────────────────────

Write-Host "`n"
Write-Host "═══════════════════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host "  Monitoring Complete - Statistical Summary" -ForegroundColor Cyan
Write-Host "═══════════════════════════════════════════════════════════════════════════" -ForegroundColor Cyan
Write-Host ""

foreach ($service in $Services) {
    $stats = Calculate-Statistics -Data $results -ContainerName $service
    
    if ($stats) {
        Write-Host "$($stats.Container):" -ForegroundColor Yellow
        Write-Host "  CPU:    Avg=$($stats.AvgCPU)% | Min=$($stats.MinCPU)% | Max=$($stats.MaxCPU)%"
        Write-Host "  Memory: Avg=$($stats.AvgMemoryMB)MB | Min=$($stats.MinMemoryMB)MB | Max=$($stats.MaxMemoryMB)MB"
        Write-Host "  Memory: Avg=$($stats.AvgMemoryPct)% of limit"
        Write-Host "  Samples: $($stats.SampleCount)"
        Write-Host ""
    }
}

# Save results if requested
if ($OutputCSV) {
    Save-ResultsToCSV -Data $results -FilePath $OutputCSV
}

if ($OutputJSON) {
    Save-ResultsToJSON -Data $results -FilePath $OutputJSON
}

Write-Host "Total samples collected: $($results.Count)" -ForegroundColor Green
Write-Host "Monitoring duration: $([math]::Round(((Get-Date) - $startTime).TotalSeconds, 1))s" -ForegroundColor Green
Write-Host ""
