#Requires -RunAsAdministrator
# Instala el campus virtual CEE en la PC servidor con Windows: Moodle 5.3 LTS,
# PostgreSQL 18 y Apache 2.4 + mod_fcgid + PHP 8.3 como servicios de Windows,
# el cron de Moodle y un respaldo diario en el Programador de tareas.
# Se puede ejecutar de nuevo: omite lo ya hecho, regenera la configuración y
# actualiza el tema y la base de datos de Moodle.
#
# Ejemplos:
#   .\instalar-servidor.ps1 -Dominio campus.cee.uni.edu.pe -Certificado C:\certs\campus.pem -ClavePrivada C:\certs\campus.key
#   .\instalar-servidor.ps1 -Dominio 192.168.1.50            (solo HTTP, para pruebas en la red local)
#   .\instalar-servidor.ps1 -Dominio ... -MemoriaPgMb 512 -ProcesosPhp 8   (PC compartida con el tutor IA)
#   .\instalar-servidor.ps1 -Dominio ... -RutaTutor C:\CEE-Campus\tutor   (escribe la clave del tutor en su .env)
param(
    [Parameter(Mandatory)] [string]$Dominio,
    [string]$Base = 'C:\CEE-Campus',
    [string]$Certificado,          # PEM con el certificado y la cadena intermedia
    [string]$ClavePrivada,         # PEM sin contraseña
    [string]$CorreoAdmin = 'admin@cee.local',
    [string]$DestinoRespaldo,      # Otro disco o carpeta de red para copiar cada respaldo
    [switch]$ConDatosDemo,         # Carga las cuentas y cursos ficticios del MVP
    # Sin estos dos, se calculan según la RAM (la PC solo para Moodle).
    [ValidateRange(128, 8192)] [int]$MemoriaPgMb,   # shared_buffers de PostgreSQL, en MB
    [ValidateRange(2, 64)] [int]$ProcesosPhp,       # Máximo de procesos php-cgi a la vez
    [string]$RutaTutor             # Carpeta del tutor IA (Grupo 5): se le escriben los CAMPUS_* en su .env
)
. "$PSScriptRoot\..\comun.ps1"

$Https     = [bool]$Certificado
$WwwRootS  = if ($Https) { "https://$Dominio" } else { "http://$Dominio" }
$Apps      = Join-Path $Base 'apps'
$SPhp      = Join-Path $Apps 'php'
$SPgBin    = Join-Path $Apps 'pgsql\bin'
$SApache   = Join-Path $Apps 'Apache24'
$SMoodle   = Join-Path $Base 'moodle'
$SPublic   = Join-Path $SMoodle 'public'
$SData     = Join-Path $Base 'moodledata'
$SPgData   = Join-Path $Base 'pgdata'
$SLogs     = Join-Path $Base 'logs'
$STemp     = Join-Path $Base 'temp'
$SDesc     = Join-Path $Base 'descargas'
$CredFile  = Join-Path $Base 'credenciales.txt'
$SPgPort   = 5432
$SrvPg     = 'cee-postgresql'
$SrvWeb    = 'cee-apache'
$env:OPENSSL_CONF = Join-Path $SPhp 'extras\ssl\openssl.cnf'
$env:CEE_MOODLE_DIR = $SMoodle
$env:CEE_CORREO_ADMIN = $CorreoAdmin
$SidAdmins = '*S-1-5-32-544'; $SidSystem = '*S-1-5-18'; $SidNetworkService = '*S-1-5-20'

# mod_fcgid no admite espacios en la ruta de php-cgi.exe.
if ($Base -match '\s') { throw "La carpeta base no puede tener espacios: $Base" }
if ($Https -and -not ((Test-Path $Certificado) -and $ClavePrivada -and (Test-Path $ClavePrivada))) {
    throw 'Con -Certificado hay que indicar también -ClavePrivada, y ambos archivos deben existir.'
}

function ClaveAleatoria {
    $bytes = New-Object byte[] 18
    [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($bytes)
    return [Convert]::ToBase64String($bytes) -replace '[+/=]', ''
}

function SMoodle([string[]]$argumentos) {
    & (Join-Path $SPhp 'php.exe') @argumentos
    if ($LASTEXITCODE -ne 0) { throw "Falló: php $($argumentos -join ' ')" }
}

# Extrae un zip en una carpeta temporal y deja en $destino su contenido
# (o solo la subcarpeta indicada, para los zips que traen carpeta raíz).
function Extraer([string]$zip, [string]$destino, [string]$subcarpeta) {
    if (Test-Path $destino) { return }
    $tmp = Join-Path $SDesc ('tmp-' + [IO.Path]::GetFileNameWithoutExtension($zip))
    if (Test-Path $tmp) { Remove-Item $tmp -Recurse -Force }
    New-Item -ItemType Directory -Force $tmp | Out-Null
    & "$env:SystemRoot\System32\tar.exe" -xf $zip -C $tmp
    if ($LASTEXITCODE -ne 0) { throw "No se pudo extraer $zip" }
    $origen = if ($subcarpeta) { Join-Path $tmp $subcarpeta } else { $tmp }
    New-Item -ItemType Directory -Force (Split-Path -Parent $destino) | Out-Null
    Move-Item $origen $destino
    if (Test-Path $tmp) { Remove-Item $tmp -Recurse -Force }
}

function PuertoOcupado([int]$puerto) {
    return [bool](Get-NetTCPConnection -LocalPort $puerto -State Listen -ErrorAction SilentlyContinue)
}

Paso "Preparando $Base"
foreach ($d in @($Base, $Apps, $SLogs, $STemp, $SDesc, $SData)) { New-Item -ItemType Directory -Force $d | Out-Null }
# Solo administradores y SYSTEM: aquí quedan config.php, las claves y los datos.
# NetworkService (cuenta del servicio de PostgreSQL) necesita leer los programas.
& icacls $Base /inheritance:r /grant:r "${SidAdmins}:(OI)(CI)F" "${SidSystem}:(OI)(CI)F" "${SidNetworkService}:(OI)(CI)RX" /Q | Out-Null

# Antes de crear nuestros servicios, los puertos tienen que estar libres.
$puertos = @(80); if ($Https) { $puertos += 443 }
if (-not (Get-Service $SrvWeb -ErrorAction SilentlyContinue)) {
    foreach ($p in $puertos) {
        if (PuertoOcupado $p) {
            throw "El puerto $p ya está en uso (¿IIS, XAMPP o Skype?). Detén ese programa, por ejemplo: Stop-Service W3SVC; Set-Service W3SVC -StartupType Disabled"
        }
    }
}
if (-not (Get-Service $SrvPg -ErrorAction SilentlyContinue) -and (PuertoOcupado $SPgPort)) {
    throw "El puerto $SPgPort ya está en uso: hay otro PostgreSQL instalado. Desinstálalo o cambia `$SPgPort en este script."
}

Paso 'Instalando Visual C++ Redistributable (lo necesitan Apache y PHP)'
$vc = Get-ItemProperty 'HKLM:\SOFTWARE\Microsoft\VisualStudio\14.0\VC\Runtimes\X64' -ErrorAction SilentlyContinue
# Los binarios VS18 de Apache Lounge piden la versión 14.50 o posterior.
if (-not $vc -or $vc.Installed -ne 1 -or $vc.Minor -lt 50) {
    $exe = Join-Path $SDesc 'vc_redist.x64.exe'
    & curl.exe -fL -o $exe 'https://aka.ms/vc14/vc_redist.x64.exe'
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo descargar vc_redist.x64.exe' }
    $p = Start-Process $exe -ArgumentList '/install', '/quiet', '/norestart' -Wait -PassThru
    if ($p.ExitCode -notin 0, 1638, 3010) { throw "vc_redist terminó con código $($p.ExitCode)" }
}

Paso 'Descargando y extrayendo componentes'
$php = if (Test-Path (Join-Path $SDesc 'php.zip')) { @{} } else { PaqueteDePhp }
$zips = @(
    @{ Nombre = 'php.zip';       Url = $php.Url; Sha256 = $php.Sha256 },
    @{ Nombre = 'moodle.zip';    Url = 'https://download.moodle.org/download.php/direct/stable503/moodle-5.3.zip'
       Sha256 = 'fdb6c705ddf2d9bcc613d2ca8aa2c30dcfda6880ca09df5a054b8ea77c06833a' },
    @{ Nombre = 'pgsql.zip';     Url = 'https://get.enterprisedb.com/postgresql/postgresql-18.6-5-windows-x64-binaries.zip' },
    @{ Nombre = 'apache.zip';    Url = 'https://www.apachelounge.com/download/VS18/binaries/httpd-2.4.70-261106-Win64-VS18.zip' },
    @{ Nombre = 'mod_fcgid.zip'; Url = 'https://www.apachelounge.com/download/VS18/modules/mod_fcgid-2.3.10-win64-VS18.zip' }
)
foreach ($z in $zips) {
    $archivo = Join-Path $SDesc $z.Nombre
    if (-not (Test-Path $archivo)) {
        Write-Host "Descargando $($z.Nombre)..."
        & curl.exe -fL -A 'Mozilla/5.0' -o $archivo $z.Url
        if ($LASTEXITCODE -ne 0) { throw "No se pudo descargar $($z.Url). Puedes bajarlo con el navegador y dejarlo en $archivo" }
        VerificarSha256 $archivo $z.Sha256
    }
}
Extraer (Join-Path $SDesc 'php.zip') $SPhp
Extraer (Join-Path $SDesc 'pgsql.zip') (Join-Path $Apps 'pgsql') 'pgsql'
Extraer (Join-Path $SDesc 'apache.zip') $SApache 'Apache24'
Extraer (Join-Path $SDesc 'moodle.zip') $SMoodle 'moodle'
$fcgid = Join-Path $SApache 'modules\mod_fcgid.so'
if (-not (Test-Path $fcgid)) {
    $tmp = Join-Path $SDesc 'tmp-fcgid'
    New-Item -ItemType Directory -Force $tmp | Out-Null
    & "$env:SystemRoot\System32\tar.exe" -xf (Join-Path $SDesc 'mod_fcgid.zip') -C $tmp
    Copy-Item (Get-ChildItem $tmp -Recurse -Filter 'mod_fcgid.so' | Select-Object -First 1).FullName $fcgid
    Remove-Item $tmp -Recurse -Force
}

Paso 'Configurando PHP'
Set-Content -Path (Join-Path $SPhp 'php.ini') -Value (PhpIni $SPhp "$SLogs\php-errores.log") -Encoding ascii
$cacert = Join-Path $SPhp 'cacert.pem'
if (-not (Test-Path $cacert)) { & curl.exe -fsSL -o $cacert https://curl.se/ca/cacert.pem }

Paso 'Generando credenciales'
if (Test-Path $CredFile) {
    $cred = ConvertFrom-StringData (Get-Content $CredFile -Raw)
} else {
    $cred = @{ postgres = ClaveAleatoria; moodle_bd = ClaveAleatoria; admin = "$(ClaveAleatoria)-Cee1" }
    Set-Content -Path $CredFile -Encoding ascii -Value @(
        "# Claves del campus CEE. Guárdalas en un gestor de contraseñas y no compartas este archivo."
        "postgres=$($cred.postgres)", "moodle_bd=$($cred.moodle_bd)", "admin=$($cred.admin)")
    & icacls $CredFile /inheritance:r /grant:r "${SidAdmins}:F" "${SidSystem}:F" /Q | Out-Null
}
# Clave con la que el tutor IA lee los materiales y verifica el token de cada usuario (se agrega también a
# instalaciones anteriores, que no la tenían).
if (-not $cred.tutor) {
    $cred.tutor = "$(ClaveAleatoria)$(ClaveAleatoria)"
    Add-Content -Path $CredFile -Encoding ascii -Value "tutor=$($cred.tutor)"
}

Paso 'Instalando PostgreSQL 18 como servicio'
$env:PGPASSWORD = $cred.postgres
if (-not (Test-Path $SPgData)) {
    $pwFile = Join-Path $STemp 'pw.tmp'
    Set-Content -Path $pwFile -Value $cred.postgres -NoNewline -Encoding ascii
    & (Join-Path $SPgBin 'initdb.exe') -D $SPgData -U postgres --pwfile=$pwFile -A scram-sha-256 -E UTF8 --locale=C | Out-Null
    $codigo = $LASTEXITCODE
    Remove-Item $pwFile
    if ($codigo -ne 0) { throw 'initdb falló' }
    Add-Content -Path (Join-Path $SPgData 'postgresql.conf') -Encoding ascii -Value @"

# Campus CEE (scripts\servidor\instalar-servidor.ps1)
# shared_buffers y effective_cache_size los fija el instalador con ALTER SYSTEM
# (postgresql.auto.conf), que tiene prioridad sobre este archivo.
listen_addresses = 'localhost'
port = $SPgPort
work_mem = 16MB
maintenance_work_mem = 256MB
logging_collector = on
log_directory = 'log'
log_rotation_age = 1d
log_truncate_on_rotation = on
log_filename = 'postgresql-%a.log'
"@
}
# El servicio corre como NetworkService, que necesita escribir en pgdata.
& icacls $SPgData /grant "${SidNetworkService}:(OI)(CI)F" /T /Q | Out-Null
if (-not (Get-Service $SrvPg -ErrorAction SilentlyContinue)) {
    & (Join-Path $SPgBin 'pg_ctl.exe') register -N $SrvPg -D $SPgData -S auto -w
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo registrar el servicio de PostgreSQL' }
}
Start-Service $SrvPg
$psql = Join-Path $SPgBin 'psql.exe'
$existe = & $psql -h 127.0.0.1 -p $SPgPort -U postgres -tAc "SELECT 1 FROM pg_roles WHERE rolname = 'moodle'"
if ($existe -ne '1') {
    & $psql -h 127.0.0.1 -p $SPgPort -U postgres -q `
        -c "CREATE ROLE moodle LOGIN PASSWORD '$($cred.moodle_bd)';" `
        -c "CREATE DATABASE moodle OWNER moodle ENCODING 'UTF8' TEMPLATE template0;"
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo crear la base de datos' }
}
# Memoria: con -MemoriaPgMb, lo indicado; si no, 1/4 de la RAM, como máximo 2 GB.
# Se aplica en cada ejecución, así que también cambia una instalación existente.
$ramMb = [int]((Get-CimInstance Win32_ComputerSystem).TotalPhysicalMemory / 1MB)
$buffers = if ($MemoriaPgMb) { $MemoriaPgMb } else { [Math]::Min(2048, [int]($ramMb / 4)) }
# effective_cache_size no reserva memoria: es la caché que el planificador espera.
$cache = if ($MemoriaPgMb) { [Math]::Min([int]($ramMb / 2), $buffers * 4) } else { [int]($ramMb / 2) }
$actualMb = & $psql -h 127.0.0.1 -p $SPgPort -U postgres -tAc "SELECT setting::bigint * 8 / 1024 FROM pg_settings WHERE name = 'shared_buffers'"
& $psql -h 127.0.0.1 -p $SPgPort -U postgres -q `
    -c "ALTER SYSTEM SET shared_buffers = '${buffers}MB';" `
    -c "ALTER SYSTEM SET effective_cache_size = '${cache}MB';" `
    -c "SELECT pg_reload_conf();" | Out-Null
if ($LASTEXITCODE -ne 0) { throw 'No se pudo ajustar la memoria de PostgreSQL' }
Write-Host "PostgreSQL: shared_buffers $buffers MB, effective_cache_size $cache MB"
# shared_buffers solo cambia al reiniciar el servicio.
if ([int]$actualMb -ne $buffers) { Restart-Service $SrvPg }
Remove-Item Env:PGPASSWORD

Paso 'Copiando el tema institucional (theme_cee)'
& robocopy (Join-Path $Root 'tema-cee') (Join-Path $SPublic 'theme\cee') /MIR /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { throw 'No se pudo copiar el tema' }

Paso 'Copiando las reglas del CEE (local_cee)'
& robocopy (Join-Path $Root 'local-cee') (Join-Path $SPublic 'local\cee') /MIR /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { throw 'No se pudieron copiar las reglas del CEE' }

Paso 'Instalando el plugin de asistencia (mod_attendance)'
InstalarAsistencia $SDesc $SPublic

Paso 'Instalando Moodle 5.3 (tarda unos minutos la primera vez)'
$cfg = Join-Path $SMoodle 'config.php'
if (-not (Test-Path $cfg)) {
    SMoodle @((Join-Path $SMoodle 'admin\cli\install.php'),
        '--lang=es', "--wwwroot=$WwwRootS", "--dataroot=$SData",
        '--dbtype=pgsql', '--dbhost=127.0.0.1', "--dbport=$SPgPort",
        '--dbname=moodle', '--dbuser=moodle', "--dbpass=$($cred.moodle_bd)", '--prefix=mdl_',
        '--fullname=Campus Virtual CEE', '--shortname=CEE Campus', '--summary=Centro de Especialización Ejecutiva',
        '--adminuser=admin', "--adminpass=$($cred.admin)", "--adminemail=$CorreoAdmin",
        "--supportemail=$CorreoAdmin", '--non-interactive', '--agree-license')
    # Apache envía a r.php las rutas que no son archivos (FallbackResource), así
    # que Moodle puede usar direcciones sin «r.php».
    $texto = (Get-Content $cfg -Raw).Replace("require_once(__DIR__ . '/lib/setup.php');",
        "`$CFG->routerconfigured = true; // FallbackResource /r.php en Apache.`r`n`r`nrequire_once(__DIR__ . '/lib/setup.php');")
    [IO.File]::WriteAllText($cfg, $texto)
} else {
    # Si cambió el dominio o se agregó HTTPS, se actualiza wwwroot.
    $texto = Get-Content $cfg -Raw
    $nuevo = $texto -replace "\`$CFG->wwwroot\s*=\s*'[^']*';", "`$CFG->wwwroot   = '$WwwRootS';"
    if ($nuevo -ne $texto) { [IO.File]::WriteAllText($cfg, $nuevo) }
    SMoodle @((Join-Path $SMoodle 'admin\cli\upgrade.php'), '--non-interactive')
}

Paso 'Aplicando la configuración del CEE'
if ($ConDatosDemo) {
    Write-Warning 'Se cargan cuentas ficticias con contraseñas conocidas. No lo uses en el campus real.'
    SMoodle @((Join-Path $Root 'datos-demo\cargar_datos.php'))
} else {
    SMoodle @((Join-Path $Root 'datos-demo\cargar_datos.php'), '--solo-configuracion')
}
SMoodle @((Join-Path $SMoodle 'admin\cli\build_theme_css.php'), '--themes=cee')

# Tutor IA: misma clave en el campus y en el .env del tutor. El chat lo agrega local_cee en cada página
# (/tutor/widget/tutor-cee.js y /tutor/api por defecto); no hay que pegar nada en "HTML adicional".
SMoodle @((Join-Path $SMoodle 'admin\cli\cfg.php'), '--component=local_cee', '--name=tutorclave', "--set=$($cred.tutor)")
$esquema = if ($Https) { 'https' } else { 'http' }
$envTutor = [ordered]@{
    CAMPUS_URL   = "${esquema}://host.docker.internal"   # el Apache de esta PC visto desde el contenedor
    CAMPUS_HOST  = $Dominio                              # Moodle exige el host de su wwwroot (y el certificado lo valida)
    CAMPUS_CLAVE = $cred.tutor
}
$envCampus = Join-Path $Base 'tutor-campus.env'
Set-Content -Path $envCampus -Encoding ascii -Value ($envTutor.GetEnumerator() | ForEach-Object { "$($_.Key)=$($_.Value)" })
& icacls $envCampus /inheritance:r /grant:r "${SidAdmins}:F" "${SidSystem}:F" /Q | Out-Null
if ($RutaTutor) {
    $envArchivo = Join-Path $RutaTutor '.env'
    if (-not (Test-Path $envArchivo)) { throw "No existe $envArchivo (copia antes .env.example del tutor como .env)." }
    $lineas = @(Get-Content $envArchivo | Where-Object { $_ -notmatch '^\s*CAMPUS_(URL|HOST|CLAVE)\s*=' })
    $lineas += $envTutor.GetEnumerator() | ForEach-Object { "$($_.Key)=$($_.Value)" }
    Set-Content -Path $envArchivo -Encoding utf8 -Value $lineas
    Write-Host "Clave del tutor escrita en $envArchivo. Aplícala con: docker compose up -d api (en la carpeta del tutor)."
} else {
    Write-Host "Valores para el .env del tutor en $envCampus (o vuelve a ejecutar con -RutaTutor)."
}

Paso 'Configurando Apache'
$ramGb = [Math]::Max(1, [int]((Get-CimInstance Win32_ComputerSystem).TotalPhysicalMemory / 1GB))
# Cada proceso de PHP usa entre 50 y 100 MB: con -ProcesosPhp, lo indicado; si no,
# 2 por GB de RAM, entre 8 y 32.
$procesos = if ($ProcesosPhp) { $ProcesosPhp } else { [Math]::Min(32, [Math]::Max(8, $ramGb * 2)) }
Write-Host "Apache: hasta $procesos procesos de PHP"
# Tutor IA del Grupo 5 (opcional): si existe conf\extra\tutor-cee.conf (su archivo
# infra\cee\apache-tutor.conf), /tutor/ pasa a su servicio en 127.0.0.1:8090. Si no
# existe, Apache arranca igual. Con HTTPS va dentro del VirtualHost 443 para que
# /tutor/ no responda por HTTP sin cifrar.
$incluirTutor = 'IncludeOptional conf/extra/tutor-cee.conf'
$a = $SApache -replace '\\', '/'; $pub = $SPublic -replace '\\', '/'; $ph = $SPhp -replace '\\', '/'
$lg = $SLogs -replace '\\', '/'; $tp = $STemp -replace '\\', '/'
$sistema = $env:SystemRoot -replace '\\', '/'
$conf = @"
# Generado por scripts\servidor\instalar-servidor.ps1; se regenera al volver a ejecutarlo.
Define SRVROOT "$a"
ServerRoot "`${SRVROOT}"
Listen 80
$(if ($Https) { 'Listen 443' })

LoadModule authz_core_module modules/mod_authz_core.so
LoadModule authz_host_module modules/mod_authz_host.so
LoadModule alias_module modules/mod_alias.so
LoadModule deflate_module modules/mod_deflate.so
LoadModule dir_module modules/mod_dir.so
LoadModule filter_module modules/mod_filter.so
LoadModule headers_module modules/mod_headers.so
LoadModule log_config_module modules/mod_log_config.so
LoadModule mime_module modules/mod_mime.so
LoadModule reqtimeout_module modules/mod_reqtimeout.so
LoadModule setenvif_module modules/mod_setenvif.so
LoadModule fcgid_module modules/mod_fcgid.so
LoadModule proxy_module modules/mod_proxy.so
LoadModule proxy_http_module modules/mod_proxy_http.so
$(if ($Https) { "LoadModule ssl_module modules/mod_ssl.so`r`nLoadModule socache_shmcb_module modules/mod_socache_shmcb.so" })

ServerName $Dominio
ServerAdmin $CorreoAdmin
ServerTokens Prod
ServerSignature Off
TraceEnable Off
ThreadsPerChild 150
Timeout 300
KeepAlive On
RequestReadTimeout header=20-40,MinRate=500 body=20,MinRate=500

TypesConfig conf/mime.types
ErrorLog "$lg/apache-errores.log"
LogFormat "%h %l %u %t \"%r\" %>s %b \"%{Referer}i\" \"%{User-Agent}i\" %D" combinado
CustomLog "$lg/apache-accesos.log" combinado
AddOutputFilterByType DEFLATE text/html text/plain text/css text/javascript application/javascript application/json image/svg+xml

# PHP por FastCGI: mod_fcgid arranca y recicla los procesos php-cgi.
FcgidInitialEnv PHPRC "$ph"
FcgidInitialEnv OPENSSL_CONF "$ph/extras/ssl/openssl.cnf"
FcgidInitialEnv SystemRoot "$sistema"
FcgidInitialEnv TEMP "$tp"
FcgidInitialEnv TMP "$tp"
FcgidInitialEnv PHP_FCGI_MAX_REQUESTS 1000
FcgidMaxRequestsPerProcess 1000
FcgidMaxProcesses $procesos
FcgidMaxProcessesPerClass $procesos
FcgidIOTimeout 600
FcgidBusyTimeout 600
FcgidConnectTimeout 20
FcgidMaxRequestLen 33554432

<Directory />
    AllowOverride None
    Require all denied
</Directory>

# Moodle 5.x separa lo público en moodle\public; config.php y el resto quedan fuera.
DocumentRoot "$pub"
<Directory "$pub">
    Options FollowSymLinks ExecCGI
    AllowOverride None
    Require all granted
    AddHandler fcgid-script .php
    FcgidWrapper "$ph/php-cgi.exe" .php
    DirectoryIndex index.php
    AcceptPathInfo On
    FallbackResource /r.php
</Directory>
<FilesMatch "^\.">
    Require all denied
</FilesMatch>

# /tutor/ comparte el dominio con Moodle. Su servicio no recibe la cookie de sesión
# de Moodle, solo se publican el widget y la API, y si respondiera una página HTML
# esta no correría con el origen del campus (sandbox).
<Location "/tutor/">
    RequestHeader unset Cookie
    Header always set Content-Security-Policy "sandbox"
</Location>
<LocationMatch "^/tutor/(?!api/|widget/tutor-cee\.js$)">
    Require all denied
</LocationMatch>
$(if (-not $Https) { $incluirTutor })
"@
if ($Https) {
    $crt = $Certificado -replace '\\', '/'; $key = $ClavePrivada -replace '\\', '/'
    $conf += @"

SSLProtocol -all +TLSv1.2 +TLSv1.3
SSLHonorCipherOrder off
SSLSessionCache "shmcb:$lg/ssl_cache(512000)"

<VirtualHost *:80>
    ServerName $Dominio
    Redirect permanent / https://$Dominio/
</VirtualHost>

<VirtualHost *:443>
    ServerName $Dominio
    SSLEngine on
    SSLCertificateFile "$crt"
    SSLCertificateKeyFile "$key"
    Header always set Strict-Transport-Security "max-age=31536000"
    $incluirTutor
</VirtualHost>
"@
}
$httpdConf = Join-Path $SApache 'conf\httpd.conf'
$original = "$httpdConf.original"
if (-not (Test-Path $original)) { Copy-Item $httpdConf $original }
Set-Content -Path $httpdConf -Value $conf -Encoding ascii
$httpd = Join-Path $SApache 'bin\httpd.exe'
& $httpd -t
if ($LASTEXITCODE -ne 0) { throw "La configuración de Apache tiene errores: $httpdConf" }

Paso 'Instalando Apache como servicio'
if (-not (Get-Service $SrvWeb -ErrorAction SilentlyContinue)) {
    & $httpd -k install -n $SrvWeb
    if ($LASTEXITCODE -ne 0) { throw 'No se pudo registrar el servicio de Apache' }
    Set-Service $SrvWeb -StartupType Automatic
    Start-Service $SrvWeb
} else {
    Restart-Service $SrvWeb
}

Paso 'Abriendo el firewall de Windows'
$regla = 'CEE Campus (Apache)'
Get-NetFirewallRule -DisplayName $regla -ErrorAction SilentlyContinue | Remove-NetFirewallRule
New-NetFirewallRule -DisplayName $regla -Direction Inbound -Action Allow -Protocol TCP `
    -LocalPort $puertos -Program $httpd -Profile Any | Out-Null

Paso 'Programando el cron de Moodle (cada minuto) y el respaldo diario (2:00)'
$cronCmd = Join-Path $Base 'cron.cmd'
Set-Content -Path $cronCmd -Encoding ascii -Value @"
@echo off
rem Generado por instalar-servidor.ps1. Lo ejecuta la tarea "CEE Campus - cron".
set OPENSSL_CONF=$SPhp\extras\ssl\openssl.cnf
"$SPhp\php.exe" "$SMoodle\admin\cli\cron.php" > "$SLogs\cron-ultimo.log" 2>&1
"@
$scripts = Join-Path $Base 'scripts'
New-Item -ItemType Directory -Force $scripts | Out-Null
Copy-Item (Join-Path $PSScriptRoot 'respaldo.ps1') $scripts -Force
$argsRespaldo = "-NoProfile -ExecutionPolicy Bypass -File `"$scripts\respaldo.ps1`" -Base `"$Base`""
if ($DestinoRespaldo) { $argsRespaldo += " -Destino `"$DestinoRespaldo`"" }

$sistemaPrincipal = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -LogonType ServiceAccount -RunLevel Highest
$ajustes = New-ScheduledTaskSettingsSet -MultipleInstances IgnoreNew -StartWhenAvailable `
    -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -ExecutionTimeLimit (New-TimeSpan -Hours 2)
Register-ScheduledTask -TaskName 'CEE Campus - cron' -Force -Principal $sistemaPrincipal -Settings $ajustes `
    -Action (New-ScheduledTaskAction -Execute $cronCmd) `
    -Trigger (New-ScheduledTaskTrigger -Once -At (Get-Date) -RepetitionInterval (New-TimeSpan -Minutes 1)) | Out-Null
Register-ScheduledTask -TaskName 'CEE Campus - respaldo' -Force -Principal $sistemaPrincipal -Settings $ajustes `
    -Action (New-ScheduledTaskAction -Execute 'powershell.exe' -Argument $argsRespaldo) `
    -Trigger (New-ScheduledTaskTrigger -Daily -At '02:00') | Out-Null

Paso 'Evitando que la PC se suspenda'
# Una PC de escritorio se suspende sola; un servidor no puede.
& powercfg /change standby-timeout-ac 0
& powercfg /change hibernate-timeout-ac 0

Write-Host "`nCampus instalado en $WwwRootS" -ForegroundColor Green
Write-Host "Usuario: admin. Contraseña y claves de la base de datos: $CredFile"
if (-not $Https) { Write-Warning 'Sin certificado el campus funciona solo por HTTP. Úsalo así únicamente para pruebas en la red local.' }
Write-Host 'Falta configurar el correo SMTP: Administración del sitio > Servidor > Correo electrónico > Configuración de correo saliente.'
