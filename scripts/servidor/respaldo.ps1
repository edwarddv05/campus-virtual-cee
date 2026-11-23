# Respaldo diario del campus CEE: base de datos (pg_dump) y archivos (moodledata).
# Lo ejecuta la tarea «CEE Campus - respaldo» a las 2:00.
#
# Los volcados de la base se guardan por fecha y se borran pasados $Dias días.
# moodledata se copia acumulando: Moodle guarda cada archivo con el nombre de su
# hash y no lo modifica, así que una sola copia sin borrados sirve para
# restaurar cualquiera de los volcados guardados.
param(
    [string]$Base = 'C:\CEE-Campus',
    [string]$Destino,       # Copia adicional en otro disco o carpeta de red
    [int]$Dias = 14
)
$ErrorActionPreference = 'Stop'
$respaldos = Join-Path $Base 'respaldos'
New-Item -ItemType Directory -Force $respaldos | Out-Null
Start-Transcript -Path (Join-Path $Base 'logs\respaldo.log') -Append | Out-Null
try {
    $cred = ConvertFrom-StringData (Get-Content (Join-Path $Base 'credenciales.txt') -Raw)
    $fecha = Get-Date -Format 'yyyy-MM-dd_HHmm'

    $env:PGPASSWORD = $cred.moodle_bd
    $volcado = Join-Path $respaldos "moodle-$fecha.dump"
    & (Join-Path $Base 'apps\pgsql\bin\pg_dump.exe') -h 127.0.0.1 -p 5432 -U moodle -Fc -f $volcado moodle
    if ($LASTEXITCODE -ne 0) { throw 'pg_dump falló' }
    Remove-Item Env:PGPASSWORD
    Copy-Item (Join-Path $Base 'moodle\config.php') (Join-Path $respaldos 'config.php') -Force

    # cache, localcache, sessions, temp y trashdir se regeneran solos.
    & robocopy (Join-Path $Base 'moodledata') (Join-Path $respaldos 'moodledata') /E `
        /XD cache localcache sessions temp trashdir lock /R:2 /W:5 /NFL /NDL /NP /NJH
    if ($LASTEXITCODE -ge 8) { throw "robocopy de moodledata terminó con código $LASTEXITCODE" }

    Get-ChildItem $respaldos -Filter 'moodle-*.dump' |
        Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-$Dias) } | Remove-Item

    if ($Destino) {
        # /MIR deja el destino igual a respaldos, incluidos los volcados ya borrados.
        & robocopy $respaldos (Join-Path $Destino 'CEE-Campus-respaldos') /MIR /R:2 /W:5 /NFL /NDL /NP /NJH
        if ($LASTEXITCODE -ge 8) { throw "La copia a $Destino terminó con código $LASTEXITCODE" }
    }
    Write-Host "Respaldo $fecha completo."
} finally {
    Stop-Transcript | Out-Null
}
