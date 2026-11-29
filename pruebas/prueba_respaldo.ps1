# Prueba de respaldo y restauración del Campus Virtual CEE (tarea 9 del Gantt, RNF-04).
# Uso: powershell -File pruebas\prueba_respaldo.ps1   (con el campus local en marcha)
#
# Repite en el entorno local lo que hace scripts\servidor\respaldo.ps1 y comprueba
# que se puede restaurar:
#   B1  Volcado de la base de datos con pg_dump.
#   B2  Restauración del volcado en una base aparte y comparación de tablas clave.
#   B3  Copia de moodledata con robocopy y comparación de archivos.
#   B4  Copia de seguridad de un curso con Moodle (.mbz).
#   B5  Restauración de ese curso en uno nuevo y comparación de su contenido.
# La base y el curso restaurados se borran al terminar; el campus no cambia.
. "$PSScriptRoot\..\scripts\comun.ps1"
# Los avisos de PostgreSQL salen por stderr; se evalúan los códigos de salida.
$ErrorActionPreference = 'Continue'

$fecha     = Get-Date -Format 'yyyy-MM-dd_HHmm'
$respaldos = Join-Path $Local 'respaldos'
New-Item -ItemType Directory -Force $respaldos | Out-Null
$env:PGPASSWORD = (Get-Content (Join-Path $Local 'db-credenciales.txt') -TotalCount 1).Trim()
$psql = Join-Path $PgBin 'psql.exe'
$casos = @()

function Caso($id, $descripcion, $esperado, $obtenido, [bool]$ok) {
    $script:casos += [ordered]@{ id = $id; grupo = 'Respaldo'; req = 'RNF-04'; descripcion = $descripcion
        esperado = $esperado; obtenido = $obtenido; resultado = $(if ($ok) { 'Aprobado' } else { 'Fallido' }) }
    $estado = if ($ok) { 'OK   ' } else { 'FALLA' }
    Write-Host ("{0,-4} {1} {2}  ({3})" -f $id, $estado, $descripcion, $obtenido)
}
function Conteos($base) {
    $tablas = 'user', 'course', 'course_modules', 'enrol', 'user_enrolments', 'assign_submission', 'assign_grades',
              'grade_grades', 'quiz_attempts', 'forum_posts', 'messages', 'files', 'tool_policy_acceptances', 'cohort_members'
    $sql = ($tablas | ForEach-Object { "SELECT '$_', count(*) FROM mdl_$_" }) -join ' UNION ALL '
    $r = @{}
    & $psql -h 127.0.0.1 -p $PgPort -U postgres -d $base -At -F '=' -c $sql | ForEach-Object {
        $k, $v = $_ -split '='; $r[$k] = [int]$v
    }
    return $r
}

# B1. Volcado --------------------------------------------------------------------
$volcado = Join-Path $respaldos "moodle-$fecha.dump"
& (Join-Path $PgBin 'pg_dump.exe') -h 127.0.0.1 -p $PgPort -U moodle -Fc -f $volcado moodle
$tam = if (Test-Path $volcado) { (Get-Item $volcado).Length } else { 0 }
Caso 'B1' 'Respaldo de la base de datos con pg_dump' 'Archivo de volcado creado' ("{0:N1} MB" -f ($tam / 1MB)) ($LASTEXITCODE -eq 0 -and $tam -gt 0)

# B2. Restauración en otra base ---------------------------------------------------
# En local, la clave de la base es también la del superusuario postgres (scripts\instalar.ps1),
# que es quien puede crear y borrar la base de prueba.
$prueba = 'moodle_prueba_restauracion'
& (Join-Path $PgBin 'dropdb.exe') -h 127.0.0.1 -p $PgPort -U postgres --if-exists $prueba 2>$null
& (Join-Path $PgBin 'createdb.exe') -h 127.0.0.1 -p $PgPort -U postgres -E UTF8 $prueba
& (Join-Path $PgBin 'pg_restore.exe') -h 127.0.0.1 -p $PgPort -U postgres -d $prueba --no-owner $volcado
$restOk = $LASTEXITCODE -eq 0
$a = Conteos 'moodle'; $b = Conteos $prueba
$dif = @($a.Keys | Where-Object { $a[$_] -ne $b[$_] })
Caso 'B2' 'Restauración del volcado en una base nueva: mismas filas en 14 tablas clave' '14 de 14 tablas iguales' `
    ("{0} de {1} tablas iguales ({2} usuarios, {3} calificaciones)" -f ($a.Count - $dif.Count), $a.Count, $b['user'], $b['grade_grades']) `
    ($restOk -and $dif.Count -eq 0 -and $a.Count -eq 14)
& (Join-Path $PgBin 'dropdb.exe') -h 127.0.0.1 -p $PgPort -U postgres $prueba

# B3. Copia de moodledata ------------------------------------------------------------
$copia = Join-Path $respaldos 'moodledata'
# /MIR y no /E: la copia de una prueba anterior conserva archivos que ya se borraron del campus.
& robocopy $DataRoot $copia /MIR /XD cache localcache sessions temp trashdir lock /R:2 /W:5 /NFL /NDL /NP /NJH /NJS | Out-Null
$roboOk = $LASTEXITCODE -lt 8
$orig = (Get-ChildItem (Join-Path $DataRoot 'filedir') -Recurse -File).Count
$cop  = (Get-ChildItem (Join-Path $copia 'filedir') -Recurse -File).Count
Caso 'B3' 'Copia de los archivos subidos (moodledata) con robocopy' 'Mismos archivos en la copia' "$cop de $orig archivos" ($roboOk -and $orig -eq $cop -and $orig -gt 0)

# B4 y B5. Copia de seguridad y restauración de un curso con Moodle -------------------
$cli = Join-Path $MoodleDir 'admin\cli'
$destino = Join-Path $respaldos "curso-$fecha"
New-Item -ItemType Directory -Force $destino | Out-Null
# Curso de ejemplo: SI707U-AAAA-MM (el año y el mes dependen del día de instalación).
$idCorto = & $psql -h 127.0.0.1 -p $PgPort -U postgres -d moodle -At -F '|' -c `
    "SELECT id, shortname FROM mdl_course WHERE shortname ~ '^SI707U-[0-9]{4}-[0-9]{2}$' ORDER BY startdate DESC LIMIT 1"
$id, $corto = "$idCorto" -split '\|', 2
& $Php (Join-Path $cli 'backup.php') --courseid=$id --destination=$destino | Out-Null
$mbz = Get-ChildItem $destino -Filter '*.mbz' | Select-Object -First 1
Caso 'B4' "Copia de seguridad del curso $corto desde Moodle (.mbz)" 'Archivo .mbz creado' `
    $(if ($mbz) { "{0} ({1:N1} MB)" -f $mbz.Name, ($mbz.Length / 1MB) } else { 'Sin archivo' }) ([bool]$mbz)

if ($mbz) {
    $verificar = @'
<?php
define('CLI_SCRIPT', 1);
require getenv('CEE_MOODLE_CONFIG');
require_once($CFG->dirroot . '/course/lib.php');
$orig = $DB->get_record('course', ['shortname' => getenv('CEE_CURSO_RESPALDO')]);
// Moodle restaura con el nombre corto «SI707U-AAAA-MM_N» y el nombre «… copia N».
$nuevo = $DB->get_record_sql("SELECT * FROM {course} WHERE shortname LIKE ? ORDER BY id DESC", [$orig->shortname . '\_%'], IGNORE_MULTIPLE);
if (!$nuevo) { echo "0|Sin curso restaurado"; exit; }
$cuenta = fn($c, $t) => $DB->count_records($t, ['course' => $c->id]);
$a = [$cuenta($orig, 'course_modules'), $cuenta($orig, 'assign'), $cuenta($orig, 'quiz'), $cuenta($orig, 'course_sections')];
$b = [$cuenta($nuevo, 'course_modules'), $cuenta($nuevo, 'assign'), $cuenta($nuevo, 'quiz'), $cuenta($nuevo, 'course_sections')];
$ok = $a === $b ? 1 : 0;
echo "$ok|{$b[0]} actividades, {$b[1]} tareas, {$b[2]} cuestionario, {$b[3]} secciones (original: {$a[0]}, {$a[1]}, {$a[2]}, {$a[3]})";
delete_course($nuevo, false);
fix_course_sortorder();
'@
    $tmp = Join-Path $env:TEMP 'cee_verificar_restauracion.php'
    [IO.File]::WriteAllText($tmp, $verificar)
    $env:CEE_MOODLE_CONFIG = Join-Path $MoodleDir 'config.php'
    $env:CEE_CURSO_RESPALDO = $corto
    $cat = & $Php -r "define('CLI_SCRIPT',1); require '$($MoodleDir -replace '\\','/')/config.php'; echo core_course_category::get_default()->id;"
    & $Php (Join-Path $cli 'restore_backup.php') --file="$($mbz.FullName)" --categoryid=$cat | Out-Null
    $ok, $detalle = (& $Php $tmp) -split '\|', 2
    Caso 'B5' 'Restauración del curso en uno nuevo: mismo contenido (luego se borra)' 'Mismas actividades, tareas, cuestionario y secciones' $detalle ($ok -eq '1')
    Remove-Item $tmp
}
Remove-Item Env:PGPASSWORD

$aprobados = @($casos | Where-Object { $_.resultado -eq 'Aprobado' }).Count
Write-Host "`n$aprobados de $($casos.Count) casos aprobados"
[IO.File]::WriteAllText((Join-Path $PSScriptRoot 'resultados-respaldo.json'),
    ([ordered]@{ fecha = (Get-Date -Format 'yyyy-MM-dd HH:mm'); casos = $casos } | ConvertTo-Json -Depth 4),
    [Text.UTF8Encoding]::new($false))
