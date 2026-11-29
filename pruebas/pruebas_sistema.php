<?php
// Pruebas del sistema del Campus Virtual CEE (tarea 9 del Gantt).
// Uso: php pruebas/pruebas_sistema.php
//
// Comprueba, sobre el campus instalado, el acceso, los permisos de cada rol y
// la configuración de la matriz de requisitos. No modifica datos. Guarda el
// resultado en pruebas/resultados-pruebas.json para el reporte de pruebas.

define('CLI_SCRIPT', true);
$moodle = getenv('CEE_MOODLE_DIR') ?: __DIR__ . '/../moodle-local/moodle';
require($moodle . '/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->libdir . '/authlib.php');

$casos = [];
/**
 * Registra un caso de prueba.
 */
function caso(string $id, string $grupo, string $req, string $descripcion, string $esperado, callable $prueba): void {
    global $casos;
    try {
        [$ok, $obtenido] = $prueba();
    } catch (Throwable $e) {
        [$ok, $obtenido] = [false, 'Error: ' . $e->getMessage()];
    }
    $casos[] = compact('id', 'grupo', 'req', 'descripcion', 'esperado', 'obtenido') + ['resultado' => $ok ? 'Aprobado' : 'Fallido'];
    cli_writeln(sprintf('%-4s %-9s %s', $id, $ok ? 'OK' : 'FALLA', $descripcion) . ($ok ? '' : "  -> {$obtenido}"));
}
$si = fn(bool $b) => $b ? 'Sí' : 'No';

$u = fn(string $usuario) => $DB->get_record('user', ['username' => $usuario], '*', MUST_EXIST);
// Los cursos se nombran CÓDIGO-AAAA-MM (año y mes de inicio): se busca la edición más reciente del código.
$curso = function(string $codigo) use ($DB) {
    if ($c = $DB->get_record('course', ['shortname' => $codigo])) {
        return $c;
    }
    foreach ($DB->get_records_select('course', $DB->sql_like('shortname', '?'), [$codigo . '-%'], 'startdate DESC, id DESC') as $c) {
        if (preg_match('/^' . preg_quote($codigo, '/') . '-\d{4}-\d{2}$/', $c->shortname)) {
            return $c;
        }
    }
    throw new moodle_exception('No existe el curso ' . $codigo);
};
$ctx = fn(string $codigo) => context_course::instance($curso($codigo)->id);
$admin = $u('admin');
$coord = $u('lramirez');
$docente = $u('cmendoza');
$alumna = $u('mfernandez');
$catcee = context_coursecat::instance(core_course_category::get_default()->id);
$clave = 'Campus-2026';

// ---------------------------------------------------------------------------
// 1. Acceso
// ---------------------------------------------------------------------------
foreach (['admin' => 'Admin-2026', 'lramirez' => $clave, 'cmendoza' => $clave, 'mfernandez' => $clave] as $usuario => $contrasena) {
    caso('A' . (count($casos) + 1), 'Acceso', 'RF-01', "Inicia sesión con usuario y contraseña: {$usuario}", 'Acceso concedido',
        function() use ($usuario, $contrasena) {
            $r = authenticate_user_login($usuario, $contrasena, false, $motivo);
            return [$r !== false, $r ? 'Acceso concedido' : "Rechazado (código {$motivo})"];
        });
}
caso('A5', 'Acceso', 'RF-01', 'Rechaza una contraseña incorrecta', 'Acceso rechazado', function() {
    $r = authenticate_user_login('mfernandez', 'clave-equivocada', false, $motivo);
    return [$r === false, $r ? 'Acceso concedido' : 'Acceso rechazado'];
});
caso('A6', 'Acceso', 'RF-01', 'No permite entrar con el correo en lugar del usuario', 'Acceso rechazado', function() use ($alumna, $clave) {
    $r = authenticate_user_login($alumna->email, $clave, false, $motivo);
    return [$r === false, $r ? 'Acceso concedido' : 'Acceso rechazado'];
});
caso('A7', 'Acceso', 'RNF-05', 'El campus exige iniciar sesión (no hay acceso de invitados al contenido)', 'forcelogin = 1',
    fn() => [(bool) $CFG->forcelogin, 'forcelogin = ' . (int) $CFG->forcelogin]);
caso('A8', 'Acceso', 'RF-05', 'No hay autorregistro: solo el administrador crea cuentas', 'Sin método de registro',
    fn() => [empty($CFG->registerauth), $CFG->registerauth === '' ? 'Sin método de registro' : $CFG->registerauth]);
caso('A9', 'Acceso', 'RNF-06', 'La política de privacidad (Ley 29733) está vigente y es obligatoria', 'Política vigente y obligatoria', function() use ($DB, $CFG) {
    $v = $DB->get_record_sql('SELECT v.* FROM {tool_policy} p JOIN {tool_policy_versions} v ON v.id = p.currentversionid
        WHERE v.type = 1');
    $ok = $CFG->sitepolicyhandler === 'tool_policy' && $v && (int) $v->optional === 0;
    return [$ok, $v ? "«{$v->name}» v{$v->revision}, " . ((int) $v->optional === 0 ? 'obligatoria' : 'opcional') : 'Sin política vigente'];
});
caso('A10', 'Acceso', 'RNF-06', 'Quien no aceptó la política es enviado a aceptarla antes de usar el campus', 'Redirige a la página de aceptación', function() {
    // El gestor de políticas indica a Moodle adónde enviar a quien aún no aceptó.
    $url = (new \core_privacy\local\sitepolicy\manager())->get_redirect_url(false);
    return [$url !== null, $url ? 'Redirige a ' . $url->out_as_local_url(false) : 'Sin redirección'];
});

// ---------------------------------------------------------------------------
// 2. Roles y permisos
// ---------------------------------------------------------------------------
caso('R1', 'Roles', 'RF-07', 'admin es administrador del sitio', 'Sí', fn() => [is_siteadmin($admin), $si(is_siteadmin($admin))]);
caso('R2', 'Roles', 'RF-07', 'La coordinadora no es administradora del sitio', 'No',
    fn() => [!is_siteadmin($coord) && !has_capability('moodle/site:config', context_system::instance(), $coord), $si(is_siteadmin($coord))]);
caso('R3', 'Roles', 'RF-08', 'La coordinadora crea cursos en la categoría del CEE', 'Sí',
    fn() => [has_capability('moodle/course:create', $catcee, $coord), $si(has_capability('moodle/course:create', $catcee, $coord))]);
caso('R4', 'Roles', 'RF-10', 'La coordinadora ve un curso oculto (PLANTILLA-CEE)', 'Sí',
    fn() => [can_access_course($curso('PLANTILLA-CEE'), $coord), $si(can_access_course($curso('PLANTILLA-CEE'), $coord))]);
caso('R5', 'Roles', 'RF-13', 'La coordinadora matricula estudiantes en los cursos del CEE', 'Sí',
    fn() => [has_capability('enrol/manual:enrol', $ctx('SI707U'), $coord), $si(has_capability('enrol/manual:enrol', $ctx('SI707U'), $coord))]);
caso('R6', 'Roles', 'RF-14', 'La coordinadora gestiona las cohortes de la categoría del CEE', 'Sí',
    fn() => [has_capability('moodle/cohort:manage', $catcee, $coord), $si(has_capability('moodle/cohort:manage', $catcee, $coord))]);
caso('R7', 'Roles', 'RF-11', 'La coordinadora puede copiar el curso plantilla', 'Sí', function() use ($ctx, $catcee, $coord, $si) {
    $ok = has_all_capabilities(['moodle/backup:backupcourse', 'moodle/course:view'], $ctx('PLANTILLA-CEE'), $coord)
        && has_capability('moodle/restore:restorecourse', $catcee, $coord) && has_capability('moodle/course:create', $catcee, $coord);
    return [$ok, $si($ok)];
});
caso('R8', 'Roles', 'RF-21/28', 'La coordinadora ve y exporta las calificaciones y los registros', 'Sí', function() use ($ctx, $coord, $si) {
    $ok = has_all_capabilities(['moodle/grade:viewall', 'gradeexport/xls:view', 'report/log:view'], $ctx('SI707U'), $coord);
    return [$ok, $si($ok)];
});
caso('R9', 'Roles', 'RF-15/16', 'El docente edita su curso (agrega materiales y tareas)', 'Sí',
    fn() => [has_capability('moodle/course:manageactivities', $ctx('SI707U'), $docente), $si(has_capability('moodle/course:manageactivities', $ctx('SI707U'), $docente))]);
caso('R10', 'Roles', 'RNF-05', 'El docente no entra a un curso que no dicta (PLANTILLA-CEE)', 'No',
    fn() => [!can_access_course($curso('PLANTILLA-CEE'), $docente), $si(can_access_course($curso('PLANTILLA-CEE'), $docente))]);
caso('R11', 'Roles', 'RF-19', 'El docente califica las entregas de su curso', 'Sí',
    fn() => [has_capability('mod/assign:grade', $ctx('SI707U'), $docente), $si(has_capability('mod/assign:grade', $ctx('SI707U'), $docente))]);
caso('R12', 'Roles', 'RF-21', 'El docente exporta las calificaciones a Excel', 'Sí',
    fn() => [has_capability('gradeexport/xls:view', $ctx('SI707U'), $docente), $si(has_capability('gradeexport/xls:view', $ctx('SI707U'), $docente))]);
caso('R13', 'Roles', 'RF-27', 'El docente ve el avance de cada estudiante', 'Sí',
    fn() => [has_capability('report/progress:view', $ctx('SI707U'), $docente), $si(has_capability('report/progress:view', $ctx('SI707U'), $docente))]);
caso('R14', 'Roles', 'RF-17', 'La estudiante puede entregar tareas', 'Sí',
    fn() => [has_capability('mod/assign:submit', $ctx('SI707U'), $alumna), $si(has_capability('mod/assign:submit', $ctx('SI707U'), $alumna))]);
caso('R15', 'Roles', 'RNF-05', 'La estudiante no puede editar el curso', 'No',
    fn() => [!has_capability('moodle/course:manageactivities', $ctx('SI707U'), $alumna), $si(has_capability('moodle/course:manageactivities', $ctx('SI707U'), $alumna))]);
caso('R16', 'Roles', 'RNF-05', 'La estudiante no ve las calificaciones de otros', 'No',
    fn() => [!has_capability('moodle/grade:viewall', $ctx('SI707U'), $alumna), $si(has_capability('moodle/grade:viewall', $ctx('SI707U'), $alumna))]);
caso('R17', 'Roles', 'RF-10', 'La estudiante no ve el curso oculto (PLANTILLA-CEE)', 'No',
    fn() => [!can_access_course($curso('PLANTILLA-CEE'), $alumna), $si(can_access_course($curso('PLANTILLA-CEE'), $alumna))]);
caso('R18', 'Roles', 'RF-10', 'La estudiante no ve cursos ocultos aunque esté matriculada', 'No',
    fn() => [!has_capability('moodle/course:viewhiddencourses', $ctx('SI707U'), $alumna), $si(has_capability('moodle/course:viewhiddencourses', $ctx('SI707U'), $alumna))]);
caso('R19', 'Roles', 'RNF-05', 'Solo el administrador cambia el Área personal de todos', 'No (estudiante)',
    fn() => [!has_capability('moodle/my:manageblocks', context_system::instance(), $alumna), $si(has_capability('moodle/my:manageblocks', context_system::instance(), $alumna))]);
caso('R20', 'Roles', 'RNF-05', 'La estudiante no entra a la administración del sitio', 'No',
    fn() => [!has_capability('moodle/site:config', context_system::instance(), $alumna), $si(has_capability('moodle/site:config', context_system::instance(), $alumna))]);
caso('R21', 'Roles', 'RF-07', 'Página de inicio según el rol', 'admin → administración; coordinadora → gestión de cursos', function() use ($admin, $coord) {
    $a = get_user_preferences('user_home_page_preference', null, $admin);
    $c = get_user_preferences('user_home_page_preference', null, $coord);
    return [$a === '/admin/search.php' && $c === '/course/management.php', "admin → {$a}; coordinadora → {$c}"];
});

// ---------------------------------------------------------------------------
// 3. Funciones del campus (matriz de requisitos)
// ---------------------------------------------------------------------------
$cursosCEE = [$curso('SI707U'), $curso('PLANTILLA-CEE')];
caso('F1', 'Funciones', 'RF-08/09', 'Los cursos del CEE son semanales y tienen fecha de inicio y fin', '2 de 2', function() use ($cursosCEE) {
    $n = count(array_filter($cursosCEE, fn($c) => $c->format === 'weeks' && $c->startdate && $c->enddate > $c->startdate));
    return [$n === count($cursosCEE), "{$n} de " . count($cursosCEE)];
});
caso('F2', 'Funciones', 'RF-20', 'Nota final de cada curso en escala 0–20, aprobación con 11', '2 de 2', function() use ($cursosCEE) {
    $n = 0;
    foreach ($cursosCEE as $c) {
        $t = grade_item::fetch_course_item($c->id);
        $n += ((float) $t->grademax === 20.0 && (float) $t->gradepass === 11.0) ? 1 : 0;
    }
    return [$n === count($cursosCEE), "{$n} de " . count($cursosCEE)];
});
caso('F3', 'Funciones', 'RF-16/20', 'Todas las tareas se califican sobre 20', '100 %', function() use ($DB) {
    $total = $DB->count_records('assign');
    $sobre20 = $DB->count_records('assign', ['grade' => 20]);
    return [$total > 0 && $total === $sobre20, "{$sobre20} de {$total} tareas"];
});
caso('F4', 'Funciones', 'RF-17/RNF-09', 'Límite de 25 MB por archivo en Moodle y PHP', '25 MB', function() use ($CFG) {
    $php = get_max_upload_file_size();
    $ok = (int) $CFG->maxbytes === 25 * 1024 * 1024 && $php >= 25 * 1024 * 1024;
    return [$ok, display_size($CFG->maxbytes) . ' (Moodle) · ' . display_size($php) . ' (PHP)'];
});
caso('F5', 'Funciones', 'RF-27', 'Seguimiento de finalización activo', 'Activo',
    fn() => [(bool) $CFG->enablecompletion, $CFG->enablecompletion ? 'Activo' : 'Inactivo']);
caso('F6', 'Funciones', 'RF-11', 'Curso plantilla del CEE disponible y oculto', 'PLANTILLA-CEE oculto', function() use ($curso) {
    $p = $curso('PLANTILLA-CEE');
    return [!$p->visible, $p->fullname . ($p->visible ? ' (visible)' : ' (oculto)')];
});
caso('F7', 'Funciones', 'RF-14', 'La cohorte matricula a toda la promoción del curso', 'Miembros = matriculados por cohorte', function() use ($DB, $curso) {
    $coh = $DB->get_record('cohort', ['idnumber' => $curso('SI707U')->shortname], '*', MUST_EXIST);
    $miembros = $DB->count_records('cohort_members', ['cohortid' => $coh->id]);
    $matriculados = $DB->count_records_sql("SELECT COUNT(ue.id) FROM {user_enrolments} ue JOIN {enrol} e ON e.id = ue.enrolid
        WHERE e.enrol = 'cohort' AND e.customint1 = ?", [$coh->id]);
    return [$miembros > 0 && $miembros === $matriculados, "{$miembros} miembros, {$matriculados} matriculados"];
});
caso('F8', 'Funciones', 'RF-18', 'Cuestionario con preguntas calificado sobre 20', '5 preguntas, nota máxima 20', function() use ($DB, $curso) {
    $q = $DB->get_record('quiz', ['course' => $curso('SI707U')->id], '*', MUST_EXIST);
    $n = $DB->count_records('quiz_slots', ['quizid' => $q->id]);
    return [$n === 5 && (float) $q->grade === 20.0, "{$n} preguntas, nota máxima " . format_float($q->grade, 0)];
});
caso('F9', 'Funciones', 'RF-22', 'Cada curso tiene foro de avisos', '1 de 1', function() use ($DB, $cursosCEE) {
    $n = 0;
    foreach ($cursosCEE as $c) {
        if ($c->shortname !== 'PLANTILLA-CEE') {
            $n += $DB->record_exists('forum', ['course' => $c->id, 'type' => 'news']) ? 1 : 0;
        }
    }
    return [$n === 1, "{$n} de 1"];
});
caso('F10', 'Funciones', 'RF-23', 'Mensajería entre docente y estudiantes activa', 'Activa con conversaciones', function() use ($DB, $CFG) {
    $n = $DB->count_records('messages');
    return [(bool) $CFG->messaging && $n > 0, ($CFG->messaging ? 'Activa' : 'Inactiva') . ", {$n} mensajes"];
});
caso('F11', 'Funciones', 'RF-26', 'Calendario con clases en vivo y fechas de entrega', 'Eventos de curso y de actividades', function() use ($DB) {
    $curso = $DB->count_records('event', ['eventtype' => 'course']);
    $act = $DB->count_records_select('event', "modulename IS NOT NULL AND modulename <> ''");
    return [$curso > 0 && $act > 0, "{$curso} clases en vivo, {$act} fechas de actividades"];
});
caso('F12', 'Funciones', 'RF-28', 'Registro de actividad e informes de roles', 'Registro activo y 2 informes', function() use ($DB, $CFG) {
    $logs = str_contains($CFG->tool_logstore_enabled_stores ?? get_config('tool_log', 'enabled_stores'), 'logstore_standard');
    $inf = $DB->count_records('reportbuilder_report', ['type' => 0]);
    return [$logs && $inf >= 2, ($logs ? 'Registro activo' : 'Registro inactivo') . ", {$inf} informes personalizados"];
});
caso('F13', 'Funciones', 'RF-04/12', 'Perfil editable y vista «Mis cursos»', 'Sí', function() use ($CFG, $alumna, $si) {
    $ok = has_capability('moodle/user:editownprofile', context_system::instance(), $alumna) && !empty($CFG->enablemycourses);
    return [$ok, $si($ok)];
});
caso('F14', 'Funciones', 'RF-06', 'Carga masiva de usuarios por CSV disponible para el administrador', 'Sí',
    fn() => [has_capability('moodle/site:uploadusers', context_system::instance(), $admin), $si(has_capability('moodle/site:uploadusers', context_system::instance(), $admin))]);
caso('F15', 'Funciones', 'RNF-07', 'Interfaz en español, hora de Lima', 'es · America/Lima',
    fn() => [$CFG->lang === 'es' && $CFG->timezone === 'America/Lima', "{$CFG->lang} · {$CFG->timezone}"]);
caso('F16', 'Funciones', 'RF-30', 'Tema institucional CEE activo', 'cee', fn() => [$CFG->theme === 'cee', $CFG->theme]);
caso('F17', 'Funciones', 'RNF-03', 'Los archivos subidos (moodledata) están fuera de la raíz web', 'Fuera de la raíz web', function() use ($CFG) {
    $dentro = str_starts_with(realpath($CFG->dataroot), realpath($CFG->dirroot));
    return [!$dentro, $dentro ? 'Dentro de la raíz web' : 'Fuera de la raíz web'];
});
caso('F18', 'Funciones', 'RNF-10', 'Solo plugins estándar, más los aprobados (tema, reglas del CEE y asistencia)', '0 adicionales', function() {
    $extra = core_plugin_manager::instance()->get_plugins();
    $n = 0;
    foreach ($extra as $tipo) {
        foreach ($tipo as $p) {
            if (!$p->is_standard() && !in_array($p->component, ['theme_cee', 'local_cee', 'mod_attendance'])) {
                $n++;
            }
        }
    }
    return [$n === 0, "{$n} adicionales (además de theme_cee, local_cee y mod_attendance)"];
});
caso('F19', 'Funciones', 'Asistencia', 'La plantilla tiene una asistencia con una sesión por semana, calificada sobre 20; el estudiante la marca en el horario de clase y quien no marcó queda con falta', '4 sesiones, nota sobre 20, automarcadas',
    function() use ($DB, $curso) {
        $c = $curso('PLANTILLA-CEE');
        $att = $DB->get_record('attendance', ['course' => $c->id], '*', MUST_EXIST);
        $n = $DB->count_records('attendance_sessions', ['attendanceid' => $att->id]);
        $auto = $DB->count_records('attendance_sessions', ['attendanceid' => $att->id, 'studentscanmark' => 1,
            'autoassignstatus' => 1, 'automark' => 2]);
        $estudiante = $DB->get_fieldset_select('attendance_statuses', 'acronym',
            'attendanceid = ? AND deleted = 0 AND studentavailability IS NULL', [$att->id]);
        $falta = $DB->get_field('attendance_statuses', 'acronym', ['attendanceid' => $att->id, 'deleted' => 0, 'setunmarked' => 1]);
        $ok = $n === 4 && (float) $att->grade === 20.0 && $auto === $n && $estudiante === ['P'] && $falta === 'FI';
        return [$ok, "{$n} sesiones, nota sobre " . format_float($att->grade, 0) . ", {$auto} automarcadas, "
            . 'el estudiante marca ' . implode('/', $estudiante) . ", sin marcar = {$falta}"];
    });
caso('F20', 'Funciones', 'Código', 'Código, periodo (AAAA-MM) y horas cronológicas en campos propios; nombre corto CÓDIGO-AAAA-MM', 'SI707U · AAAA-MM · horas',
    function() use ($curso) {
        $c = $curso('SI707U');
        $datos = [];
        foreach (\core_course\customfield\course_handler::create()->get_instance_data($c->id, true) as $d) {
            $datos[$d->get_field()->get('shortname')] = $d->get_value();
        }
        $v = ($datos['cee_codigo'] ?? '') . ' · ' . ($datos['cee_periodo'] ?? '') . ' · ' . ($datos['cee_horas'] ?? '') . ' h';
        $ok = ($datos['cee_codigo'] ?? '') === 'SI707U' && preg_match('/^\d{4}-\d{2}$/', $datos['cee_periodo'] ?? '')
            && $c->shortname === 'SI707U-' . $datos['cee_periodo'] && (int) ($datos['cee_horas'] ?? 0) > 0;
        return [$ok, "{$c->shortname}: {$v}"];
    });
caso('F21', 'Funciones', 'RF-20', 'Nota final: 20 % asistencia y 20 % cada PC (media ponderada; lo demás pesa 0)', '2 de 2 cursos',
    function() use ($cursosCEE) {
        $n = 0;
        $detalle = [];
        foreach ($cursosCEE as $c) {
            $cat = grade_category::fetch_course_category($c->id);
            $pesos = [];
            foreach (grade_item::fetch_all(['courseid' => $c->id, 'itemtype' => 'mod']) ?: [] as $i) {
                $pesos[$i->idnumber ?: $i->itemname] = (float) $i->aggregationcoef;
            }
            $con = array_keys(array_filter($pesos));
            sort($con);
            $ok = (int) $cat->aggregation === GRADE_AGGREGATE_WEIGHTED_MEAN && $con === ['ASIS', 'PC1', 'PC2', 'PC3', 'PC4'];
            $n += $ok ? 1 : 0;
            $detalle[] = $c->shortname . ': ' . implode(', ', $con);
        }
        return [$n === count($cursosCEE), implode('; ', $detalle)];
    });
caso('F22', 'Funciones', 'RF-11', 'La plantilla dura 4 semanas y 20 horas cronológicas, con PC1 a PC4', '4 semanas · 20 h · 4 PC',
    function() use ($DB, $curso) {
        $c = $curso('PLANTILLA-CEE');
        $semanas = (int) $DB->get_field_sql('SELECT MAX(section) FROM {course_sections} WHERE course = ?', [$c->id]);
        $horas = '';
        foreach (\core_course\customfield\course_handler::create()->get_instance_data($c->id, true) as $d) {
            if ($d->get_field()->get('shortname') === 'cee_horas') {
                $horas = $d->get_value();
            }
        }
        $pcs = $DB->count_records('assign', ['course' => $c->id]);
        return [$semanas === 4 && $horas === '20' && $pcs === 4, "{$semanas} semanas · {$horas} h · {$pcs} PC"];
    });

// ---------------------------------------------------------------------------
$aprobados = count(array_filter($casos, fn($c) => $c['resultado'] === 'Aprobado'));
$total = count($casos);
cli_writeln(sprintf("\n%d de %d casos aprobados (%.1f %%)", $aprobados, $total, 100 * $aprobados / $total));
file_put_contents(__DIR__ . '/resultados-pruebas.json', json_encode([
    'fecha' => date('Y-m-d H:i'), 'moodle' => $CFG->release, 'casos' => $casos,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
exit($aprobados === $total ? 0 : 1);
