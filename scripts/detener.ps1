# Detiene el servidor web, el cron y PostgreSQL del campus local.
. "$PSScriptRoot\comun.ps1"

$pids = Join-Path $Local 'procesos.txt'
if (Test-Path $pids) {
    foreach ($id in Get-Content $pids) {
        Stop-Process -Id $id -Force -ErrorAction SilentlyContinue
    }
    Remove-Item $pids
}
DetenerPostgres
Write-Host 'Campus detenido.' -ForegroundColor Green
