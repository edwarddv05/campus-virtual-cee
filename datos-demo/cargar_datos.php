<?php
// Configura el campus CEE y carga datos de ejemplo para el MVP local.
// Uso: php datos-demo/cargar_datos.php   (lo ejecuta scripts\instalar.ps1)
//      php datos-demo/cargar_datos.php --solo-configuracion   (servidor: sin datos de ejemplo)
//
// Todo lo que crea es ficticio: personas, cursos, entregas y notas sirven
// solo para mostrar el diseño. Las fechas se calculan desde el día en que se
// ejecuta, para que siempre haya clases en curso, entregas próximas y notas.

define('CLI_SCRIPT', true);

$moodle = getenv('CEE_MOODLE_DIR') ?: __DIR__ . '/../moodle-local/moodle';
require($moodle . '/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->libdir . '/pdflib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/resourcelib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/mod/forum/lib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');

$datos = require(__DIR__ . '/contenido.php');
$clave = 'Campus-2026';

\core\session\manager::set_user(get_admin());

// 1. Configuración del sitio ---------------------------------------------------
cli_heading('Configuración del campus');
$ajustes = [
    'theme' => 'cee',
    'lang' => 'es',
    'timezone' => 'America/Lima',
    'forcetimezone' => 'America/Lima',
    'country' => 'PE',
    'defaultcity' => 'Lima',
    'calendar_startwday' => 1,
    'authloginviaemail' => 0,          // Acceso solo con usuario y contraseña (no con correo).
    'forcelogin' => 1,                 // El campus es privado.
    'rememberusername' => 0,           // Equipos compartidos: no se recuerda el usuario.
    'enablemycourses' => 1,            // RF-12: vista «Mis cursos» en la barra superior.
    'defaulthomepage' => HOMEPAGE_USER, // Página de inicio según el rol (ver cee_paginas_de_inicio).
    'enablecompletion' => 1,           // RF-27: avance de cada estudiante.
    'grade_aggregation' => 11,         // Media simple de las calificaciones.
    'grade_decimalpoints' => 1,
    'grade_displaytype' => 1,          // Valor real (0 a 20).
    'maxbytes' => 25 * 1024 * 1024,    // RNF-09.
    'enablebadges' => 0,
    'enableblogs' => 0,
    'enablenotes' => 0,
    'enableanalytics' => 0,
    'enablesharingtomoodlenet' => 0,
    'enableuserfeedback' => 0,
    'showservicesandsupportcontent' => 0,
    'enableaiplacements' => 0,
    'sitepolicyhandler' => 'tool_policy', // RNF-06: política de privacidad (Ley N.° 29733).
    'frontpage' => '',
    'frontpageloggedin' => '6',        // Lista de cursos en la página principal.
    'navshowmycoursecategories' => 0,
    'debug' => 0,
    'debugdisplay' => 0,
];
foreach ($ajustes as $nombre => $valor) {
    set_config($nombre, $valor);
}
set_config('brandcolor', '#8c1028', 'theme_cee');
set_config('enabled', 0, 'core_competency'); // Competencias: fuera del alcance de la matriz.

// Moodle permite a todo usuario autenticado reorganizar los bloques de su Área
// personal (moodle/my:manageblocks), por eso el estudiante veía «Modo de edición».
// Se retira: el Área personal es igual para todos y solo el administrador la
// define desde Apariencia > Área personal por defecto.
$rolusuario = $DB->get_field('role', 'id', ['shortname' => 'user'], MUST_EXIST);
unassign_capability('moodle/my:manageblocks', $rolusuario);

// Textos del acceso, con la personalización de idioma estándar de Moodle (es_local).
$personalizacion = $CFG->dataroot . '/lang/es_local';
check_dir_exists($personalizacion);
file_put_contents($personalizacion . '/moodle.php', <<<'PHP'
<?php
// Generado por datos-demo/cargar_datos.php. Se edita también desde
// Administración del sitio > Idioma > Personalización de idioma.
defined('MOODLE_INTERNAL') || die();
$string['loginwelcomeback'] = 'Inicia sesión';
$string['loginto'] = 'Ingresa con tu usuario del CEE y tu contraseña.';
$string['enterusername'] = 'Tu usuario';
$string['loginenterpassword'] = 'Tu contraseña';
$string['login'] = 'Ingresar';
PHP);
// El paquete de español dice «lea nuestro {política}»; el nombre de la política es femenino.
file_put_contents($personalizacion . '/tool_policy.php', <<<'PHP'
<?php
// Generado por datos-demo/cargar_datos.php.
defined('MOODLE_INTERNAL') || die();
$string['readpolicy'] = 'Lee la {$a}';
PHP);
get_string_manager()->reset_caches();

$sitio = get_site();
$DB->update_record('course', (object) [
    'id' => SITEID,
    'fullname' => 'Campus Virtual CEE',
    'shortname' => 'CEE Campus',
    'summary' => 'Centro de Especialización Ejecutiva',
]);

// Logotipos del sitio: Moodle los muestra en la barra superior y en el acceso.
$sistema = context_system::instance();
$fs = get_file_storage();
foreach (['logo' => 'logo.png', 'logocompact' => 'isotipo.png'] as $area => $archivo) {
    $fs->delete_area_files($sistema->id, 'core_admin', $area);
    $fs->create_file_from_pathname([
        'contextid' => $sistema->id, 'component' => 'core_admin', 'filearea' => $area,
        'itemid' => 0, 'filepath' => '/', 'filename' => $archivo,
    ], __DIR__ . '/../tema-cee/pix/' . $archivo);
    set_config($area, '/' . $archivo, 'core_admin');
}

$admin = get_admin();
$DB->update_record('user', (object) [
    'id' => $admin->id, 'firstname' => 'Administración', 'lastname' => 'CEE',
    'email' => getenv('CEE_CORREO_ADMIN') ?: 'admin@cee.local', 'city' => 'Lima', 'country' => 'PE', 'lang' => 'es',
]);

$soloconfiguracion = in_array('--solo-configuracion', $argv, true);
if ($soloconfiguracion || $DB->record_exists('user', ['username' => 'mfernandez'])) {
    cee_paginas_de_inicio();
    cee_informes_de_roles();
    cee_completar_configuracion(!$soloconfiguracion);
    theme_reset_all_caches();
    purge_all_caches();
    cli_writeln($soloconfiguracion ? 'Configuración aplicada, sin datos de ejemplo.'
        : 'Los datos de ejemplo ya estaban cargados; solo se actualizó la configuración.');
    exit(0);
}

// Si algo falla, no queda nada a medias.
$transaccion = $DB->start_delegated_transaction();
$gen = new testing_data_generator();
$ahora = time();
$lunes = strtotime('monday this week', $ahora);
$dia = DAYSECS;

/**
 * Número estable entre 0 y $n-1 a partir de un texto, para que los datos
 * se vean variados pero salgan iguales en cada instalación.
 */
function cee_azar(string $semilla, int $n): int {
    return abs(crc32($semilla)) % $n;
}

// 2. Personas y roles -----------------------------------------------------------
cli_heading('Personas');
$usuarios = [];
foreach ($datos['personas'] as $p) {
    $usuarios[$p['usuario']] = $gen->create_user([
        'username' => $p['usuario'],
        'password' => $clave,
        'firstname' => $p['nombre'],
        'lastname' => $p['apellido'],
        'email' => $p['correo'],
        'firstnamephonetic' => '', 'lastnamephonetic' => '', 'middlename' => '', 'alternatename' => '',
        'city' => $p['ciudad'] ?? 'Lima',
        'country' => 'PE',
        'lang' => 'es',
        'timezone' => '99',
        'description' => $p['perfil'] ?? '',
        'institution' => 'Centro de Especialización Ejecutiva',
        'department' => $p['area'] ?? '',
        'lastaccess' => $ahora - cee_azar($p['usuario'], 72) * HOURSECS,
        'lastlogin' => $ahora - cee_azar($p['usuario'], 72) * HOURSECS,
    ]);
    cli_writeln("  {$p['nombre']} {$p['apellido']} <{$p['correo']}>");
}

// 3. Categorías ------------------------------------------------------------------
// La categoría por defecto de Moodle pasa a ser la del CEE.
$raiz = core_course_category::get_default();
$raiz->update(['name' => 'Centro de Especialización Ejecutiva', 'idnumber' => 'CEE']);
$categorias = [];
foreach ($datos['categorias'] as $clavecat => $nombre) {
    $categorias[$clavecat] = $gen->create_category(['name' => $nombre, 'parent' => $raiz->id, 'idnumber' => $clavecat]);
}
// La coordinación académica es Gestor en la categoría del CEE (matriz de requisitos, sección 2).
$gen->role_assign('manager', $usuarios['lramirez']->id, context_coursecat::instance($raiz->id)->id);

// 4. Cursos ----------------------------------------------------------------------
cli_heading('Cursos');
$maria = $usuarios['mfernandez'];
foreach ($datos['cursos'] as $indice => $c) {
    $inicio = $lunes + $c['inicio'] * WEEKSECS;
    $fin = $inicio + count($c['semanas']) * WEEKSECS - $dia;
    // El código identifica al curso (GP) y el periodo a la edición (2026-II): el nombre
    // corto y el número ID son la edición, únicos en Moodle; el código va en su propio campo.
    $edicion = $c['codigo'] . '-' . $c['periodo'];
    $curso = $gen->create_course([
        'fullname' => $c['nombre'],
        'shortname' => $edicion,
        'idnumber' => $edicion,
        'category' => $categorias[$c['categoria']]->id,
        'summary' => $c['resumen'],
        'summaryformat' => FORMAT_HTML,
        'format' => 'weeks',
        'numsections' => count($c['semanas']),
        'startdate' => $inicio,
        'enddate' => $fin,
        'visible' => $c['visible'] ?? 1,
        'newsitems' => 5,
        'enablecompletion' => 1,
        'showcompletionconditions' => 1,
        'lang' => 'es',
    ], ['createsections' => true]);
    cli_writeln("  {$edicion}  {$c['nombre']}");

    // Imagen del curso generada con los colores del CEE.
    $contexto = context_course::instance($curso->id);
    $fs->create_file_from_string([
        'contextid' => $contexto->id, 'component' => 'course', 'filearea' => 'overviewfiles',
        'itemid' => 0, 'filepath' => '/', 'filename' => 'portada.png',
    ], cee_portada($indice));

    // Nota final del curso en escala de 0 a 20 (RF-20).
    $total = grade_item::fetch_course_item($curso->id);
    $total->grademax = 20;
    $total->gradepass = 11;
    $total->update();

    $docente = $usuarios[$c['docente']];
    $gen->enrol_user($docente->id, $curso->id, 'editingteacher');
    $alumnos = [];
    foreach ($c['estudiantes'] as $u) {
        // La matrícula ya está activa aunque el curso empiece más adelante.
        $gen->enrol_user($usuarios[$u]->id, $curso->id, 'student', 'manual', min($inicio, $ahora) - 7 * $dia);
        $alumnos[] = $usuarios[$u];
    }

    \core\session\manager::set_user($docente);

    // Avisos del docente en el foro de avisos (RF-22).
    $avisos = forum_get_course_forum($curso->id, 'news');
    foreach ($c['avisos'] ?? [] as $a) {
        $momento = min($ahora - HOURSECS, $inicio + $a['dia'] * $dia + 9 * HOURSECS);
        $gen->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $curso->id, 'forum' => $avisos->id, 'userid' => $docente->id,
            'name' => $a['asunto'], 'subject' => $a['asunto'], 'message' => $a['mensaje'],
            'messageformat' => FORMAT_HTML, 'timemodified' => $momento, 'timestart' => 0,
            'created' => $momento, 'modified' => $momento, 'mailed' => 1,
        ]);
    }

    // Semanas y sus actividades (RF-09, RF-15, RF-16).
    foreach ($c['semanas'] as $n => $semana) {
        $numero = $n + 1;
        $seccion = $DB->get_record('course_sections', ['course' => $curso->id, 'section' => $numero]);
        course_update_section($curso, $seccion, [
            'name' => "Semana {$numero} · {$semana['tema']}",
            'summary' => $semana['resumen'] ?? '',
            'summaryformat' => FORMAT_HTML,
        ]);
        $iniciosemana = $inicio + $n * WEEKSECS;
        foreach ($semana['items'] as $item) {
            cee_crear_item($gen, $curso, $numero, $item, $iniciosemana, $docente, $alumnos, $maria, $c);
        }
    }

    // Sesiones en vivo en el calendario (RF-26).
    foreach ($c['semanas'] as $n => $semana) {
        $gen->create_event([
            'name' => 'Clase en vivo · ' . $semana['tema'],
            'description' => 'Sesión síncrona de la semana ' . ($n + 1) . '. El enlace se publica en el foro de avisos.',
            'courseid' => $curso->id, 'eventtype' => 'course', 'userid' => $docente->id,
            'timestart' => $inicio + $n * WEEKSECS + $c['clase'][0] * $dia + $c['clase'][1] * HOURSECS,
            'timeduration' => 2 * HOURSECS + 30 * MINSECS,
        ]);
    }

    // Último acceso de cada estudiante, para «Cursos accedidos recientemente».
    foreach ($alumnos as $alumno) {
        if ($inicio < $ahora) {
            $gen->create_user_course_lastaccess($alumno, $curso,
                $ahora - (cee_azar($alumno->username . $curso->shortname, 96) + ($indice * 5)) * HOURSECS);
        }
    }
    \core\session\manager::set_user(get_admin());
}

// 5. Mensajes entre docente y estudiante (RF-23) --------------------------------
cli_heading('Mensajes');
foreach ($datos['mensajes'] as $conversacion) {
    [$a, $b] = $conversacion['entre'];
    // Contactos mutuos: permite mensajes aunque no compartan un curso.
    \core_message\api::add_contact($usuarios[$a]->id, $usuarios[$b]->id);
    $conv = \core_message\api::create_conversation(\core_message\api::MESSAGE_CONVERSATION_TYPE_INDIVIDUAL,
        [$usuarios[$a]->id, $usuarios[$b]->id]);
    $total = count($conversacion['mensajes']);
    foreach ($conversacion['mensajes'] as $i => [$de, $texto, $horasatras]) {
        \core\session\manager::set_user($usuarios[$de]);
        $m = \core_message\api::send_message_to_conversation($usuarios[$de]->id, $conv->id, $texto, FORMAT_PLAIN);
        $DB->set_field('messages', 'timecreated', $ahora - $horasatras * HOURSECS, ['id' => $m->id]);
        // Los mensajes antiguos quedan leídos; el último se queda sin leer.
        if ($i < $total - 1) {
            $otro = $de === $a ? $b : $a;
            \core_message\api::mark_message_as_read($usuarios[$otro]->id, $DB->get_record('messages', ['id' => $m->id]));
        }
    }
    cli_writeln('  ' . $usuarios[$a]->firstname . ' ↔ ' . $usuarios[$b]->firstname);
}
\core\session\manager::set_user(get_admin());

$transaccion->allow_commit();

// Bloques del Área personal: línea de tiempo, calendario y cursos recientes.
require_once($CFG->dirroot . '/my/lib.php');
my_reset_page_for_all_users(MY_PAGE_PRIVATE, 'my-index');

// Los recorridos guiados de Moodle tapan la interfaz durante la demostración.
$DB->set_field('tool_usertours_tours', 'enabled', 0);

cee_paginas_de_inicio();
cee_informes_de_roles();
cee_completar_configuracion(true);
theme_reset_all_caches();
purge_all_caches();
cli_writeln("\nDatos de ejemplo cargados.");

// ---------------------------------------------------------------------------------

/**
 * Requisitos de la matriz que se completan sobre la configuración base:
 * política de privacidad (RNF-06), curso plantilla (RF-11) y, con datos de
 * ejemplo, cohortes (RF-14) y un cuestionario (RF-18). Se puede ejecutar
 * varias veces: no duplica nada.
 */
function cee_completar_configuracion(bool $condatos): void {
    cli_heading('Configuración complementaria');
    cee_seguridad_de_cuentas();
    cee_politica_de_privacidad($condatos);
    cee_codigo_y_periodo();
    cee_curso_plantilla();
    cee_asistencia_semanal('PLANTILLA-CEE');
    if ($condatos) {
        cee_cohorte_diplomado();
        cee_cuestionario();
        cee_asistencia_semanal('GP-2026-II');
    }
}

/**
 * Bloqueo de la cuenta tras 10 intentos fallidos en 30 minutos; se desbloquea sola a los
 * 30 minutos o antes desde su perfil (Administración del sitio → Usuarios). El cambio de
 * contraseña al primer ingreso lo aplica local_cee a toda cuenta creada por la administración.
 */
function cee_seguridad_de_cuentas(): void {
    set_config('lockoutthreshold', 10);
    set_config('lockoutwindow', 30 * MINSECS);
    set_config('lockoutduration', 30 * MINSECS);
    cli_writeln('Bloqueo tras 10 intentos fallidos en 30 minutos.');
}

/**
 * Código del curso y periodo en campos propios, separados del nombre.
 * El nombre corto y el número ID siguen siendo la edición (GP-2026-II) porque
 * Moodle los exige únicos; el código (GP) se repite en cada edición del curso.
 * Se ven en la tarjeta del curso y solo la coordinación y el administrador los editan.
 */
function cee_codigo_y_periodo(): void {
    global $DB;
    $handler = \core_course\customfield\course_handler::create();
    $categoria = $DB->get_record('customfield_category', ['component' => 'core_course', 'area' => 'course',
        'name' => 'Datos del CEE']);
    if (!$categoria) {
        $categoria = (object) ['id' => $handler->create_category('Datos del CEE')];
    }
    $config = ['required' => 0, 'uniquevalues' => 0, 'locked' => 1, 'visibility' => 2, // 2 = todos lo ven.
        'defaultvalue' => '', 'displaysize' => 20, 'maxlength' => 20, 'ispassword' => 0, 'link' => '', 'linktarget' => ''];
    $campos = ['cee_codigo' => ['Código del curso', 'Código fijo del curso en el catálogo del CEE, por ejemplo GP. Se repite en cada edición.'],
        'cee_periodo' => ['Periodo', 'Periodo académico de esta edición, por ejemplo 2026-II.']];
    foreach ($campos as $corto => [$nombre, $ayuda]) {
        if ($DB->record_exists('customfield_field', ['shortname' => $corto, 'categoryid' => $categoria->id])) {
            continue;
        }
        $campo = \core_customfield\field_controller::create(0, (object) ['type' => 'text'],
            \core_customfield\category_controller::create($categoria->id));
        $handler->save_field_configuration($campo, (object) ['name' => $nombre, 'shortname' => $corto,
            'description' => $ayuda, 'descriptionformat' => FORMAT_HTML, 'configdata' => $config]);
    }

    // Completa los cursos con nombre corto «CÓDIGO-AAAA-PERIODO» que aún no los tienen.
    foreach ($DB->get_records_select('course', 'id <> ?', [SITEID], '', 'id, shortname') as $curso) {
        if (!preg_match('/^([A-Z]+)-(\d{4}-[IV]+)$/', $curso->shortname, $m)) {
            continue;
        }
        $actual = [];
        foreach ($handler->get_instance_data($curso->id, true) as $dato) {
            $actual[$dato->get_field()->get('shortname')] = $dato->get_value();
        }
        if (($actual['cee_codigo'] ?? '') === '' || ($actual['cee_periodo'] ?? '') === '') {
            $handler->instance_form_save((object) ['id' => $curso->id,
                'customfield_cee_codigo' => $m[1], 'customfield_cee_periodo' => $m[2]]);
        }
    }
    cli_writeln('  Campos «Código del curso» y «Periodo» listos');
}

/**
 * Asistencia (mod_attendance): una actividad «Asistencia» en cada semana con la
 * sesión de la clase en vivo. Va sin nota para no alterar la escala de 0 a 20; el
 * porcentaje se ve en el informe de asistencia. En la plantilla las sesiones caen
 * en martes 7:00 p. m. y, al copiar el curso, Moodle las mueve a la nueva fecha de inicio.
 * En el curso de ejemplo se toma la asistencia de las semanas ya dictadas.
 */
function cee_asistencia_semanal(string $shortname): void {
    global $DB, $CFG;
    if (!file_exists($CFG->dirroot . '/mod/attendance/version.php')) {
        cli_writeln('  mod_attendance no está instalado: se omite la asistencia');
        return;
    }
    require_once($CFG->dirroot . '/mod/attendance/locallib.php');
    $curso = $DB->get_record('course', ['shortname' => $shortname]);
    if (!$curso || $DB->record_exists('attendance', ['course' => $curso->id])) {
        return;
    }
    $gen = new testing_data_generator();
    $semanas = (int) $DB->get_field_sql('SELECT MAX(section) FROM {course_sections} WHERE course = ?', [$curso->id]);
    $ahora = time();
    $alumnos = get_role_users($DB->get_field('role', 'id', ['shortname' => 'student']), context_course::instance($curso->id),
        false, 'u.id, u.username');
    $docente = get_admin();
    foreach (get_role_users($DB->get_field('role', 'id', ['shortname' => 'editingteacher']),
            context_course::instance($curso->id)) as $profesor) {
        $docente = $profesor;
        break;
    }
    for ($n = 1; $n <= $semanas; $n++) {
        $cm = $gen->create_module('attendance', ['course' => $curso->id, 'section' => $n,
            'name' => "Asistencia · Semana {$n}", 'grade' => 0,
            'intro' => '<p>Registro de asistencia a la clase en vivo de la semana. Lo toma el docente.</p>',
            'introformat' => FORMAT_HTML]);
        $att = new mod_attendance_structure($DB->get_record('attendance', ['id' => $cm->id]),
            get_coursemodule_from_instance('attendance', $cm->id), $curso, context_module::instance($cm->cmid));
        // Martes de la semana n, 7:00 p. m., 2 h 30 min (horario de las clases en vivo).
        $fecha = $curso->startdate + ($n - 1) * WEEKSECS + DAYSECS + 19 * HOURSECS;
        $sesion = $att->add_session((object) ['sessdate' => $fecha, 'duration' => 2 * HOURSECS + 30 * MINSECS,
            'groupid' => 0, 'description' => "Clase en vivo · Semana {$n}", 'descriptionformat' => FORMAT_HTML,
            'descriptionitemid' => 0, 'timemodified' => $ahora, 'calendarevent' => 0, 'statusset' => 0, 'absenteereport' => 1]);

        // Curso de ejemplo: asistencia ya tomada en las clases pasadas.
        if ($shortname === 'PLANTILLA-CEE' || $fecha + 3 * HOURSECS > $ahora || !$alumnos) {
            continue;
        }
        $estados = [];
        foreach (attendance_get_statuses($cm->id) as $estado) {
            $estados[$estado->acronym] = $estado->id;
        }
        $conjunto = implode(',', $estados);
        foreach ($alumnos as $alumno) {
            // Casi todos presentes; algunas faltas y tardanzas estables por persona y semana.
            $r = cee_azar($alumno->username . $shortname . $n, 20);
            $acronimo = $r < 15 ? 'P' : ($r < 17 ? 'R' : ($r < 19 ? 'FI' : 'FJ'));
            $DB->insert_record('attendance_log', ['sessionid' => $sesion, 'studentid' => $alumno->id,
                'statusid' => $estados[$acronimo] ?? reset($estados), 'statusset' => $conjunto,
                'timetaken' => $fecha + 3 * HOURSECS, 'takenby' => $docente->id, 'remarks' => '']);
        }
        $DB->update_record('attendance_sessions', ['id' => $sesion, 'lasttaken' => $fecha + 3 * HOURSECS,
            'lasttakenby' => $docente->id]);
    }
    cli_writeln("  Asistencia semanal en {$shortname} ({$semanas} semanas)");
}

/**
 * RNF-06: política de privacidad conforme a la Ley N.° 29733, que cada
 * persona acepta al entrar por primera vez (gestor de políticas de Moodle).
 */
function cee_politica_de_privacidad(bool $condatos): void {
    global $DB;
    $nombre = 'Política de privacidad y protección de datos personales';
    if (!$DB->record_exists('tool_policy_versions', ['name' => $nombre])) {
        $contenido = <<<'HTML'
<p>El <strong>Centro de Especialización Ejecutiva (CEE)</strong> trata los datos personales de quienes usan el Campus Virtual conforme a la Ley N.° 29733, Ley de Protección de Datos Personales, y su reglamento (D.S. N.° 016-2024-JUS).</p>
<h4>1. Datos que se tratan</h4>
<p>Nombres y apellidos, correo electrónico, usuario del campus, cursos en los que participa, entregas, calificaciones, mensajes, publicaciones en foros y registros de acceso (fecha, hora y dirección IP).</p>
<h4>2. Finalidad</h4>
<p>Gestionar la matrícula, el dictado de los cursos, la evaluación y la comunicación académica entre docentes, estudiantes y la coordinación del CEE. Los datos no se usan con fines comerciales ni se ceden a terceros, salvo obligación legal.</p>
<h4>3. Acceso a los datos</h4>
<p>Cada estudiante ve solo sus cursos y sus calificaciones. Los docentes ven los datos de los estudiantes de sus cursos; la coordinación académica, los de los cursos del CEE; y el administrador del campus, todos, solo para fines de soporte y seguridad.</p>
<h4>4. Conservación y seguridad</h4>
<p>El campus funciona en un servidor del CEE con acceso cifrado (HTTPS), respaldos diarios y acceso restringido a la base de datos. Los datos se conservan mientras dure la relación académica y el plazo que exija la normativa de la universidad.</p>
<h4>5. Derechos</h4>
<p>Puede ejercer sus derechos de acceso, rectificación, cancelación y oposición escribiendo a la coordinación del CEE. Si no recibe respuesta, puede acudir a la Autoridad Nacional de Protección de Datos Personales.</p>
<p><em>Texto base preparado por el equipo del proyecto; debe validarlo el área legal de la UNI antes de su publicación definitiva.</em></p>
HTML;
        $sistema = context_system::instance();
        $version = \tool_policy\api::form_policydoc_add((object) [
            'name' => $nombre,
            'type' => \tool_policy\policy_version::TYPE_PRIVACY,
            'audience' => \tool_policy\policy_version::AUDIENCE_LOGGEDIN,
            'revision' => '1.0',
            'summary_editor' => ['text' => '<p>Cómo el CEE trata tus datos personales en el Campus Virtual (Ley N.° 29733).</p>',
                'format' => FORMAT_HTML, 'itemid' => 0],
            'content_editor' => ['text' => $contenido, 'format' => FORMAT_HTML, 'itemid' => 0],
            'agreementstyle' => \tool_policy\policy_version::AGREEMENTSTYLE_CONSENTPAGE,
            'optional' => \tool_policy\policy_version::AGREEMENT_COMPULSORY,
        ]);
        \tool_policy\api::make_current($version->get('id'));
        cli_writeln('  Política de privacidad publicada');
    }
    set_config('sitepolicyhandler', 'tool_policy');

    // En la demostración las cuentas ficticias de contenido.php (y admin) ya la
    // aceptaron, para que el recorrido de cada rol no empiece con el aviso. Nunca se
    // acepta en nombre de otras cuentas: quien se cree a mano debe aceptarla él mismo.
    if ($condatos) {
        global $datos;
        $vigente = $DB->get_field_sql('SELECT p.currentversionid FROM {tool_policy} p
            JOIN {tool_policy_versions} v ON v.id = p.currentversionid WHERE v.name = ?', [$nombre]);
        $demo = array_merge(['admin'], array_column($datos['personas'], 'usuario'));
        [$en, $params] = $DB->get_in_or_equal($demo);
        $usuarios = $DB->get_records_select('user', "deleted = 0 AND username $en AND id NOT IN
            (SELECT userid FROM {tool_policy_acceptances} WHERE policyversionid = ?)", array_merge($params, [$vigente]), '', 'id');
        foreach ($usuarios as $u) {
            $DB->insert_record('tool_policy_acceptances', (object) [
                'policyversionid' => $vigente, 'userid' => $u->id, 'status' => 1, 'lang' => 'es',
                'usermodified' => $u->id, 'timecreated' => time(), 'timemodified' => time(), 'note' => null,
            ]);
            $DB->set_field('user', 'policyagreed', 1, ['id' => $u->id]);
        }
    }
}

/**
 * RF-11: curso base del CEE, oculto, que la coordinación copia para abrir un
 * curso nuevo (Gestión de cursos > Copiar curso).
 */
function cee_curso_plantilla(): void {
    global $DB;
    if ($DB->record_exists('course', ['shortname' => 'PLANTILLA-CEE'])) {
        return;
    }
    $gen = new testing_data_generator();
    $semanas = 8;
    $curso = $gen->create_course([
        'fullname' => 'Plantilla de curso CEE',
        'shortname' => 'PLANTILLA-CEE',
        // Sin número ID: «Copiar curso» lo propone igual en la copia y Moodle no admite repetidos.
        'idnumber' => '',
        'category' => core_course_category::get_default()->id,
        'summary' => '<p>Curso base del CEE. No se dicta: se copia desde Gestión de cursos &gt; Copiar curso '
            . 'y en la copia se cambian el nombre, las fechas y el docente.</p>',
        'summaryformat' => FORMAT_HTML,
        'format' => 'weeks',
        'numsections' => $semanas,
        'startdate' => strtotime('monday next week'),
        'enddate' => strtotime('monday next week') + $semanas * WEEKSECS - DAYSECS,
        'visible' => 0,
        'newsitems' => 5,
        'enablecompletion' => 1,
        'showcompletionconditions' => 1,
        'lang' => 'es',
    ], ['createsections' => true]);

    $total = grade_item::fetch_course_item($curso->id);
    $total->grademax = 20;
    $total->gradepass = 11;
    $total->update();

    $gen->create_module('page', ['course' => $curso->id, 'section' => 0, 'name' => 'Sílabo del curso',
        'content' => '<h3>Sílabo</h3><p><strong>Docente:</strong> (nombre)</p><p><strong>Objetivo:</strong> (qué logrará el participante)</p>'
            . '<p><strong>Evaluación:</strong> escala de 0 a 20; se aprueba con 11.</p><p><strong>Horario de clases en vivo:</strong> (día y hora)</p>',
        'contentformat' => FORMAT_HTML, 'printintro' => 0, 'completion' => COMPLETION_TRACKING_MANUAL]);
    for ($n = 1; $n <= $semanas; $n++) {
        $seccion = $DB->get_record('course_sections', ['course' => $curso->id, 'section' => $n]);
        course_update_section($curso, $seccion, [
            'name' => "Semana {$n} · (tema de la semana)",
            'summary' => '<p>Objetivo de la semana, materiales y actividad.</p>',
            'summaryformat' => FORMAT_HTML,
        ]);
    }
    $gen->create_module('assign', ['course' => $curso->id, 'section' => 1, 'name' => 'Tarea de la semana 1',
        'intro' => '<p>Instrucciones de la tarea. Se entrega como texto o archivo (máximo 25 MB).</p>',
        'introformat' => FORMAT_HTML, 'grade' => 20, 'gradepass' => 11, 'submissiondrafts' => 0,
        'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_file_enabled' => 1,
        'assignsubmission_file_maxfiles' => 3, 'assignsubmission_file_maxsizebytes' => 25 * 1024 * 1024,
        'assignfeedback_comments_enabled' => 1, 'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1]);
    cli_writeln('  Curso plantilla PLANTILLA-CEE creado (oculto)');
}

/**
 * RF-14: la promoción del diplomado se matricula como grupo con una cohorte
 * sincronizada, en lugar de estudiante por estudiante.
 */
function cee_cohorte_diplomado(): void {
    global $DB, $CFG;
    require_once($CFG->dirroot . '/cohort/lib.php');
    $curso = $DB->get_record('course', ['shortname' => 'DGP-2026-II']);
    if (!$curso || $DB->record_exists('cohort', ['idnumber' => 'DGP-2026-II'])) {
        return;
    }
    $categoria = context_coursecat::instance(core_course_category::get_default()->id);
    $cohorte = (object) ['contextid' => $categoria->id, 'name' => 'Promoción Diplomado en Gestión Pública 2026-II',
        'idnumber' => 'DGP-2026-II', 'description' => 'Participantes de la promoción 2026-II del diplomado.',
        'descriptionformat' => FORMAT_HTML, 'visible' => 1, 'component' => ''];
    $cohorte->id = cohort_add_cohort($cohorte);

    $manual = enrol_get_plugin('manual');
    $instanciamanual = $DB->get_record('enrol', ['courseid' => $curso->id, 'enrol' => 'manual']);
    $alumnos = get_role_users($DB->get_field('role', 'id', ['shortname' => 'student']), context_course::instance($curso->id));
    foreach ($alumnos as $a) {
        cohort_add_member($cohorte->id, $a->id);
    }
    $plugin = enrol_get_plugin('cohort');
    $plugin->add_instance($curso, ['customint1' => $cohorte->id, 'roleid' => $DB->get_field('role', 'id', ['shortname' => 'student'])]);
    require_once($CFG->dirroot . '/enrol/cohort/locallib.php');
    enrol_cohort_sync(new null_progress_trace(), $curso->id);
    // La matrícula queda solo por cohorte: se retira la manual de esas personas.
    foreach ($alumnos as $a) {
        $manual->unenrol_user($instanciamanual, $a->id);
    }
    enrol_cohort_sync(new null_progress_trace(), $curso->id);
    cli_writeln('  Cohorte DGP-2026-II con ' . count($alumnos) . ' participantes, sincronizada con el diplomado');
}

/**
 * RF-18: cuestionario de autoevaluación en el curso de PMBOK.
 */
function cee_cuestionario(): void {
    global $DB, $CFG;
    require_once($CFG->dirroot . '/mod/quiz/locallib.php');
    $curso = $DB->get_record('course', ['shortname' => 'GP-2026-II']);
    if (!$curso || $DB->record_exists('quiz', ['course' => $curso->id])) {
        return;
    }
    $gen = new testing_data_generator();
    // Abierto desde hace dos días y con una semana de plazo, se instale el día que se instale.
    $abre = strtotime('today') - 2 * DAYSECS;
    $cierra = strtotime('today') + 7 * DAYSECS + 23 * HOURSECS + 59 * MINSECS;
    $quiz = $gen->create_module('quiz', [
        'course' => $curso->id, 'section' => 5, 'name' => 'Autoevaluación · Principios y dominios de desempeño',
        'intro' => '<p>Cinco preguntas para repasar la semana. Tienes 2 intentos; se toma la nota más alta.</p>',
        'introformat' => FORMAT_HTML, 'showdescription' => 1,
        'timeopen' => $abre, 'timeclose' => $cierra,
        'timelimit' => 20 * MINSECS, 'attempts' => 2, 'grademethod' => QUIZ_GRADEHIGHEST,
        'grade' => 20, 'sumgrades' => 5, 'preferredbehaviour' => 'deferredfeedback',
        'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionusegrade' => 1,
    ]);
    $item = grade_item::fetch(['itemtype' => 'mod', 'itemmodule' => 'quiz', 'iteminstance' => $quiz->id, 'courseid' => $curso->id]);
    $item->gradepass = 11;
    $item->update();

    $contexto = context_module::instance($quiz->cmid);
    $categoria = question_get_default_category($contexto->id, true);
    $qtype = question_bank::get_qtype('multichoice');
    $html = fn(string $t) => ['text' => $t, 'format' => FORMAT_HTML];
    $preguntas = [
        ['¿Qué enfoque propone el PMBOK 7 frente a ediciones anteriores?',
            ['Principios y dominios de desempeño', 'Cinco grupos de procesos obligatorios', 'Solo metodologías ágiles', 'Un único ciclo de vida predictivo']],
        ['¿Cuántos dominios de desempeño define el PMBOK 7?',
            ['Ocho', 'Cinco', 'Diez', 'Doce']],
        ['¿Qué dominio trata la relación con quienes influyen o son afectados por el proyecto?',
            ['Interesados', 'Medición', 'Planificación', 'Incertidumbre']],
        ['Según el principio de «valor», el éxito del proyecto se mide sobre todo por…',
            ['los resultados que entrega a la organización', 'cumplir el cronograma inicial', 'el número de entregables', 'el presupuesto ejecutado']],
        ['¿Qué artefacto registra los riesgos identificados y sus respuestas?',
            ['Registro de riesgos', 'Acta de constitución', 'Estructura de desglose del trabajo', 'Diagrama de Gantt']],
    ];
    foreach ($preguntas as $i => [$texto, $opciones]) {
        $q = $qtype->save_question((object) ['category' => $categoria->id, 'qtype' => 'multichoice'], (object) [
            'category' => "{$categoria->id},{$contexto->id}",
            'name' => 'Pregunta ' . ($i + 1),
            'questiontext' => $html("<p>{$texto}</p>"),
            'generalfeedback' => $html('<p>Respuesta correcta: ' . $opciones[0] . '.</p>'),
            'defaultmark' => 1, 'penalty' => 0, 'status' => \core_question\local\bank\question_version_status::QUESTION_STATUS_READY,
            'single' => 1, 'shuffleanswers' => 1, 'answernumbering' => 'abc', 'showstandardinstruction' => 0,
            'correctfeedback' => $html('¡Correcto!'), 'partiallycorrectfeedback' => $html(''),
            'incorrectfeedback' => $html('Revisa el material de la semana.'), 'shownumcorrect' => 0,
            'noanswers' => 4,
            'answer' => array_map(fn($o) => ['text' => $o, 'format' => FORMAT_PLAIN], $opciones),
            'fraction' => ['1.0', '0.0', '0.0', '0.0'],
            'feedback' => array_fill(0, 4, $html('')),
        ]);
        quiz_add_quiz_question($q->id, $DB->get_record('quiz', ['id' => $quiz->id]));
    }
    \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
    cli_writeln('  Cuestionario de 5 preguntas en GP-2026-II (semana 5)');
}

/**
 * Informes personalizados con el rol de cada persona. La lista de usuarios de
 * Moodle no tiene columna de rol porque el rol se asigna por contexto (un curso
 * o una categoría), no a la persona. Quedan en Informes > Informes personalizados.
 */
function cee_informes_de_roles(): void {
    global $DB;
    $informes = [
        'Usuarios y roles en los cursos' => [
            'fuente' => \core_course\reportbuilder\datasource\participants::class,
            'columnas' => ['user:fullnamewithpicturelink', 'user:email', 'role:name', 'course:coursefullnamewithlink'],
            'filtros' => ['role:name', 'course:courseselector', 'user:fullname'],
            // Solo matrículas con una persona (no los métodos de matrícula vacíos).
            'condicion' => ['user:email', ['user:email_operator' => \core_reportbuilder\local\filters\text::IS_NOT_EMPTY]],
        ],
        'Roles en las categorías' => [
            'fuente' => \core_course\reportbuilder\datasource\categories::class,
            'columnas' => ['user:fullnamewithpicturelink', 'user:email', 'role:name', 'course_category:namewithlink'],
            'filtros' => ['role:name', 'course_category:name'],
            'condicion' => ['user:email', ['user:email_operator' => \core_reportbuilder\local\filters\text::IS_NOT_EMPTY]],
        ],
    ];
    $titulos = [
        'user:fullnamewithpicturelink' => 'Persona',
        'user:email' => 'Correo',
        'role:name' => 'Rol',
        'course:coursefullnamewithlink' => 'Curso',
        'course_category:namewithlink' => 'Categoría',
    ];
    foreach ($informes as $nombre => $def) {
        foreach ($DB->get_records('reportbuilder_report', ['name' => $nombre, 'type' => 0]) as $viejo) {
            \core_reportbuilder\local\helpers\report::delete_report($viejo->id);
        }
        $informe = \core_reportbuilder\local\helpers\report::create_report(
            (object) ['name' => $nombre, 'source' => $def['fuente']], false);
        $id = $informe->get('id');
        foreach ($def['columnas'] as $i => $columna) {
            $col = \core_reportbuilder\local\helpers\report::add_report_column($id, $columna);
            $col->set('heading', $titulos[$columna])->update();
            if ($i === 0) {
                \core_reportbuilder\local\helpers\report::toggle_report_column_sorting($id, $col->get('id'), true);
            }
        }
        foreach ($def['filtros'] as $filtro) {
            \core_reportbuilder\local\helpers\report::add_report_filter($id, $filtro);
        }
        if (!empty($def['condicion'])) {
            [$campo, $valores] = $def['condicion'];
            \core_reportbuilder\local\helpers\report::add_report_condition($id, $campo);
            \core_reportbuilder\manager::get_report_from_persistent($informe)->set_condition_values($valores);
        }
    }
}

/**
 * Página de inicio de cada rol. Estudiantes y docentes usan el Área personal
 * (valor por defecto); quien no lleva cursos entra directo a su trabajo.
 */
function cee_paginas_de_inicio(): void {
    global $DB;
    set_user_preference('user_home_page_preference', '/admin/search.php', get_admin());
    if ($coordinadora = $DB->get_record('user', ['username' => 'lramirez'])) {
        set_user_preference('user_home_page_preference', '/course/management.php', $coordinadora);
    }
}

/**
 * Crea un recurso o actividad en una semana del curso.
 */
function cee_crear_item($gen, $curso, int $seccion, array $item, int $iniciosemana,
        $docente, array $alumnos, $maria, array $c): void {
    global $DB, $USER;
    $comun = ['course' => $curso->id, 'section' => $seccion, 'name' => $item['nombre'],
        'intro' => $item['descripcion'] ?? '', 'introformat' => FORMAT_HTML, 'showdescription' => !empty($item['descripcion'])];

    switch ($item['tipo']) {
        case 'archivo':
            $borrador = file_get_unused_draft_itemid();
            get_file_storage()->create_file_from_string([
                'component' => 'user', 'filearea' => 'draft', 'contextid' => context_user::instance($USER->id)->id,
                'itemid' => $borrador, 'filepath' => '/', 'filename' => $item['archivo'],
            ], cee_pdf($item['nombre'], $c['nombre'], $item['puntos'] ?? []));
            $cm = $gen->create_module('resource', $comun + [
                'files' => $borrador, 'display' => RESOURCELIB_DISPLAY_OPEN,
                'showsize' => 1, 'showtype' => 1, 'completion' => COMPLETION_TRACKING_MANUAL,
            ]);
            break;
        case 'url':
            $cm = $gen->create_module('url', $comun + [
                'externalurl' => $item['url'], 'display' => RESOURCELIB_DISPLAY_NEW,
                'completion' => COMPLETION_TRACKING_MANUAL,
            ]);
            break;
        case 'pagina':
            $cm = $gen->create_module('page', $comun + [
                'content' => $item['contenido'], 'contentformat' => FORMAT_HTML,
                'completion' => COMPLETION_TRACKING_MANUAL, 'printintro' => 0,
            ]);
            break;
        case 'foro':
            $cm = $gen->create_module('forum', $comun + ['type' => 'general']);
            $forogen = $gen->get_plugin_generator('mod_forum');
            foreach ($item['debates'] ?? [] as $d) {
                $momento = min(time() - HOURSECS, $iniciosemana + $d['dia'] * DAYSECS + 15 * HOURSECS);
                $autor = $GLOBALS['usuarios'][$d['autor']];
                $discusion = $forogen->create_discussion([
                    'course' => $curso->id, 'forum' => $cm->id, 'userid' => $autor->id,
                    'name' => $d['asunto'], 'subject' => $d['asunto'], 'message' => "<p>{$d['mensaje']}</p>",
                    'messageformat' => FORMAT_HTML, 'timemodified' => $momento, 'created' => $momento, 'modified' => $momento,
                ]);
                foreach ($d['respuestas'] ?? [] as $i => [$quien, $texto]) {
                    $cuando = $momento + ($i + 1) * 5 * HOURSECS;
                    $forogen->create_post([
                        'discussion' => $discusion->id, 'parent' => $discusion->firstpost,
                        'userid' => $GLOBALS['usuarios'][$quien]->id, 'subject' => 'Re: ' . $d['asunto'],
                        'message' => "<p>{$texto}</p>", 'messageformat' => FORMAT_HTML,
                        'created' => $cuando, 'modified' => $cuando,
                    ]);
                }
            }
            break;
        case 'tarea':
            $vence = $iniciosemana + $item['dia'] * DAYSECS + 23 * HOURSECS + 59 * MINSECS;
            $cm = $gen->create_module('assign', $comun + [
                'duedate' => $vence,
                'allowsubmissionsfromdate' => $iniciosemana,
                'gradingduedate' => $vence + 7 * DAYSECS,
                'grade' => 20,
                'gradepass' => 11,
                'submissiondrafts' => 0,
                'assignsubmission_onlinetext_enabled' => 1,
                'assignsubmission_file_enabled' => 1,
                'assignsubmission_file_maxfiles' => 3,
                'assignsubmission_file_maxsizebytes' => 25 * 1024 * 1024,
                'assignfeedback_comments_enabled' => 1,
                'completion' => COMPLETION_TRACKING_AUTOMATIC,
                'completionsubmit' => 1,
            ]);
            cee_entregas($gen, $cm, $vence, $docente, $alumnos, $maria, $item);
            break;
        default:
            throw new coding_exception('Tipo desconocido: ' . $item['tipo']);
    }

    // María marca como vistos los materiales de las semanas ya pasadas.
    if ($item['tipo'] !== 'tarea' && $item['tipo'] !== 'foro' && in_array($maria, $alumnos)
            && $iniciosemana + 3 * DAYSECS < time()) {
        $info = new completion_info($curso);
        $cminfo = get_fast_modinfo($curso)->get_cm($cm->cmid);
        $info->update_state($cminfo, COMPLETION_COMPLETE, $maria->id, true);
    }
}

/**
 * Simula entregas y calificaciones de una tarea según su fecha de entrega.
 */
function cee_entregas($gen, $cm, int $vence, $docente, array $alumnos, $maria, array $item): void {
    global $DB, $datos;
    $ahora = time();
    $asignacion = $gen->get_plugin_generator('mod_assign');
    [$curso, $cminfo] = get_course_and_cm_from_cmid($cm->cmid, 'assign');
    $assign = new assign(context_module::instance($cm->cmid), $cminfo, $curso);

    foreach ($alumnos as $alumno) {
        $semilla = $alumno->username . $cm->name;
        $esmaria = $alumno->id == $maria->id;
        if ($vence < $ahora) {
            $entrega = $esmaria || cee_azar($semilla, 100) < 88;
        } else {
            // Antes del plazo solo han entregado algunos; María aún no.
            $entrega = !$esmaria && cee_azar($semilla, 100) < 30 && $vence - $ahora < 6 * DAYSECS;
        }
        if (!$entrega) {
            continue;
        }
        $asignacion->create_submission([
            'userid' => $alumno->id, 'cmid' => $cm->cmid, 'status' => ASSIGN_SUBMISSION_STATUS_SUBMITTED,
            'onlinetext' => '<p>' . $datos['entregas'][cee_azar($semilla, count($datos['entregas']))] . '</p>',
        ]);
        $momento = min($ahora - HOURSECS, $vence - (cee_azar($semilla . 'h', 60) + 2) * HOURSECS);
        $DB->execute('UPDATE {assign_submission} SET timecreated = ?, timemodified = ?, timestarted = ?
                       WHERE assignment = ? AND userid = ?', [$momento, $momento, $momento, $cm->id, $alumno->id]);

        // Se califica lo que venció hace más de dos días (RF-19).
        if ($vence < $ahora - 2 * DAYSECS && ($esmaria || cee_azar($semilla . 'n', 100) < 92)) {
            $nota = $esmaria ? ($item['nota_maria'] ?? 16) : [9, 11, 12, 13, 14, 14, 15, 15, 16, 16, 17, 17, 18, 19][cee_azar($semilla . 'g', 14)];
            $comentario = $esmaria && !empty($item['comentario_maria'])
                ? $item['comentario_maria']
                : $datos['retroalimentacion'][min(3, max(0, intdiv($nota - 9, 3)))];
            \core\session\manager::set_user($docente);
            $assign->save_grade($alumno->id, (object) [
                'grade' => $nota, 'attemptnumber' => -1, 'applytoall' => 0, 'addattempt' => 0,
                'workflowstate' => '', 'sendstudentnotifications' => 0,
                'assignfeedbackcomments_editor' => ['text' => "<p>{$comentario}</p>", 'format' => FORMAT_HTML],
            ]);
            $calificado = min($ahora - HOURSECS, $vence + (cee_azar($semilla . 'c', 3) + 1) * DAYSECS);
            $DB->execute('UPDATE {assign_grades} SET timemodified = ? WHERE assignment = ? AND userid = ?',
                [$calificado, $cm->id, $alumno->id]);
        }
    }
    \core\session\manager::set_user($docente);
}

/**
 * Genera un PDF breve para un material del curso.
 */
function cee_pdf(string $titulo, string $curso, array $puntos): string {
    $pdf = new pdf();
    $pdf->SetCreator('Campus Virtual CEE');
    $pdf->SetTitle($titulo);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(22, 24, 22);
    $pdf->AddPage();
    $lista = implode('', array_map(fn($p) => '<li>' . s($p) . '</li>', $puntos));
    $pdf->writeHTML('
        <p style="color:#8c1028;font-size:9pt;font-weight:bold;">CENTRO DE ESPECIALIZACIÓN EJECUTIVA</p>
        <p style="color:#686570;font-size:10pt;">' . s($curso) . '</p>
        <h1 style="color:#29272c;font-size:20pt;">' . s($titulo) . '</h1>
        <hr style="color:#8c1028;">
        <p style="font-size:11pt;color:#29272c;">Contenido de la sesión:</p>
        <ul style="font-size:11pt;color:#29272c;line-height:1.6;">' . $lista . '</ul>
        <p style="font-size:9pt;color:#686570;">Material de ejemplo generado para la demostración del campus virtual.</p>');
    return $pdf->Output('', 'S');
}

/**
 * Portada del curso inspirada en el isotipo del CEE: semicírculo partido en
 * negro y carmesí con dos franjas grises. Cada curso usa otra composición.
 */
function cee_portada(int $variante): string {
    $ancho = 1200;
    $alto = 600;
    $img = imagecreatetruecolor($ancho, $alto);
    imageantialias($img, true);
    $paletas = [
        ['f4eef0', '8c1028', '29272c', 'c9c6cc'],
        ['29272c', '8c1028', '4a464f', '6f6b75'],
        ['8c1028', '29272c', 'b3324d', 'd98a99'],
        ['eceaee', '29272c', '8c1028', 'b8b4bc'],
        ['5c0a1b', '8c1028', '29272c', 'a8506a'],
        ['f6f7f9', '686570', '8c1028', 'd5d2d8'],
    ];
    $p = array_map(fn($h) => imagecolorallocate($img, hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))),
        $paletas[$variante % count($paletas)]);
    [$fondo, $superior, $inferior, $franja] = $p;
    imagefilledrectangle($img, 0, 0, $ancho, $alto, $fondo);

    $r = [330, 390, 300, 360, 420, 340][$variante % 6];
    $cx = [420, 360, 520, 300, 460, 400][$variante % 6];
    $cy = $alto / 2 + [0, 40, -30, 20, -10, 30][$variante % 6];
    $grosor = $r * 0.42;
    // Franjas grises (los brazos de la «C»).
    imagefilledpolygon($img, [$cx, $cy - $r, $cx + 760, $cy - $r, $cx + 660, $cy - $r + $grosor, $cx, $cy - $r + $grosor], $franja);
    imagefilledpolygon($img, [$cx, $cy + $r - $grosor, $cx + 660, $cy + $r - $grosor, $cx + 760, $cy + $r, $cx, $cy + $r], $franja);
    // Semicírculo partido en diagonal.
    imagefilledarc($img, $cx, $cy, 2 * $r, 2 * $r, 180, 270, $superior, IMG_ARC_PIE);
    imagefilledarc($img, $cx, $cy, 2 * $r, 2 * $r, 90, 180, $inferior, IMG_ARC_PIE);
    imagefilledpolygon($img, [$cx - $r, $cy, $cx, $cy, $cx + $r * 0.55, $cy - $r, $cx, $cy - $r], $superior);
    imagefilledpolygon($img, [$cx - $r, $cy, $cx, $cy, $cx + $r * 0.55, $cy + $r, $cx, $cy + $r], $inferior);
    // Hueco interior en forma de «<».
    imagefilledpolygon($img, [$cx - $r * 0.72, $cy, $cx + $r * 0.18, $cy - $r + $grosor, $cx + 900, $cy - $r + $grosor,
        $cx + 900, $cy + $r - $grosor, $cx + $r * 0.18, $cy + $r - $grosor], $fondo);

    ob_start();
    imagepng($img, null, 9);
    imagedestroy($img);
    return ob_get_clean();
}
