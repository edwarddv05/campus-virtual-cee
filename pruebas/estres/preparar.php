<?php
// Datos para las pruebas de estrés: cuentas ficticias «estres0001…» y cursos con la
// estructura de la plantilla del CEE (8 semanas, una tarea y una asistencia por semana)
// de 30, 100, 500, 1000 y 2000 participantes, con notas y asistencia ya registradas.
//
//   php pruebas/estres/preparar.php            crea lo que falte
//   php pruebas/estres/preparar.php --limpiar  borra cursos EST-* y cuentas estres*
//
// Solo para el entorno de pruebas: las cuentas usan una contraseña conocida.

define('CLI_SCRIPT', true);
$moodle = getenv('CEE_MOODLE_DIR') ?: __DIR__ . '/../../moodle-local/moodle';
require($moodle . '/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');
require_once($CFG->dirroot . '/mod/attendance/locallib.php');

const CEE_ESTRES_CLAVE = 'Estres-2026';
const CEE_ESTRES_TAMANOS = [30, 100, 500, 1000, 2000];
const CEE_ESTRES_SEMANAS = 8;
const CEE_ESTRES_DICTADAS = 4; // Semanas con nota y asistencia ya registradas.

set_debugging(DEBUG_DEVELOPER, true);
[$opciones] = cli_get_params(['limpiar' => false]);
\core\session\manager::set_user(get_admin());
core_php_time_limit::raise();
raise_memory_limit(MEMORY_HUGE);

if ($opciones['limpiar']) {
    foreach ($DB->get_records_select('course', $DB->sql_like('shortname', '?'), ['EST-%']) as $curso) {
        delete_course($curso, false);
        cli_writeln("  Curso {$curso->shortname} borrado");
    }
    $usuarios = $DB->get_records_select('user', 'deleted = 0 AND ' . $DB->sql_like('username', '?'), ['estres%']);
    foreach ($usuarios as $u) {
        delete_user($u);
    }
    cli_writeln('  ' . count($usuarios) . ' cuentas de estrés borradas');
    purge_all_caches();
    exit(0);
}

$gen = new testing_data_generator();
$total = max(CEE_ESTRES_TAMANOS);

// Cuentas: un docente por curso y $total estudiantes, con la política de privacidad aceptada.
cli_heading('Cuentas');
$vigente = $DB->get_field_sql('SELECT currentversionid FROM {tool_policy} ORDER BY id', [], IGNORE_MULTIPLE);
$cuentas = [];
$docentes = array_map(fn($n) => sprintf('estresdoc%04d', $n), CEE_ESTRES_TAMANOS);
foreach (array_merge($docentes, array_map(fn($i) => sprintf('estres%04d', $i), range(1, $total))) as $usuario) {
    $u = $DB->get_record('user', ['username' => $usuario, 'deleted' => 0]);
    if (!$u) {
        $u = $gen->create_user(['username' => $usuario, 'password' => CEE_ESTRES_CLAVE, 'auth' => 'manual',
            'firstname' => str_starts_with($usuario, 'estresdoc') ? 'Docente' : 'Participante',
            'lastname' => 'Estrés ' . substr($usuario, -4), 'email' => "{$usuario}@estres.local", 'lang' => 'es',
            'policyagreed' => 1]);
        if ($vigente && !$DB->record_exists('tool_policy_acceptances', ['policyversionid' => $vigente, 'userid' => $u->id])) {
            $DB->insert_record('tool_policy_acceptances', ['policyversionid' => $vigente, 'userid' => $u->id,
                'status' => 1, 'lang' => 'es', 'usermodified' => $u->id, 'timecreated' => time(), 'timemodified' => time()]);
        }
    }
    $cuentas[$usuario] = $u;
}
cli_writeln('  ' . count($cuentas) . ' cuentas listas (contraseña ' . CEE_ESTRES_CLAVE . ')');
$alumnos = array_values(array_slice($cuentas, count($docentes)));

// Cursos: uno por tamaño, en la semana 5 de 8, como un curso del CEE a mitad de dictado.
$lunes = strtotime('monday this week') - CEE_ESTRES_DICTADAS * WEEKSECS;
foreach (CEE_ESTRES_TAMANOS as $n) {
    $corto = sprintf('EST-%04d', $n);
    // Un docente por curso: la regla de carga docente de local_cee no deja que uno dicte más de dos.
    $docente = $cuentas[sprintf('estresdoc%04d', $n)];
    if ($existente = $DB->get_record('course', ['shortname' => $corto])) {
        $gen->enrol_user($docente->id, $existente->id, 'editingteacher');
        cli_writeln("  {$corto} ya existe");
        continue;
    }
    $inicio = microtime(true);
    $transaccion = $DB->start_delegated_transaction();
    $curso = $gen->create_course(['fullname' => "Prueba de estrés · {$n} participantes", 'shortname' => $corto,
        'format' => 'weeks', 'numsections' => CEE_ESTRES_SEMANAS, 'startdate' => $lunes,
        'enddate' => $lunes + CEE_ESTRES_SEMANAS * WEEKSECS, 'enablecompletion' => 1, 'lang' => 'es'],
        ['createsections' => true]);
    $nota = grade_item::fetch_course_item($curso->id);
    $nota->grademax = 20;
    $nota->gradepass = 11;
    $nota->update();

    $gen->enrol_user($docente->id, $curso->id, 'editingteacher');
    $matriculados = array_slice($alumnos, 0, $n);
    foreach ($matriculados as $a) {
        $gen->enrol_user($a->id, $curso->id, 'student');
    }
    $gen->create_module('forum', ['course' => $curso->id, 'section' => 0, 'name' => 'Foro de consultas']);

    for ($s = 1; $s <= CEE_ESTRES_SEMANAS; $s++) {
        $dia = $lunes + ($s - 1) * WEEKSECS;
        $gen->create_module('page', ['course' => $curso->id, 'section' => $s, 'name' => "Material de la semana {$s}",
            'content' => str_repeat('<p>Contenido de la sesión.</p>', 20)]);
        $tarea = $gen->create_module('assign', ['course' => $curso->id, 'section' => $s, 'name' => "Tarea {$s}",
            'grade' => 20, 'duedate' => $dia + 6 * DAYSECS + 23 * HOURSECS, 'assignsubmission_onlinetext_enabled' => 1,
            'submissiondrafts' => 0, 'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1]);
        $cm = $gen->create_module('attendance', ['course' => $curso->id, 'section' => $s,
            'name' => "Asistencia · Semana {$s}", 'grade' => 0]);
        $contexto = context_module::instance($cm->cmid);
        $att = new mod_attendance_structure($DB->get_record('attendance', ['id' => $cm->id]),
            get_coursemodule_from_instance('attendance', $cm->id), $curso, $contexto);
        $sesion = $att->add_session((object) ['sessdate' => $dia + DAYSECS + 19 * HOURSECS,
            'duration' => 9000, 'groupid' => 0, 'description' => "Clase {$s}", 'descriptionformat' => FORMAT_HTML,
            'descriptionitemid' => 0, 'timemodified' => time(), 'calendarevent' => 0, 'statusset' => 0, 'absenteereport' => 1]);
        if ($s > CEE_ESTRES_DICTADAS) {
            continue;
        }
        // Semanas dictadas: nota de cada estudiante y asistencia tomada (en bloque, como lo haría el docente).
        $assign = new assign(context_module::instance($tarea->cmid), null, $curso);
        $estados = array_values(attendance_get_statuses($cm->id));
        $conjunto = implode(',', array_column($estados, 'id'));
        $logs = [];
        foreach ($matriculados as $i => $a) {
            $g = $assign->get_user_grade($a->id, true);
            $g->grade = 8 + (($i * 7 + $s * 3) % 13);
            $g->grader = $docente->id;
            $assign->update_grade($g);
            $logs[] = ['sessionid' => $sesion, 'studentid' => $a->id, 'statusid' => $estados[($i + $s) % 7 === 0 ? 1 : 0]->id,
                'statusset' => $conjunto, 'timetaken' => $dia + DAYSECS + 22 * HOURSECS, 'takenby' => $docente->id, 'remarks' => ''];
        }
        $DB->insert_records('attendance_log', $logs);
        $DB->update_record('attendance_sessions', ['id' => $sesion, 'lasttaken' => $dia + DAYSECS + 22 * HOURSECS,
            'lasttakenby' => $docente->id]);
    }
    $transaccion->allow_commit();
    cli_writeln(sprintf('  %s: %d participantes, 8 semanas (%.0f s)', $corto, $n, microtime(true) - $inicio));
}
// Identificadores que usa carga.py: curso, actividades y una sesión de asistencia de cada tamaño.
$ids = [];
foreach (CEE_ESTRES_TAMANOS as $n) {
    $curso = $DB->get_record('course', ['shortname' => sprintf('EST-%04d', $n)], 'id', MUST_EXIST);
    $modinfo = get_fast_modinfo($curso->id);
    $cms = fn($mod) => array_values(array_map(fn($cm) => (int) $cm->id, $modinfo->get_instances_of($mod)));
    $asistencias = $modinfo->get_instances_of('attendance');
    $primera = reset($asistencias);
    $ids[$n] = ['docente' => sprintf('estresdoc%04d', $n), 'curso' => (int) $curso->id,
        'page' => $cms('page'), 'assign' => $cms('assign'), 'attendance' => $cms('attendance'),
        'sesion' => (int) $DB->get_field('attendance_sessions', 'id', ['attendanceid' => $primera->instance], IGNORE_MULTIPLE)];
}
file_put_contents(__DIR__ . '/cursos.json', json_encode($ids, JSON_PRETTY_PRINT));
purge_all_caches();
cli_writeln("\nListo. Identificadores en pruebas/estres/cursos.json");
