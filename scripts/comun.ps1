# Rutas y utilidades compartidas por los scripts del campus local.
$ErrorActionPreference = 'Stop'
$Root      = Split-Path -Parent $PSScriptRoot
$Local     = Join-Path $Root 'moodle-local'
$Descargas = Join-Path $Local 'descargas'
$PhpDir    = Join-Path $Local 'php'
$Php       = Join-Path $PhpDir 'php.exe'
$PgBin     = Join-Path $Local 'pgsql\bin'
$PgData    = Join-Path $Local 'pgdata'
$MoodleDir = Join-Path $Local 'moodle'
$Public    = Join-Path $MoodleDir 'public'
$DataRoot  = Join-Path $Local 'moodledata'
$PgPort    = 5433
$WebPort   = 8080
$WwwRoot   = "http://localhost:$WebPort"
# OpenSSL de PHP necesita su archivo de configuración (claves de LTI 1.3).
$env:OPENSSL_CONF = Join-Path $PhpDir 'extras\ssl\openssl.cnf'

function Paso($texto) { Write-Host "`n==> $texto" -ForegroundColor Cyan }

function PostgresActivo {
    return (PgCtl "status -D `"$PgData`"") -eq 0
}

# El servidor que arranca pg_ctl hereda los handles de quien lo llama; con
# Start-Process no recibe las tuberías de PowerShell y el script no se bloquea.
function PgCtl([string]$argumentos) {
    $p = Start-Process -FilePath (Join-Path $PgBin 'pg_ctl.exe') -ArgumentList $argumentos `
        -WindowStyle Hidden -PassThru
    $p.WaitForExit()
    return $p.ExitCode
}

function IniciarPostgres {
    if (PostgresActivo) { return }
    $log = Join-Path $Local 'postgres.log'
    if ((PgCtl "start -D `"$PgData`" -w -l `"$log`" -o `"-p $PgPort -c shared_buffers=64MB -c work_mem=4MB`"") -ne 0) {
        throw 'No se pudo iniciar PostgreSQL. Revisa moodle-local\postgres.log'
    }
}

function DetenerPostgres {
    if (PostgresActivo) { PgCtl "stop -D `"$PgData`" -m fast" | Out-Null }
}

function Moodle([string[]]$argumentos) {
    & $Php @argumentos
    if ($LASTEXITCODE -ne 0) { throw "Falló: php $($argumentos -join ' ')" }
}

function ConfigurarTutorMoodle([string]$clave, [string]$widget, [string]$api) {
    $cfg = Join-Path $MoodleDir 'admin\cli\cfg.php'
    Moodle @($cfg, '--component=local_cee', '--name=tutorclave', "--set=$clave") | Out-Null
    Moodle @($cfg, '--component=local_cee', '--name=tutorwidget', "--set=$widget") | Out-Null
    Moodle @($cfg, '--component=local_cee', '--name=tutorapi', "--set=$api") | Out-Null
}

# Última versión de PHP 8.3 NTS x64 para Windows, con su SHA-256. Las versiones
# viejas pasan a /archives, así que no se fija un número en los scripts.
function PaqueteDePhp {
    $lista = Invoke-RestMethod 'https://windows.php.net/downloads/releases/releases.json'
    $zip = $lista.'8.3'.'nts-vs16-x64'.zip
    return @{ Url = "https://windows.php.net/downloads/releases/$($zip.path)"; Sha256 = $zip.sha256 }
}

function VerificarSha256([string]$archivo, [string]$esperado) {
    if (-not $esperado) { return }
    $real = (Get-FileHash $archivo -Algorithm SHA256).Hash
    if ($real -ne $esperado.ToUpper()) {
        Remove-Item $archivo
        throw "La descarga de $(Split-Path -Leaf $archivo) no coincide con su SHA-256; se borró. Vuelve a ejecutar."
    }
}

# Plugin de asistencia (mod_attendance, Dan Marsden, GPL), rama MOODLE_503_STABLE fijada
# en un commit para que cada instalación sea igual. Para actualizarlo, cambia el commit y el SHA-256.
$AsistenciaCommit = 'c4b2c883ab72a67159fd3b79c1a829d3fa4c9e56'
$AsistenciaSha256 = '4c76f3587fe34b74a84500e6d1a6be56072ada748da2096a425a7d9160bdfd2b'

function InstalarAsistencia([string]$descargas, [string]$public) {
    $destino = Join-Path $public 'mod\attendance'
    if (Test-Path (Join-Path $destino 'version.php')) { return }
    $zip = Join-Path $descargas 'attendance.zip'
    if (-not (Test-Path $zip)) {
        Write-Host 'Descargando attendance.zip...'
        & curl.exe -fL -o $zip "https://github.com/danmarsden/moodle-mod_attendance/archive/$AsistenciaCommit.zip"
        if ($LASTEXITCODE -ne 0) { throw 'No se pudo descargar el plugin de asistencia' }
        VerificarSha256 $zip $AsistenciaSha256
    }
    $tmp = Join-Path $descargas 'tmp-asistencia'
    New-Item -ItemType Directory -Force $tmp | Out-Null
    & "$env:SystemRoot\System32\tar.exe" -xf $zip -C $tmp
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo extraer attendance.zip' }
    Move-Item (Join-Path $tmp "moodle-mod_attendance-$AsistenciaCommit") $destino
    Remove-Item $tmp -Recurse -Force
}

# php.ini común al MVP local y al servidor.
function PhpIni([string]$dirPhp, [string]$logErrores, [int]$opcacheMb = 256) {
    return @"
; Generado por los scripts del campus CEE
extension_dir = "ext"
extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=exif
extension=openssl
extension=pdo_pgsql
extension=pgsql
extension=soap
extension=sodium
extension=zip
zend_extension=opcache
opcache.enable=1
opcache.enable_cli=0
opcache.memory_consumption=$opcacheMb
opcache.max_accelerated_files=20000
opcache.revalidate_freq=2
max_input_vars = 5000
memory_limit = 512M
max_execution_time = 300
upload_max_filesize = 25M
post_max_size = 30M
date.timezone = America/Lima
display_errors = Off
log_errors = On
error_log = "$logErrores"
curl.cainfo = "$dirPhp\cacert.pem"
openssl.cafile = "$dirPhp\cacert.pem"
"@
}
