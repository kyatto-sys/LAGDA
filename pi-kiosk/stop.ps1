# =============================================================================
# LAGDA kiosk — stop all background services started with .\run.ps1 -Background
# Uses taskkill /T so the whole process tree (cmd wrapper + python child) dies.
#
# PARA SAAN ITO: katulad ng stop.sh — pinapatay nito ang lahat ng kiosk
# service gamit ang naka-save na PID files. Ginagamit ang taskkill /T
# (tree kill) kasi sa Windows, ang bawat service ay may cmd.exe na
# naglalaman ng python child — kailangang patayin ang BUONG puno ng
# proseso para walang maiiwan na orphan.
# =============================================================================
$ErrorActionPreference = "SilentlyContinue"
$ROOT = Split-Path -Parent $MyInvocation.MyCommand.Path

Get-ChildItem "$ROOT\logs\*.pid" | ForEach-Object {
    $pidId = Get-Content $_.FullName
    $proc = Get-Process -Id $pidId -ErrorAction SilentlyContinue
    if ($proc) {
        & taskkill.exe /PID $pidId /T /F | Out-Null
        Write-Host "[stop] stopped $($_.BaseName) (pid $pidId)"
    } else {
        Write-Host "[stop] $($_.BaseName) not running"
    }
    Remove-Item $_.FullName
}
Write-Host "[stop] done."
