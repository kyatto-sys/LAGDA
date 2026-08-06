# =============================================================================
# LAGDA kiosk launcher (Windows dev machine)
# Starts: YOLO gate (LAGDA-YOLO) + GM67 scanner + sync worker + connectivity.
#   .\run.ps1              foreground; Ctrl+C stops all
#   .\run.ps1 -Background  detached; use .\stop.ps1 to stop
# Logs:  .\logs\<service>.log
#
# PARA SAAN ITO: ito ang Windows na bersyon ng run.sh — para ma-test ang
# buong kiosk sa laptop bago ilipat sa Raspberry Pi. Bawat service ay
# tumatakbo sa sariling proseso (cmd.exe), at ang bawat PID ay naka-save
# sa logs/ para magamit ng stop.ps1.
# =============================================================================
param([switch]$Background)

$ErrorActionPreference = "Stop"
$ROOT = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $ROOT
New-Item -ItemType Directory -Path "$ROOT\logs" -Force | Out-Null

function Start-Service-Proc {
    param([string]$Name, [string]$Cmd)
    $log = "$ROOT\logs\$Name.log"
    Write-Host "[launcher] starting $Name ..."
    $proc = Start-Process -FilePath "cmd.exe" -ArgumentList "/c", $Cmd `
        -RedirectStandardOutput $log -RedirectStandardError "$log.err" `
        -PassThru -WindowStyle Hidden
    Set-Content -Path "$ROOT\logs\$Name.pid" -Value $proc.Id
    Write-Host "[launcher] $name up (pid $($proc.Id), log logs\$Name.log)"
}

$services = [ordered]@{}

# --- YOLO gate (uses LAGDA-YOLO venv if present) ---
$yoloPy = "$ROOT\LAGDA-YOLO\venv\Scripts\python.exe"
if (-not (Test-Path $yoloPy)) { $yoloPy = "python" }
$services["yolo"] = "cd /d `"$ROOT\LAGDA-YOLO`" && set PYTHONPATH=. && `"$yoloPy`" -m src.vehicle_pass_detection.app"

# --- kiosk services ---
$services["scanner"]      = "python `"$ROOT\scanner.py`""
$services["sync"]         = "python `"$ROOT\sync_worker.py`""
$services["connectivity"] = "python `"$ROOT\connectivity.py`""

if ($Background) {
    foreach ($kv in $services.GetEnumerator()) {
        Start-Service-Proc -Name $kv.Key -Cmd $kv.Value
    }
    Write-Host "[launcher] all started in background. Stop with: .\stop.ps1"
    exit 0
}

# Foreground: each service gets its own process; Ctrl+C here does NOT stop
# children on Windows, so track them and stop on exit.
$procs = @()
foreach ($kv in $services.GetEnumerator()) {
    Start-Service-Proc -Name $kv.Key -Cmd $kv.Value | Out-Null
    $procs += Get-Content "$ROOT\logs\$($kv.Key).pid"
}

Write-Host "[launcher] kiosk running. Press Ctrl+C to stop."
try {
    Wait-Process -Id $procs -ErrorAction SilentlyContinue
} finally {
    Write-Host "[launcher] stopping services..."
    foreach ($p in $procs) {
        Stop-Process -Id $p -Force -ErrorAction SilentlyContinue
    }
}
