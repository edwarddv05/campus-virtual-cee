<?php
// Configura el campus CEE y carga datos de ejemplo para el MVP local.
// Uso: php datos-demo/cargar_datos.php   (lo ejecuta scripts\instalar.ps1)
//      php datos-demo/cargar_datos.php --solo-configuracion   (servidor: sin datos de ejemplo)
//
// Las personas, entregas y notas son ficticias. El curso de ejemplo usa el
// material real de datos-demo/material/ (no se versiona; si falta, cada material
// queda como un PDF de aviso). Las fechas se calculan desde el día en que se
// ejecuta, para que siempre haya una semana en curso, entregas próximas y notas.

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

// Plantilla del CEE: 4 semanas, una clase por semana (sábado 9:00 a. m.) de 5 horas
// cronológicas, es decir 20 h. Hay cursos de 4 h por clase (16 h): se cambia al copiar.
const CEE_PLANTILLA_SEMANAS = 4;
const CEE_PLANTILLA_CLASE = [5, 9];
const CEE_PLANTILLA_HORAS_CLASE = 5;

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
    'grade_aggregation' => 10,         // Media ponderada: cada curso fija los pesos (ver cee_formula_de_notas).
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
// Sesiones de asistencia nuevas: las marca el estudiante en el horario de clase y, al cerrar,
// quien no marcó queda con falta (igual que en cee_asistencia_automarcada).
foreach (['studentscanmark_default' => 1, 'autoassignstatus' => 1, 'automark_default' => 2] as $nombre => $valor) {
    set_config($nombre, $valor, 'attendance');
}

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
$cargados = array_filter(array_map(fn($c) => cee_curso($c['codigo']), $datos['cursos']));
if ($soloconfiguracion || count($cargados) === count($datos['cursos'])) {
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
    // Si las cuentas ya existen (se cambió el curso de ejemplo), se reutilizan.
    if ($existente = $DB->get_record('user', ['username' => $p['usuario'], 'deleted' => 0])) {
        $usuarios[$p['usuario']] = $existente;
        continue;
    }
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
    // Sin descripción propia, el generador de Moodle pone un texto de relleno («Lorem ipsum»).
    $descripcion = '<p>Cursos de especialización del área de ' . $nombre . '.</p>';
    $categorias[$clavecat] = $DB->get_record('course_categories', ['idnumber' => $clavecat])
        ?: $gen->create_category(['name' => $nombre, 'parent' => $raiz->id, 'idnumber' => $clavecat,
            'description' => $descripcion, 'descriptionformat' => FORMAT_HTML]);
    if ($categorias[$clavecat]->description !== $descripcion) {
        core_course_category::get($categorias[$clavecat]->id, MUST_EXIST, true)
            ->update(['description' => $descripcion, 'descriptionformat' => FORMAT_HTML]);
    }
}
// Los campos «Código», «Periodo» y «Horas» deben existir antes de crear los cursos.
cee_codigo_y_periodo();
// La coordinación académica es Gestor en la categoría del CEE (matriz de requisitos, sección 2).
$gen->role_assign('manager', $usuarios['lramirez']->id, context_coursecat::instance($raiz->id)->id);

// 4. Cursos ----------------------------------------------------------------------
cli_heading('Cursos');
$maria = $usuarios['mfernandez'];
foreach ($datos['cursos'] as $indice => $c) {
    if (cee_curso($c['codigo'])) {
        continue;
    }
    $inicio = $lunes + $c['inicio'] * WEEKSECS;
    $fin = $inicio + count($c['semanas']) * WEEKSECS - $dia;
    // El código identifica al curso (SI707U) y el periodo a la edición: el año y el mes de
    // inicio (2026-10), como pide el CEE. El nombre corto y el número ID son la edición,
    // únicos en Moodle; el código, el periodo y las horas van además en campos propios.
    $periodo = userdate($inicio, '%Y-%m', 'America/Lima', false);
    $edicion = $c['codigo'] . '-' . $periodo;
    $curso = $gen->create_course([
        'customfield_cee_codigo' => $c['codigo'],
        'customfield_cee_periodo' => $periodo,
        'customfield_cee_horas' => (string) (count($c['semanas']) * $c['horas_clase']),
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

    // Semanas y sus actividades (RF-09, RF-15, RF-16). El título de la semana queda vacío
    // para que Moodle muestre sus fechas; el resumen lleva el banner «SEMANA N» y el tema.
    $material = 0;
    foreach ($c['semanas'] as $n => $semana) {
        $numero = $n + 1;
        $seccion = $DB->get_record('course_sections', ['course' => $curso->id, 'section' => $numero]);
        course_update_section($curso, $seccion, [
            'name' => null,
            'summary' => cee_banner_semana($numero, $semana['tema'], $semana['resumen'] ?? ''),
            'summaryformat' => FORMAT_HTML,
        ]);
        $iniciosemana = $inicio + $n * WEEKSECS;
        foreach ($semana['items'] as $item) {
            // Nombres como en la universidad: S1-IS_Material_1-…, S2-IS_PC1-…
            $etiqueta = match (true) {
                $item['tipo'] === 'archivo' => 'Material_' . (++$material) . '-',
                isset($item['pc']) => "PC{$item['pc']}-",
                default => '',
            };
            $item['nombre'] = "S{$numero}-{$c['sigla']}_{$etiqueta}{$item['nombre']}";
            cee_crear_item($gen, $curso, $numero, $item, $iniciosemana, $docente, $alumnos, $maria, $c);
        }
    }

    // Sesiones en vivo en el calendario (RF-26), con su duración en horas cronológicas.
    foreach ($c['semanas'] as $n => $semana) {
        $gen->create_event([
            'name' => 'Clase en vivo · Semana ' . ($n + 1) . ' · ' . $semana['tema'],
            'description' => 'Sesión síncrona de la semana ' . ($n + 1) . '. El enlace se publica en el foro de avisos.',
            'courseid' => $curso->id, 'eventtype' => 'course', 'userid' => $docente->id,
            'timestart' => $inicio + $n * WEEKSECS + $c['clase'][0] * $dia + $c['clase'][1] * HOURSECS,
            'timeduration' => $c['horas_clase'] * HOURSECS,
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
    if (\core_message\api::get_conversation_between_users([$usuarios[$a]->id, $usuarios[$b]->id])) {
        continue;
    }
    // Contactos mutuos: permite mensajes aunque no compartan un curso.
    if (!\core_message\api::is_contact($usuarios[$a]->id, $usuarios[$b]->id)) {
        \core_message\api::add_contact($usuarios[$a]->id, $usuarios[$b]->id);
    }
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
    global $DB, $datos;
    cli_heading('Configuración complementaria');
    cee_seguridad_de_cuentas();
    cee_politica_de_privacidad($condatos);
    cee_codigo_y_periodo();
    cee_curso_plantilla();
    if ($plantilla = $DB->get_record('course', ['shortname' => 'PLANTILLA-CEE'])) {
        cee_asistencia($plantilla, CEE_PLANTILLA_CLASE[0], CEE_PLANTILLA_CLASE[1], CEE_PLANTILLA_HORAS_CLASE);
        cee_formula_de_notas($plantilla);
    }
    if ($condatos) {
        foreach ($datos['cursos'] as $c) {
            if ($curso = cee_curso($c['codigo'])) {
                cee_asistencia($curso, $c['clase'][0], $c['clase'][1], $c['horas_clase']);
                cee_cohorte($curso);
                cee_cuestionario($curso, $c['sigla']);
                cee_formula_de_notas($curso);
            }
        }
    }
}

/**
 * Edición más reciente de un curso a partir de su código (nombre corto CÓDIGO-AAAA-MM).
 */
function cee_curso(string $codigo): ?stdClass {
    global $DB;
    $cursos = $DB->get_records_select('course', $DB->sql_like('shortname', '?'), [$codigo . '-%'], 'startdate DESC, id DESC');
    foreach ($cursos as $curso) {
        if (preg_match('/^' . preg_quote($codigo, '/') . '-\d{4}-\d{2}$/', $curso->shortname)) {
            return $curso;
        }
    }
    return null;
}

/**
 * Resumen de una semana: banner «SEMANA N» (estilo .cee-semana del tema), tema y resumen.
 */
function cee_banner_semana(int $numero, string $tema, string $resumen = ''): string {
    return '<div class="cee-semana"><span>Semana ' . $numero . '</span></div>'
        . '<p class="cee-semana-tema">' . s($tema) . '</p>' . $resumen;
}

/**
 * Nota final (indicación del CEE): 20 % asistencia y 20 % cada práctica calificada,
 * PC1 a PC4, en escala de 0 a 20. Es una media ponderada con peso 1 para la asistencia
 * (ASIS) y las prácticas (PC1…PC4) y peso 0 para lo demás, como las autoevaluaciones.
 * Mientras el curso avanza, el total promedia solo lo ya calificado.
 */
function cee_formula_de_notas(stdClass $curso): void {
    $categoria = grade_category::fetch_course_category($curso->id);
    $categoria->aggregation = GRADE_AGGREGATE_WEIGHTED_MEAN;
    $categoria->aggregateonlygraded = 1;
    $categoria->update();
    foreach (grade_item::fetch_all(['courseid' => $curso->id, 'itemtype' => 'mod']) ?: [] as $item) {
        $peso = in_array($item->idnumber, ['ASIS', 'PC1', 'PC2', 'PC3', 'PC4'], true) ? 1.0 : 0.0;
        if ((float) $item->aggregationcoef !== $peso) {
            $item->aggregationcoef = $peso;
            $item->update();
        }
    }
    grade_regrade_final_grades($curso->id);
}

/**
 * Pone el número ID de una actividad y de su calificación (ASIS, PC1…), que usa la fórmula.
 * Va en los dos: al calificar, Moodle copia a la calificación el número ID de la actividad.
 */
function cee_id_de_nota(int $courseid, string $modulo, int $instancia, string $idnumber): void {
    set_coursemodule_idnumber(get_coursemodule_from_instance($modulo, $instancia, $courseid, false, MUST_EXIST)->id, $idnumber);
    $item = grade_item::fetch(['courseid' => $courseid, 'itemtype' => 'mod', 'itemmodule' => $modulo, 'iteminstance' => $instancia]);
    if ($item && $item->idnumber !== $idnumber) {
        $item->idnumber = $idnumber;
        $item->update();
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
 * Código del curso, periodo y horas en campos propios, separados del nombre.
 * El nombre corto y el número ID son la edición (SI707U-2026-10: código, año y mes
 * de inicio) porque Moodle los exige únicos; el código se repite en cada edición.
 * Las horas son cronológicas (no académicas): un curso de 4 semanas dura de 16 a 20 h.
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
    $campos = ['cee_codigo' => ['Código del curso', 'Código fijo del curso en el catálogo del CEE, por ejemplo SI707U. Se repite en cada edición.'],
        'cee_periodo' => ['Periodo', 'Año y mes de inicio de esta edición (AAAA-MM), por ejemplo 2026-12.'],
        'cee_horas' => ['Horas cronológicas', 'Duración del curso en horas cronológicas (de 60 minutos), no académicas. '
            . 'Un curso de 4 semanas dura entre 16 h (4 h por clase) y 20 h (5 h por clase).']];
    foreach ($campos as $corto => [$nombre, $ayuda]) {
        if ($DB->record_exists('customfield_field', ['shortname' => $corto, 'categoryid' => $categoria->id])) {
            continue;
        }
        $campo = \core_customfield\field_controller::create(0, (object) ['type' => 'text'],
            \core_customfield\category_controller::create($categoria->id));
        $handler->save_field_configuration($campo, (object) ['name' => $nombre, 'shortname' => $corto,
            'description' => $ayuda, 'descriptionformat' => FORMAT_HTML, 'configdata' => $config]);
    }

    // Completa los cursos con nombre corto «CÓDIGO-AAAA-MM» que aún no los tienen.
    foreach ($DB->get_records_select('course', 'id <> ?', [SITEID], '', 'id, shortname') as $curso) {
        if (!preg_match('/^([A-Z0-9]+)-(\d{4}-\d{2})$/', $curso->shortname, $m)) {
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
    cli_writeln('  Campos «Código del curso», «Periodo» y «Horas cronológicas» listos');
}

/**
 * Asistencia (mod_attendance): una actividad «Asistencia» en la sección General con una
 * sesión por semana, la de la clase en vivo. Cada estudiante registra su asistencia
 * durante el horario de la clase; al cerrar la sesión, quien no la registró queda con
 * «Falta injustificada» (ver cee_asistencia_automarcada). Se califica sobre 20 (porcentaje
 * de asistencia × 20) y pesa el 20 % de la nota final (número ID ASIS, ver
 * cee_formula_de_notas). Al copiar la plantilla, Moodle mueve las sesiones a la nueva
 * fecha de inicio. En el curso de ejemplo las clases ya dictadas tienen asistencia.
 *
 * @param int $dia día de la clase contado desde el lunes (5 = sábado)
 * @param int $hora hora de inicio de la clase
 * @param int $horas duración de la clase en horas cronológicas
 */
function cee_asistencia(stdClass $curso, int $dia, int $hora, int $horas): void {
    global $DB, $CFG;
    if (!file_exists($CFG->dirroot . '/mod/attendance/version.php')) {
        cli_writeln('  mod_attendance no está instalado: se omite la asistencia');
        return;
    }
    require_once($CFG->dirroot . '/mod/attendance/locallib.php');
    if ($existente = $DB->get_record('attendance', ['course' => $curso->id], 'id, intro', IGNORE_MULTIPLE)) {
        if ($existente->intro !== '') {
            $DB->update_record('attendance', ['id' => $existente->id, 'intro' => '']);
            rebuild_course_cache($curso->id, true);
        }
        cee_asistencia_automarcada((int) $existente->id);
        return;
    }
    $gen = new testing_data_generator();
    $semanas = (int) $DB->get_field_sql('SELECT MAX(section) FROM {course_sections} WHERE course = ?', [$curso->id]);
    $ahora = time();
    $contexto = context_course::instance($curso->id);
    $alumnos = get_role_users($DB->get_field('role', 'id', ['shortname' => 'student']), $contexto, false, 'u.id, u.username');
    $docente = get_admin();
    foreach (get_role_users($DB->get_field('role', 'id', ['shortname' => 'editingteacher']), $contexto) as $profesor) {
        $docente = $profesor;
        break;
    }
    $cm = $gen->create_module('attendance', ['course' => $curso->id, 'section' => 0,
        'name' => 'Asistencia', 'grade' => 20, 'intro' => '', 'introformat' => FORMAT_HTML]);
    cee_id_de_nota($curso->id, 'attendance', $cm->id, 'ASIS');
    $registro = $DB->get_record('attendance', ['id' => $cm->id]);
    $att = new mod_attendance_structure($registro, get_coursemodule_from_instance('attendance', $cm->id),
        $curso, context_module::instance($cm->cmid));
    $estados = [];
    foreach (attendance_get_statuses($cm->id) as $estado) {
        $estados[$estado->acronym] = $estado->id;
    }
    $conjunto = implode(',', $estados);
    $tomadas = false;
    for ($n = 1; $n <= $semanas; $n++) {
        $fecha = $curso->startdate + ($n - 1) * WEEKSECS + $dia * DAYSECS + $hora * HOURSECS;
        $sesion = $att->add_session((object) ['sessdate' => $fecha, 'duration' => $horas * HOURSECS,
            'groupid' => 0, 'description' => "Clase en vivo · Semana {$n}", 'descriptionformat' => FORMAT_HTML,
            'descriptionitemid' => 0, 'timemodified' => $ahora, 'calendarevent' => 0, 'statusset' => 0, 'absenteereport' => 1]);

        // Curso de ejemplo: asistencia ya tomada en las clases pasadas.
        $fin = $fecha + $horas * HOURSECS;
        if ($curso->shortname === 'PLANTILLA-CEE' || $fin > $ahora || !$alumnos) {
            continue;
        }
        foreach ($alumnos as $alumno) {
            // Casi todos presentes; algunas faltas y tardanzas estables por persona y semana.
            $r = cee_azar($alumno->username . $curso->shortname . $n, 20);
            $acronimo = $r < 15 ? 'P' : ($r < 17 ? 'R' : ($r < 19 ? 'FI' : 'FJ'));
            $DB->insert_record('attendance_log', ['sessionid' => $sesion, 'studentid' => $alumno->id,
                'statusid' => $estados[$acronimo] ?? reset($estados), 'statusset' => $conjunto,
                'timetaken' => $fin, 'takenby' => $docente->id, 'remarks' => '']);
        }
        $DB->update_record('attendance_sessions', ['id' => $sesion, 'lasttaken' => $fin, 'lasttakenby' => $docente->id]);
        $tomadas = true;
    }
    if ($tomadas) {
        attendance_update_users_grade($registro, array_keys($alumnos));
    }
    cee_asistencia_automarcada((int) $cm->id);
    cli_writeln("  Asistencia en {$curso->shortname}: {$semanas} sesiones, nota sobre 20");
}

/**
 * Asistencia que marca el propio estudiante: en cada sesión aparece «Enviar asistencia»
 * solo durante el horario de la clase y registra «Presente» con un clic. Los demás
 * estados los pone solo el docente. Al terminar la clase, la tarea programada de
 * mod_attendance asigna «Falta injustificada» a quien no la registró.
 */
function cee_asistencia_automarcada(int $attendanceid): void {
    global $DB;
    foreach ($DB->get_records('attendance_statuses', ['attendanceid' => $attendanceid, 'deleted' => 0]) as $estado) {
        $DB->update_record('attendance_statuses', ['id' => $estado->id,
            'studentavailability' => $estado->acronym === 'P' ? null : 0,
            'setunmarked' => $estado->acronym === 'FI' ? 1 : 0]);
    }
    $DB->execute('UPDATE {attendance_sessions} SET studentscanmark = 1, autoassignstatus = 1, automark = ?
                   WHERE attendanceid = ?', [ATTENDANCE_AUTOMARK_CLOSE, $attendanceid]);
    // Las clases ya dictadas no se vuelven a cerrar.
    $DB->execute('UPDATE {attendance_sessions} SET automarkcompleted = 2
                   WHERE attendanceid = ? AND sessdate + duration < ?', [$attendanceid, time()]);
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
 * curso nuevo (Gestión de cursos > Copiar curso). Sigue las indicaciones del CEE:
 * 4 semanas, 20 horas cronológicas (5 h por clase; 16 h si la clase es de 4 h),
 * asistencia y cuatro prácticas calificadas que pesan 20 % cada una.
 */
function cee_curso_plantilla(): void {
    global $DB;
    if ($plantilla = $DB->get_field('course', 'id', ['shortname' => 'PLANTILLA-CEE'])) {
        // Las PC de la plantilla van sin descripción: la escribe el docente en su curso.
        if ($DB->record_exists_select('assign', "course = ? AND intro <> ''", [$plantilla])) {
            $DB->set_field('assign', 'intro', '', ['course' => $plantilla]);
            rebuild_course_cache($plantilla, true);
        }
        return;
    }
    $gen = new testing_data_generator();
    $semanas = CEE_PLANTILLA_SEMANAS;
    $horas = $semanas * CEE_PLANTILLA_HORAS_CLASE;
    $inicio = strtotime('monday next week');
    $curso = $gen->create_course([
        'fullname' => 'Plantilla de curso CEE',
        'shortname' => 'PLANTILLA-CEE',
        // Sin número ID: «Copiar curso» lo propone igual en la copia y Moodle no admite repetidos.
        'idnumber' => '',
        'category' => core_course_category::get_default()->id,
        'summary' => '<p>Curso base del CEE. No se dicta: se copia desde Gestión de cursos &gt; Copiar curso. '
            . 'En la copia se cambian el nombre, el nombre corto (CÓDIGO-AAAA-MM, con el año y el mes de inicio), '
            . 'la categoría, las fechas, las horas y el docente.</p>',
        'summaryformat' => FORMAT_HTML,
        'format' => 'weeks',
        'numsections' => $semanas,
        'startdate' => $inicio,
        'enddate' => $inicio + $semanas * WEEKSECS - DAYSECS,
        'visible' => 0,
        'newsitems' => 5,
        'enablecompletion' => 1,
        'showcompletionconditions' => 1,
        'lang' => 'es',
        'customfield_cee_horas' => (string) $horas,
    ], ['createsections' => true]);

    $total = grade_item::fetch_course_item($curso->id);
    $total->grademax = 20;
    $total->gradepass = 11;
    $total->update();

    $gen->create_module('page', ['course' => $curso->id, 'section' => 0, 'name' => 'Sílabo del curso',
        'content' => '<h3>Sílabo</h3><p><strong>Docente:</strong> (nombre)</p>'
            . '<p><strong>Objetivo:</strong> (qué logrará el participante)</p>'
            . "<p><strong>Duración:</strong> {$semanas} semanas, {$horas} horas cronológicas (una clase de "
            . CEE_PLANTILLA_HORAS_CLASE . ' h por semana). Todas las horas del curso son cronológicas, de 60 minutos, no académicas.</p>'
            . '<p><strong>Evaluación:</strong> escala de 0 a 20; se aprueba con 11.</p>'
            . '<table class="table table-sm w-auto"><thead><tr><th>Componente</th><th>Peso</th></tr></thead><tbody>'
            . '<tr><td>Asistencia</td><td>20 %</td></tr><tr><td>Práctica calificada 1 (PC1)</td><td>20 %</td></tr>'
            . '<tr><td>Práctica calificada 2 (PC2)</td><td>20 %</td></tr><tr><td>Práctica calificada 3 (PC3)</td><td>20 %</td></tr>'
            . '<tr><td>Práctica calificada 4 (PC4)</td><td>20 %</td></tr></tbody></table>'
            . '<p><strong>Horario de clases en vivo:</strong> (día y hora)</p>',
        'contentformat' => FORMAT_HTML, 'printintro' => 0, 'completion' => COMPLETION_TRACKING_MANUAL]);
    for ($n = 1; $n <= $semanas; $n++) {
        $seccion = $DB->get_record('course_sections', ['course' => $curso->id, 'section' => $n]);
        course_update_section($curso, $seccion, [
            'name' => null, // Moodle muestra las fechas de la semana.
            'summary' => cee_banner_semana($n, '(Tema de la semana)', '<p>Sube el material como S' . $n . '-SIGLA_Material_N-Título.</p>'),
            'summaryformat' => FORMAT_HTML,
        ]);
        $vence = $inicio + ($n - 1) * WEEKSECS + 6 * DAYSECS + 23 * HOURSECS + 59 * MINSECS;
        $pc = $gen->create_module('assign', ['course' => $curso->id, 'section' => $n, 'name' => "S{$n}-SIGLA_PC{$n}-(Tema)",
            'intro' => '', 'introformat' => FORMAT_HTML, 'grade' => 20, 'gradepass' => 11, 'submissiondrafts' => 0,
            'duedate' => $vence, 'allowsubmissionsfromdate' => $inicio + ($n - 1) * WEEKSECS,
            'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_file_enabled' => 1,
            'assignsubmission_file_maxfiles' => 3, 'assignsubmission_file_maxsizebytes' => 25 * 1024 * 1024,
            'assignfeedback_comments_enabled' => 1, 'completion' => COMPLETION_TRACKING_AUTOMATIC, 'completionsubmit' => 1]);
        cee_id_de_nota($curso->id, 'assign', $pc->id, "PC{$n}");
    }
    cli_writeln("  Curso plantilla PLANTILLA-CEE creado (oculto, {$semanas} semanas, {$horas} h)");
}

/**
 * RF-14: la promoción del curso se matricula como grupo con una cohorte
 * sincronizada, en lugar de estudiante por estudiante. El número ID de la
 * cohorte es el nombre corto del curso.
 */
function cee_cohorte(stdClass $curso): void {
    global $DB, $CFG;
    require_once($CFG->dirroot . '/cohort/lib.php');
    if ($DB->record_exists('cohort', ['idnumber' => $curso->shortname])) {
        return;
    }
    $categoria = context_coursecat::instance(core_course_category::get_default()->id);
    $cohorte = (object) ['contextid' => $categoria->id, 'name' => "Promoción {$curso->fullname} ({$curso->shortname})",
        'idnumber' => $curso->shortname, 'description' => "Participantes de {$curso->fullname}, edición {$curso->shortname}.",
        'descriptionformat' => FORMAT_HTML, 'visible' => 1, 'component' => ''];
    $cohorte->id = cohort_add_cohort($cohorte);

    $manual = enrol_get_plugin('manual');
    $instanciamanual = $DB->get_record('enrol', ['courseid' => $curso->id, 'enrol' => 'manual']);
    $rolalumno = $DB->get_field('role', 'id', ['shortname' => 'student']);
    $alumnos = get_role_users($rolalumno, context_course::instance($curso->id));
    foreach ($alumnos as $a) {
        cohort_add_member($cohorte->id, $a->id);
    }
    enrol_get_plugin('cohort')->add_instance($curso, ['customint1' => $cohorte->id, 'roleid' => $rolalumno]);
    require_once($CFG->dirroot . '/enrol/cohort/locallib.php');
    enrol_cohort_sync(new null_progress_trace(), $curso->id);
    // La matrícula queda solo por cohorte: se retira la manual de esas personas.
    foreach ($alumnos as $a) {
        $manual->unenrol_user($instanciamanual, $a->id);
    }
    enrol_cohort_sync(new null_progress_trace(), $curso->id);
    cli_writeln("  Cohorte {$curso->shortname} con " . count($alumnos) . ' participantes, sincronizada con el curso');
}

/**
 * RF-18: autoevaluación de la semana 5 (arquitectura y diseño). No cuenta para la
 * nota final: su peso es 0 (ver cee_formula_de_notas).
 */
function cee_cuestionario(stdClass $curso, string $sigla): void {
    global $DB, $CFG;
    require_once($CFG->dirroot . '/mod/quiz/locallib.php');
    if ($DB->record_exists_select('quiz', "course = ? AND intro <> ''", [$curso->id])) {
        $DB->set_field('quiz', 'intro', '', ['course' => $curso->id]);
        rebuild_course_cache($curso->id, true);
    }
    if ($DB->record_exists('quiz', ['course' => $curso->id])) {
        return;
    }
    $gen = new testing_data_generator();
    // Abierto desde hace dos días y con una semana de plazo, se instale el día que se instale.
    $abre = strtotime('today') - 2 * DAYSECS;
    $cierra = strtotime('today') + 7 * DAYSECS + 23 * HOURSECS + 59 * MINSECS;
    $quiz = $gen->create_module('quiz', [
        'course' => $curso->id, 'section' => 5, 'name' => "S5-{$sigla}_Autoevaluación-Arquitectura y diseño de software",
        'intro' => '', 'introformat' => FORMAT_HTML,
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
        ['¿Qué representa el diseño de la arquitectura del software?',
            ['Una visión general del sistema, como el plano de una casa', 'El código fuente de cada módulo', 'El plan de pruebas del sistema', 'El cronograma del proyecto']],
        ['¿En qué etapa se traduce el modelo de requerimientos al modelo de diseño?',
            ['En el diseño de software, antes de la construcción', 'En el estudio de viabilidad', 'En la implantación', 'En el mantenimiento']],
        ['¿Qué patrón arquitectónico organiza el sistema en capas que solo usan servicios de la capa inferior?',
            ['Arquitectura en capas', 'Repositorio', 'Tubería y filtro', 'Cliente-servidor']],
        ['En la arquitectura de repositorio, los subsistemas intercambian datos…',
            ['mediante una base de datos central compartida', 'solo por mensajes entre sí', 'copiando archivos a mano', 'sin compartir datos']],
        ['¿Qué principio de diseño de interfaces pide usar los términos y conceptos de quienes usan el sistema?',
            ['Familiaridad del usuario', 'Uniformidad', 'Recuperabilidad', 'Diversidad de usuarios']],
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
    cli_writeln("  Autoevaluación de 5 preguntas en {$curso->shortname} (semana 5, sin peso en la nota)");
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
            // El material real está en datos-demo/material/<carpeta>/S1/…; si no está, va un PDF de aviso.
            $ruta = __DIR__ . '/material/' . $c['carpeta'] . '/' . $item['archivo'];
            $borrador = file_get_unused_draft_itemid();
            $archivo = [
                'component' => 'user', 'filearea' => 'draft', 'contextid' => context_user::instance($USER->id)->id,
                'itemid' => $borrador, 'filepath' => '/', 'filename' => basename($item['archivo']),
            ];
            if (is_readable($ruta)) {
                get_file_storage()->create_file_from_pathname($archivo, $ruta);
            } else {
                cli_writeln("    Falta {$c['carpeta']}/{$item['archivo']}: se sube un PDF de aviso");
                get_file_storage()->create_file_from_string($archivo, cee_pdf($item['nombre'], $c['nombre'],
                    ['Este material no estaba en datos-demo/material al cargar los datos de ejemplo.']));
            }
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
            if (isset($item['pc'])) {
                cee_id_de_nota($curso->id, 'assign', $cm->id, "PC{$item['pc']}");
            }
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
