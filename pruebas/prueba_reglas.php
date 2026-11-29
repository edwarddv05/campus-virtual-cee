<?php
// Pruebas de las reglas del CEE (plugin local_cee) y de la fórmula de notas.
// Uso: php pruebas/prueba_reglas.php
//
// Crea cursos, matrículas y notas de prueba dentro de una transacción y al final la
// deshace: el campus queda exactamente como estaba. Guarda el resultado en
// pruebas/resultados-reglas.json.

define('CLI_SCRIPT', true);
$moodle = getenv('CEE_MOODLE_DIR') ?: __DIR__ . '/../moodle-local/moodle';
require($moodle . '/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/local/cee/lib.php');

$casos = [];
function caso(string $id, string $regla, string $descripcion, string $esperado, callable $prueba): void {
    global $casos;
    try {
        [$ok, $obtenido] = $prueba();
    } catch (Throwable $e) {
        [$ok, $obtenido] = [false, 'Error: ' . $e->getMessage()];
    }
    $casos[] = compact('id', 'regla', 'descripcion', 'esperado', 'obtenido') + ['resultado' => $ok ? 'Aprobado' : 'Fallido'];
    cli_writeln(sprintf('%-4s %-6s %s', $id, $ok ? 'OK' : 'FALLA', $descripcion) . "  ({$obtenido})");
}

\core\session\manager::set_user(get_admin());
$gen = new testing_data_generator();
$coord = $DB->get_record('user', ['username' => 'lramirez'], '*', MUST_EXIST);
$docente = $DB->get_record('user', ['username' => 'cmendoza'], '*', MUST_EXIST);
$sistemas = $DB->get_field('course_categories', 'id', ['idnumber' => 'SIS'], MUST_EXIST);
$avisos = fn(string $tipo) => $DB->count_records('notifications',
    ['useridto' => $coord->id, 'component' => 'local_cee', 'eventtype' => $tipo]);
$curso = fn(string $nombre) => $gen->create_course(['fullname' => $nombre, 'category' => $sistemas,
    'startdate' => time() - DAYSECS, 'enddate' => time() + 28 * DAYSECS]);
$profesor = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);

$transaccion = $DB->start_delegated_transaction();
try {
    // ------------------------------------------------------------------ carga docente (BPMN 2)
    $antes = \local_cee\observer::cursos_en_curso($docente->id, $profesor);
    $c1 = $curso('Prueba carga docente 1');
    $c2 = $curso('Prueba carga docente 2');
    $gen->enrol_user($docente->id, $c1->id, 'editingteacher');
    caso('L1', 'RN-05', "El docente con {$antes} curso en curso acepta otro (queda con 2)", 'Asociado',
        function() use ($docente, $c1) {
            $ok = user_has_role_assignment($docente->id, $GLOBALS['profesor'], context_course::instance($c1->id)->id);
            return [$ok, $ok ? 'Asociado; cursos en curso: ' . \local_cee\observer::cursos_en_curso($docente->id, $GLOBALS['profesor']) : 'No asociado'];
        });
    $previos = $avisos('requerimientodocente');
    $gen->enrol_user($docente->id, $c2->id, 'editingteacher');
    caso('L2', 'RN-05', 'Un tercer curso en curso no se asocia y se retira la matrícula', 'No asociado ni matriculado',
        function() use ($docente, $c2) {
            $rol = user_has_role_assignment($docente->id, $GLOBALS['profesor'], context_course::instance($c2->id)->id);
            $mat = is_enrolled(context_course::instance($c2->id), $docente->id, '', false);
            return [!$rol && !$mat, ($rol ? 'Con rol' : 'Sin rol') . ' · ' . ($mat ? 'matriculado' : 'sin matrícula')];
        });
    caso('L3', 'RN-05', 'La coordinación recibe «Requerimiento de docente»', '1 notificación nueva',
        fn() => [$avisos('requerimientodocente') == $previos + 1, ($avisos('requerimientodocente') - $previos) . ' notificación(es) nueva(s)']);
    $finalizado = $gen->create_course(['fullname' => 'Prueba curso terminado', 'category' => $sistemas,
        'startdate' => time() - 60 * DAYSECS, 'enddate' => time() - DAYSECS]);
    $gen->enrol_user($docente->id, $finalizado->id, 'editingteacher');
    caso('L4', 'RN-05', 'Un curso ya terminado no cuenta en la carga docente', 'Asociado',
        fn() => [user_has_role_assignment($docente->id, $GLOBALS['profesor'], context_course::instance($finalizado->id)->id), 'Asociado']);

    // ------------------------------------------------------------------ fórmula y cierre (BPMN 3)
    $c3 = $curso('Prueba cierre del curso');
    $grupo = grade_category::fetch_course_category($c3->id);
    $grupo->aggregation = GRADE_AGGREGATE_WEIGHTED_MEAN;
    $grupo->aggregateonlygraded = 1;
    $grupo->update();
    $items = [];
    foreach (['ASIS', 'PC1', 'PC2', 'PC3', 'PC4'] as $n) {
        $a = $gen->create_module('assign', ['course' => $c3->id, 'name' => $n, 'grade' => 20]);
        $gi = grade_item::fetch(['courseid' => $c3->id, 'itemmodule' => 'assign', 'iteminstance' => $a->id]);
        $gi->aggregationcoef = 1;
        $gi->update();
        $items[$n] = $gi;
    }
    // Un cuestionario de autoevaluación con peso 0, como en la plantilla.
    $q = $gen->create_module('assign', ['course' => $c3->id, 'name' => 'Autoevaluación', 'grade' => 20]);
    $items['AUTO'] = grade_item::fetch(['courseid' => $c3->id, 'itemmodule' => 'assign', 'iteminstance' => $q->id]);
    $items['AUTO']->aggregationcoef = 0;
    $items['AUTO']->update();
    $total = grade_item::fetch_course_item($c3->id);
    $total->grademax = 20;
    $total->gradepass = 11;
    $total->update();

    $aprueba = $gen->create_user(['firstname' => 'Prueba', 'lastname' => 'Aprueba']);
    $desaprueba = $gen->create_user(['firstname' => 'Prueba', 'lastname' => 'Desaprueba']);
    $gen->enrol_user($aprueba->id, $c3->id, 'student');
    $gen->enrol_user($desaprueba->id, $c3->id, 'student');
    // Igual que al calificar una tarea: mod_assign envía la nota al libro con grade_update().
    $notas = function($u, array $n) use ($items, $c3) {
        foreach ($n as $k => $v) {
            grade_update('mod/assign', $c3->id, 'mod', 'assign', $items[$k]->iteminstance, 0,
                [$u->id => ['userid' => $u->id, 'rawgrade' => $v]]);
        }
    };
    // Igual que al escribir la nota en el Informe del calificador: update_final_grade().
    $calificador = function($u, array $n) use ($items) {
        foreach ($n as $k => $v) {
            $items[$k]->update_final_grade($u->id, $v, 'gradebook');
        }
    };
    $pref = fn($u) => get_user_preferences(\local_cee\observer::PREF_RESULTADO . $c3->id, null, $u->id);
    $previos = $avisos('alertaaprobacion');

    $notas($aprueba, ['ASIS' => 20, 'PC1' => 12, 'PC2' => 14]);
    caso('L5', 'RN-08', 'Con notas pendientes no hay resultado ni alerta', 'Sin resultado',
        fn() => [\local_cee\observer::resultado($c3->id, $aprueba->id) === null && $pref($aprueba) === null, 'Sin resultado']);
    caso('L6', 'RN-07', 'Mientras avanza, el total promedia solo lo calificado (20, 12, 14)', '15,33',
        function() use ($c3, $aprueba) {
            grade_regrade_final_grades($c3->id);
            $v = grade_grade::fetch(['itemid' => grade_item::fetch_course_item($c3->id)->id, 'userid' => $aprueba->id])->finalgrade;
            return [abs($v - 15.3333) < 0.01, number_format($v, 2, ',', '')];
        });
    $notas($aprueba, ['AUTO' => 0, 'PC3' => 10, 'PC4' => 8]);
    caso('L7', 'RN-07', 'Nota final 20 % cada componente; la autoevaluación (0) no pesa', '12,80',
        function() use ($c3, $aprueba) {
            grade_regrade_final_grades($c3->id);
            $v = grade_grade::fetch(['itemid' => grade_item::fetch_course_item($c3->id)->id, 'userid' => $aprueba->id])->finalgrade;
            return [abs($v - 12.8) < 0.01, number_format($v, 2, ',', '')];
        });
    caso('L8', 'RN-08', 'Con todas sus notas y 12,80 ≥ 11 queda «aprobado»', 'aprobado', fn() => [$pref($aprueba) === 'aprobado', (string) $pref($aprueba)]);
    caso('L9', 'RN-08', 'La coordinación recibe «Certificado de aprobación»', '1 notificación nueva',
        fn() => [$avisos('alertaaprobacion') == $previos + 1, ($avisos('alertaaprobacion') - $previos) . ' notificación(es) nueva(s)']);
    $notas($aprueba, ['PC4' => 9]);
    caso('L10', 'RN-08', 'Una nueva nota con el mismo resultado no repite la alerta', 'Sin notificación nueva',
        fn() => [$avisos('alertaaprobacion') == $previos + 1, ($avisos('alertaaprobacion') - $previos - 1) . ' notificación(es) adicional(es)']);

    $calificador($desaprueba, ['ASIS' => 10, 'PC1' => 8, 'PC2' => 10, 'PC3' => 9, 'PC4' => 11, 'AUTO' => 20]);
    caso('L11', 'RN-09', 'Notas puestas en el Informe del calificador: con 9,60 < 11 queda «participacion» y no se alerta', 'participacion, sin alerta',
        fn() => [$pref($desaprueba) === 'participacion' && $avisos('alertaaprobacion') == $previos + 1,
            $pref($desaprueba) . ', ' . ($avisos('alertaaprobacion') - $previos - 1) . ' alerta(s)']);
    caso('L12', 'RN-09', 'El menú del curso ofrece el certificado de participación solo a quien no aprobó', 'Solo a «Desaprueba»',
        function() use ($c3, $aprueba, $desaprueba) {
            $tiene = function($u) use ($c3) {
                \core\session\manager::set_user($u);
                $nodo = navigation_node::create('curso');
                local_cee_extend_navigation_course($nodo, $c3, context_course::instance($c3->id));
                return (bool) $nodo->find('local_cee_certificado', navigation_node::TYPE_CUSTOM);
            };
            [$a, $d] = [$tiene($aprueba), $tiene($desaprueba)];
            \core\session\manager::set_user(get_admin());
            return [!$a && $d, 'Aprueba: ' . ($a ? 'sí' : 'no') . ' · Desaprueba: ' . ($d ? 'sí' : 'no')];
        });

    // ------------------------------------------------------------------ cuentas
    caso('L13', 'RN-12', 'Bloqueo tras 10 intentos fallidos en 30 min, por 30 min', '10 · 30 min · 30 min',
        fn() => [$CFG->lockoutthreshold == 10 && $CFG->lockoutwindow == 1800 && $CFG->lockoutduration == 1800,
            "{$CFG->lockoutthreshold} · " . ($CFG->lockoutwindow / 60) . ' min · ' . ($CFG->lockoutduration / 60) . ' min']);
} finally {
    try {
        $transaccion->rollback(new Exception('fin de la prueba'));
    } catch (Exception $e) {
        // rollback() vuelve a lanzar la excepción: es lo esperado.
    }
}

caso('L14', '—', 'Todo lo creado por la prueba se deshizo', 'Sin cursos «Prueba …»',
    fn() => [!$DB->record_exists_select('course', $DB->sql_like('fullname', '?'), ['Prueba %']), 'Sin cursos de prueba']);

$ok = count(array_filter($casos, fn($c) => $c['resultado'] === 'Aprobado'));
cli_writeln('');
cli_writeln("{$ok} de " . count($casos) . ' casos aprobados');
file_put_contents(__DIR__ . '/resultados-reglas.json', json_encode(['fecha' => date('Y-m-d H:i'),
    'casos' => $casos], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
exit($ok === count($casos) ? 0 : 1);
