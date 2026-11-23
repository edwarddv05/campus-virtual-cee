# Entorno para las pruebas de estrés: Apache 2.4 + mod_fcgid + PHP 8.3 + PostgreSQL 18,
# la misma pila que el servidor del CEE, encerrada en un Job Object de Windows que limita
# todo el campus a 4 GB de RAM y 4 núcleos. El generador de carga corre fuera del límite,
# como los navegadores de los participantes.
#
#   powershell -ExecutionPolicy Bypass -File pruebas\estres\entorno.ps1 -Accion iniciar
#   powershell -ExecutionPolicy Bypass -File pruebas\estres\entorno.ps1 -Accion estado
#   powershell -ExecutionPolicy Bypass -File pruebas\estres\entorno.ps1 -Accion detener
#
# No pide administrador ni instala servicios. Usa el puerto 8080 (el wwwroot del campus
# local), así que detiene antes el servidor integrado de PHP y el cron.
param(
    [ValidateSet('iniciar', 'estado', 'detener', 'retener')] [string]$Accion = 'estado',
    [int]$MemoriaGb = 4,
    [int]$Nucleos = 4
)
. "$PSScriptRoot\..\..\scripts\comun.ps1"

$NombreJob = 'Local\CEE-Campus-Estres'
$Apache = Join-Path $Local 'apache'
# mod_fcgid no admite espacios en la ruta de php-cgi.exe y la carpeta del proyecto
# tiene uno («CEE Campus»): se accede por un enlace sin espacios.
$Enlace = Join-Path $env:LOCALAPPDATA 'cee-estres'

Add-Type -TypeDefinition @'
using System;
using System.Runtime.InteropServices;
public static class CeeJob {
    [StructLayout(LayoutKind.Sequential)] public struct BASIC {
        public long PerProcessUserTimeLimit, PerJobUserTimeLimit; public uint LimitFlags;
        public UIntPtr MinimumWorkingSetSize, MaximumWorkingSetSize; public uint ActiveProcessLimit;
        public UIntPtr Affinity; public uint PriorityClass, SchedulingClass; }
    [StructLayout(LayoutKind.Sequential)] public struct IO {
        public ulong a, b, c, d, e, f; }
    [StructLayout(LayoutKind.Sequential)] public struct EXTENDED {
        public BASIC Basic; public IO Io; public UIntPtr ProcessMemoryLimit, JobMemoryLimit,
        PeakProcessMemoryUsed, PeakJobMemoryUsed; }
    [StructLayout(LayoutKind.Sequential)] public struct ACCOUNTING {
        public long TotalUserTime, TotalKernelTime, ThisPeriodTotalUserTime, ThisPeriodTotalKernelTime;
        public uint TotalPageFaultCount, TotalProcesses, ActiveProcesses, TotalTerminatedProcesses; }
    [DllImport("kernel32", SetLastError = true, CharSet = CharSet.Unicode)]
    public static extern IntPtr CreateJobObject(IntPtr a, string name);
    [DllImport("kernel32", SetLastError = true, CharSet = CharSet.Unicode)]
    public static extern IntPtr OpenJobObject(uint access, bool inherit, string name);
    [DllImport("kernel32", SetLastError = true)]
    public static extern bool SetInformationJobObject(IntPtr job, int cls, ref EXTENDED info, int len);
    [DllImport("kernel32", SetLastError = true)]
    public static extern bool QueryInformationJobObject(IntPtr job, int cls, out EXTENDED info, int len, IntPtr ret);
    [DllImport("kernel32", SetLastError = true)]
    public static extern bool QueryInformationJobObject(IntPtr job, int cls, out ACCOUNTING info, int len, IntPtr ret);
    [DllImport("kernel32", SetLastError = true)]
    public static extern bool AssignProcessToJobObject(IntPtr job, IntPtr process);
    [DllImport("kernel32")] public static extern IntPtr GetCurrentProcess();

    const uint LIMIT_JOB_MEMORY = 0x200, LIMIT_AFFINITY = 0x10;
    public static IntPtr Crear(string name, ulong bytes, ulong affinity) {
        IntPtr job = CreateJobObject(IntPtr.Zero, name);
        if (job == IntPtr.Zero) throw new Exception("CreateJobObject: " + Marshal.GetLastWin32Error());
        var info = new EXTENDED();
        info.Basic.LimitFlags = LIMIT_JOB_MEMORY | LIMIT_AFFINITY;
        info.Basic.Affinity = new UIntPtr(affinity);
        info.JobMemoryLimit = new UIntPtr(bytes);
        if (!SetInformationJobObject(job, 9, ref info, Marshal.SizeOf(info)))
            throw new Exception("SetInformationJobObject: " + Marshal.GetLastWin32Error());
        return job;
    }
    public static void Unirse(IntPtr job) {
        if (!AssignProcessToJobObject(job, GetCurrentProcess()))
            throw new Exception("AssignProcessToJobObject: " + Marshal.GetLastWin32Error());
    }
    public static string Estado(string name) {
        IntPtr job = OpenJobObject(0x0004, false, name); // JOB_OBJECT_QUERY
        if (job == IntPtr.Zero) return null;
        EXTENDED e; ACCOUNTING a;
        QueryInformationJobObject(job, 9, out e, Marshal.SizeOf(typeof(EXTENDED)), IntPtr.Zero);
        QueryInformationJobObject(job, 1, out a, Marshal.SizeOf(typeof(ACCOUNTING)), IntPtr.Zero);
        return string.Format("{{\"limite_mb\":{0},\"pico_mb\":{1},\"procesos_activos\":{2},\"cpu_s\":{3:0.0}}}",
            e.JobMemoryLimit.ToUInt64() / 1048576, e.PeakJobMemoryUsed.ToUInt64() / 1048576, a.ActiveProcesses,
            (a.TotalUserTime + a.TotalKernelTime) / 1e7);
    }
}
'@

function ConfigurarApache {
    $a = (Join-Path $Enlace 'apache') -replace '\\', '/'
    $pub = (Join-Path $Enlace 'moodle\public') -replace '\\', '/'
    $ph = (Join-Path $Enlace 'php') -replace '\\', '/'
    $logs = (Join-Path $Enlace 'estres-logs') -replace '\\', '/'
    New-Item -ItemType Directory -Force (Join-Path $Local 'estres-logs') | Out-Null
    $sistema = $env:SystemRoot -replace '\\', '/'
    # Apache no puede renombrar su archivo PID a través del enlace: va en una carpeta real.
    $run = Join-Path $env:LOCALAPPDATA 'cee-estres-run'
    New-Item -ItemType Directory -Force $run | Out-Null
    $run = $run -replace '\\', '/'
    # Misma regla que el servidor: 2 procesos de PHP por GB de RAM, entre 8 y 32.
    $procesos = [Math]::Min(32, [Math]::Max(8, $MemoriaGb * 2))
    $conf = @"
# Generado por pruebas\estres\entorno.ps1 (copia de la configuración del servidor, sin HTTPS).
Define SRVROOT "$a"
ServerRoot "`${SRVROOT}"
# localhost resuelve primero a ::1; sin esta línea cada conexión nueva espera ~2 s antes de pasar a IPv4.
Listen 127.0.0.1:$WebPort
Listen [::1]:$WebPort
LoadModule authz_core_module modules/mod_authz_core.so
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
ServerName localhost
ServerTokens Prod
ThreadsPerChild 150
Timeout 300
KeepAlive On
TypesConfig conf/mime.types
PidFile "$run/httpd.pid"
ErrorLog "$logs/apache-errores.log"
LogFormat "%h %t \"%r\" %>s %b %D" estres
CustomLog "$logs/apache-accesos.log" estres
AddOutputFilterByType DEFLATE text/html text/plain text/css text/javascript application/javascript application/json image/svg+xml
FcgidInitialEnv PHPRC "$ph"
FcgidInitialEnv OPENSSL_CONF "$ph/extras/ssl/openssl.cnf"
FcgidInitialEnv SystemRoot "$sistema"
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
"@
    Set-Content -Path (Join-Path $Apache 'conf\httpd.conf') -Value $conf -Encoding ascii
    & (Join-Path $Apache 'bin\httpd.exe') -t
    if ($LASTEXITCODE -ne 0) { throw 'La configuración de Apache tiene errores' }
}

function DetenerCampusLocal {
    $pids = Join-Path $Local 'procesos.txt'
    if (Test-Path $pids) {
        Get-Content $pids | ForEach-Object { Stop-Process -Id $_ -Force -ErrorAction SilentlyContinue }
        Remove-Item $pids
    }
    # Servidor integrado de PHP lanzado a mano o por la vista previa.
    Get-CimInstance Win32_Process -Filter "Name = 'php.exe'" |
        Where-Object { $_.CommandLine -match "-S localhost:$WebPort" } |
        ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }
}

function DetenerApache {
    Get-Process httpd, php-cgi -ErrorAction SilentlyContinue |
        Where-Object { $_.Path -and ($_.Path -like "$Enlace*" -or $_.Path -like "$Local*") } |
        Stop-Process -Force -ErrorAction SilentlyContinue
}

switch ($Accion) {
    'iniciar' {
        if (-not (Test-Path (Join-Path $Apache 'modules\mod_fcgid.so'))) {
            throw "Falta Apache en $Apache. Extrae apache.zip (Apache24) y mod_fcgid.so de Apache Lounge allí."
        }
        if ([CeeJob]::Estado($NombreJob)) { throw 'El entorno de estrés ya está en marcha (usa -Accion detener)' }
        if (-not (Test-Path $Enlace)) { New-Item -ItemType Junction -Path $Enlace -Target $Local | Out-Null }
        ConfigurarApache
        Paso 'Deteniendo el campus local (servidor integrado de PHP, cron y PostgreSQL)'
        DetenerCampusLocal
        DetenerPostgres

        Paso "Iniciando PostgreSQL y Apache dentro del límite: $MemoriaGb GB de RAM y $Nucleos núcleos"
        # Un proceso oculto crea el límite, arranca todo dentro y conserva el identificador
        # del Job Object mientras Apache esté vivo (así «estado» puede leer su memoria).
        Start-Process powershell.exe -WindowStyle Hidden -ArgumentList '-NoProfile', '-ExecutionPolicy', 'Bypass',
            '-File', "`"$PSCommandPath`"", '-Accion', 'retener', '-MemoriaGb', $MemoriaGb, '-Nucleos', $Nucleos | Out-Null
        $r = ''
        for ($i = 0; $i -lt 30 -and $r -ne '200'; $i++) {
            Start-Sleep 2
            $r = & curl.exe -s -o NUL -w '%{http_code}' "$WwwRoot/login/index.php"
        }
        if ($r -ne '200') { throw "Apache no responde (HTTP $r). Revisa moodle-local\estres-logs\apache-errores.log" }
        Write-Host "Campus en Apache: $WwwRoot  $([CeeJob]::Estado($NombreJob))" -ForegroundColor Green
    }
    'retener' {
        # Un hilo por núcleo físico (0, 2, 4…): el i5-12400F tiene 6 núcleos con 2 hilos cada uno.
        $afinidad = [uint64]0
        for ($i = 0; $i -lt $Nucleos; $i++) { $afinidad = $afinidad -bor ([uint64]1 -shl ($i * 2)) }
        $job = [CeeJob]::Crear($NombreJob, [uint64]$MemoriaGb * 1GB, $afinidad)
        # Este proceso entra al límite y todo lo que arranca desde aquí lo hereda.
        [CeeJob]::Unirse($job)
        IniciarPostgres
        Start-Process -FilePath (Join-Path $Enlace 'apache\bin\httpd.exe') -WorkingDirectory (Join-Path $Enlace 'apache') `
            -WindowStyle Hidden | Out-Null
        Start-Sleep 5
        while (Get-Process httpd -ErrorAction SilentlyContinue) { Start-Sleep 5 }
    }
    'estado' {
        $e = [CeeJob]::Estado($NombreJob)
        if ($e) { $e } else { Write-Host 'El entorno de estrés no está en marcha' }
    }
    'detener' {
        DetenerApache
        DetenerPostgres
        Write-Host 'Entorno de estrés detenido. Para volver al campus local: iniciar.bat' -ForegroundColor Green
    }
}
