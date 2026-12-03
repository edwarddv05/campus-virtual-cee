# Instala el campus virtual CEE en local: Moodle 5.3 LTS + PostgreSQL 18 + PHP 8.3,
# todo portable dentro de moodle-local\. Se puede ejecutar de nuevo: omite lo ya hecho.
. "$PSScriptRoot\comun.ps1"

$paquetePhp = if (Test-Path (Join-Path $Descargas 'php.zip')) { @{} } else { PaqueteDePhp }
$zips = @(
    @{ Nombre = 'php.zip';    Destino = $PhpDir;  Url = $paquetePhp.Url; Sha256 = $paquetePhp.Sha256 },
    @{ Nombre = 'moodle.zip'; Destino = $MoodleDir; Url = 'https://download.moodle.org/download.php/direct/stable503/moodle-5.3.zip' },
    @{ Nombre = 'pgsql.zip';  Destino = (Join-Path $Local 'pgsql'); Url = 'https://sbp.enterprisedb.com/getfile.jsp?fileid=1260609' }
)

Paso 'Descargando y extrayendo componentes'
New-Item -ItemType Directory -Force $Descargas | Out-Null
foreach ($z in $zips) {
    $archivo = Join-Path $Descargas $z.Nombre
    if (-not (Test-Path $archivo)) {
        Write-Host "Descargando $($z.Nombre)..."
        & curl.exe -fL -o $archivo $z.Url
        if ($LASTEXITCODE -ne 0) { throw "No se pudo descargar $($z.Url)" }
        VerificarSha256 $archivo $z.Sha256
    }
    if (-not (Test-Path $z.Destino)) {
        Write-Host "Extrayendo $($z.Nombre)..."
        # php.zip no trae carpeta raíz; moodle.zip y pgsql.zip sí.
        $en = if ($z.Nombre -eq 'php.zip') { $z.Destino } else { $Local }
        New-Item -ItemType Directory -Force $en | Out-Null
        & "$env:SystemRoot\System32\tar.exe" -xf $archivo -C $en
        if ($LASTEXITCODE -ne 0) { throw "No se pudo extraer $($z.Nombre)" }
    }
}

Paso 'Configurando PHP'
$ini = PhpIni $PhpDir "$Local\php-errores.log" 96
Set-Content -Path (Join-Path $PhpDir 'php.ini') -Value $ini -Encoding ascii
# Certificados raíz para que PHP pueda descargar paquetes de idioma por HTTPS.
$cacert = Join-Path $PhpDir 'cacert.pem'
if (-not (Test-Path $cacert)) { & curl.exe -fsSL -o $cacert https://curl.se/ca/cacert.pem }

Paso 'Preparando PostgreSQL'
$credFile = Join-Path $Local 'db-credenciales.txt'
if (-not (Test-Path $PgData)) {
    $dbPass = -join ((48..57) + (65..90) + (97..122) | Get-Random -Count 24 | ForEach-Object { [char]$_ })
    $pwFile = Join-Path $Local 'pw.tmp'
    Set-Content -Path $pwFile -Value $dbPass -NoNewline -Encoding ascii
    & (Join-Path $PgBin 'initdb.exe') -D $PgData -U postgres --pwfile=$pwFile -A scram-sha-256 -E UTF8 --locale=C | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'initdb falló' }
    Set-Content -Path $credFile -Value $dbPass -NoNewline -Encoding ascii
    IniciarPostgres
    $env:PGPASSWORD = $dbPass
    & (Join-Path $PgBin 'psql.exe') -h 127.0.0.1 -p $PgPort -U postgres -q -c "CREATE ROLE moodle LOGIN PASSWORD '$dbPass';" -c "CREATE DATABASE moodle OWNER moodle ENCODING 'UTF8' TEMPLATE template0;"
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo crear la base de datos' }
    Remove-Item $pwFile
}
$dbPass = Get-Content $credFile -Raw
IniciarPostgres

Paso 'Enlazando el tema institucional (theme_cee)'
$temaDestino = Join-Path $Public 'theme\cee'
if (-not (Test-Path $temaDestino)) {
    New-Item -ItemType Junction -Path $temaDestino -Target (Join-Path $Root 'tema-cee') | Out-Null
}

Paso 'Enlazando las reglas del CEE (local_cee)'
$reglasDestino = Join-Path $Public 'local\cee'
if (-not (Test-Path $reglasDestino)) {
    New-Item -ItemType Junction -Path $reglasDestino -Target (Join-Path $Root 'local-cee') | Out-Null
}

Paso 'Instalando el plugin de asistencia (mod_attendance)'
InstalarAsistencia $Descargas $Public

Paso 'Instalando Moodle (tarda unos minutos la primera vez)'
New-Item -ItemType Directory -Force $DataRoot | Out-Null
if (-not (Test-Path (Join-Path $MoodleDir 'config.php'))) {
    Moodle @((Join-Path $MoodleDir 'admin\cli\install.php'),
        '--lang=es', "--wwwroot=$WwwRoot", "--dataroot=$DataRoot",
        '--dbtype=pgsql', '--dbhost=127.0.0.1', "--dbport=$PgPort",
        '--dbname=moodle', '--dbuser=moodle', "--dbpass=$dbPass", '--prefix=mdl_',
        '--fullname=Campus Virtual CEE', '--shortname=CEE Campus', '--summary=Centro de Especialización Ejecutiva',
        '--adminuser=admin', '--adminpass=Admin-2026', '--adminemail=admin@cee.local',
        '--supportemail=soporte@cee.local', '--non-interactive', '--agree-license')
    # En local no hay servidor de correo: Moodle no intenta enviar nada.
    $cfg = Join-Path $MoodleDir 'config.php'
    $texto = (Get-Content $cfg -Raw).Replace("require_once(__DIR__ . '/lib/setup.php');",
        "`$CFG->noemailever = true; // Entorno local sin SMTP.`r`n`r`nrequire_once(__DIR__ . '/lib/setup.php');")
    [IO.File]::WriteAllText($cfg, $texto)
} else {
    Moodle @((Join-Path $MoodleDir 'admin\cli\upgrade.php'), '--non-interactive')
}

Paso 'Cargando configuración y datos de ejemplo'
Moodle @((Join-Path $Root 'datos-demo\cargar_datos.php'))

Paso 'Compilando el CSS del tema CEE'
# Así la primera visita ya muestra el tema y no el CSS de respaldo de Boost.
Moodle @((Join-Path $MoodleDir 'admin\cli\build_theme_css.php'), '--themes=cee')

Write-Host "`nListo. Ejecuta iniciar.bat y abre $WwwRoot" -ForegroundColor Green
