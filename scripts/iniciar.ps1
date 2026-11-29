# Inicia el campus local: PostgreSQL, servidor web de PHP y cron de Moodle.
. "$PSScriptRoot\comun.ps1"

if (-not (Test-Path (Join-Path $MoodleDir 'config.php'))) {
    throw 'El campus no está instalado. Ejecuta primero instalar.bat'
}

Paso 'Iniciando PostgreSQL'
IniciarPostgres

$pids = Join-Path $Local 'procesos.txt'
if (Test-Path $pids) {
    $vivos = Get-Content $pids | Where-Object { Get-Process -Id $_ -ErrorAction SilentlyContinue }
    if ($vivos) {
        Write-Host "El campus ya está en marcha: $WwwRoot" -ForegroundColor Green
        Start-Process $WwwRoot
        exit 0
    }
}

Paso "Iniciando el servidor web en $WwwRoot"
# 127.0.0.1 y no "localhost": con "localhost" PHP escucha solo en ::1 y el tutor IA (Docker) no llega al campus.
# El navegador sigue entrando por http://localhost:8080.
$web = Start-Process -FilePath $Php -ArgumentList "-S 127.0.0.1:$WebPort -t `"$Public`"" `
    -WorkingDirectory $Public -WindowStyle Hidden -PassThru

# Tarea programada de Moodle (en producción: cron cada minuto).
$cronScript = "while (`$true) { & '$Php' '$MoodleDir\admin\cli\cron.php' --keep-alive=0 *> '$Local\cron.log'; Start-Sleep 60 }"
$cron = Start-Process -FilePath 'powershell.exe' -ArgumentList '-NoProfile', '-Command', $cronScript `
    -WindowStyle Hidden -PassThru

Set-Content -Path $pids -Value @($web.Id, $cron.Id)
Start-Sleep 2
Write-Host "`nCampus disponible en $WwwRoot" -ForegroundColor Green
Write-Host 'Para detenerlo ejecuta detener.bat'
if (-not $env:CEE_SIN_NAVEGADOR) { Start-Process $WwwRoot }
