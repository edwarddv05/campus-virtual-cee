# Detiene el servidor web, el cron y PostgreSQL del campus local.
param([switch]$ConTutor)
. "$PSScriptRoot\comun.ps1"

if ($ConTutor) {
    if (Test-Path (Join-Path $Local 'tutor-nativo\instalado')) {
        & "$PSScriptRoot\tutor-nativo.ps1" -Detener
    } else {
        & "$PSScriptRoot\tutor-ram.ps1" -Detener
    }
}

$pids = Join-Path $Local 'procesos.txt'
if (Test-Path $pids) {
    foreach ($id in Get-Content $pids) {
        Stop-Process -Id $id -Force -ErrorAction SilentlyContinue
    }
    Remove-Item $pids
}
DetenerPostgres
Write-Host 'Campus detenido.' -ForegroundColor Green
