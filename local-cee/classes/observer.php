<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_cee;

use context;
use context_course;
use core_user;
use grade_grade;
use grade_item;

/**
 * Reglas del CEE que se aplican al ocurrir eventos de Moodle.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {

    /** Un docente puede dictar como máximo dos cursos en curso a la vez (BPMN 2). */
    const MAX_CURSOS_DOCENTE = 2;

    /** Preferencia del estudiante con el resultado del curso: 'aprobado' o 'participacion'. */
    const PREF_RESULTADO = 'local_cee_resultado_';

    // ------------------------------------------------------------ BPMN 2

    /**
     * ¿El docente dicta menos de dos cursos? Si ya dicta dos, no se le asocia al curso y se
     * envía el requerimiento de docente a la Dirección del CEE.
     *
     * @param \core\event\role_assigned $event
     */
    public static function rol_asignado(\core\event\role_assigned $event): void {
        global $DB;

        $context = context::instance_by_id($event->contextid, IGNORE_MISSING);
        if (!$context || $context->contextlevel != CONTEXT_COURSE) {
            return;
        }
        $roleid = $event->objectid;
        if ($DB->get_field('role', 'shortname', ['id' => $roleid]) !== 'editingteacher') {
            return;
        }
        $userid = $event->relateduserid;
        if (self::cursos_en_curso($userid, $roleid) <= self::MAX_CURSOS_DOCENTE) {
            return;
        }

        // No se asocia: se retira el rol y, si ya no tiene otro, la matrícula en el curso.
        role_unassign($roleid, $userid, $context->id, $event->other['component'] ?? '', $event->other['itemid'] ?? 0);
        if (!get_user_roles($context, $userid, false)) {
            foreach (enrol_get_instances($context->instanceid, false) as $instancia) {
                if ($DB->record_exists('user_enrolments', ['enrolid' => $instancia->id, 'userid' => $userid])) {
                    enrol_get_plugin($instancia->enrol)->unenrol_user($instancia, $userid);
                }
            }
        }

        $docente = core_user::get_user($userid);
        $curso = get_course($context->instanceid);
        $a = (object) [
            'docente' => fullname($docente),
            'curso' => format_string($curso->fullname),
            'max' => self::MAX_CURSOS_DOCENTE,
        ];
        self::notificar_coordinacion($context, 'requerimientodocente',
            get_string('requerimiento_asunto', 'local_cee', $a),
            get_string('requerimiento_cuerpo', 'local_cee', $a),
            new \moodle_url('/user/index.php', ['id' => $curso->id])
        );
        \core\notification::warning(get_string('requerimiento_aviso', 'local_cee', $a));
    }

    /**
     * Cursos en curso (sin fecha de fin o que aún no terminan) en los que el usuario tiene el rol.
     *
     * @param int $userid
     * @param int $roleid
     * @return int
     */
    public static function cursos_en_curso(int $userid, int $roleid): int {
        global $DB;
        $sql = "SELECT COUNT(DISTINCT c.id)
                  FROM {role_assignments} ra
                  JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :nivel
                  JOIN {course} c ON c.id = ctx.instanceid
                 WHERE ra.userid = :userid AND ra.roleid = :roleid
                   AND (c.enddate = 0 OR c.enddate > :ahora)";
        return $DB->count_records_sql($sql, [
            'nivel' => CONTEXT_COURSE, 'userid' => $userid, 'roleid' => $roleid, 'ahora' => time(),
        ]);
    }

    // ------------------------------------------------------------ BPMN 3

    /**
     * Al calificar a un estudiante: si ya tiene nota en todas las actividades del curso
     * (última tarea), se evalúa si aprobó. Aprobado: alerta a la Dirección del CEE para el
     * certificado de aprobación. No aprobado: queda disponible el certificado de participación.
     *
     * @param \core\event\user_graded $event
     */
    public static function estudiante_calificado(\core\event\user_graded $event): void {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');

        $courseid = $event->courseid;
        $userid = $event->relateduserid;
        $item = grade_item::fetch(['id' => $event->other['itemid'] ?? 0]);
        // El total del curso lo recalcula este mismo método; así no se evalúa dos veces.
        if (!$item || $item->is_course_item() || $item->is_category_item()) {
            return;
        }
        $resultado = self::resultado($courseid, $userid, $item);
        if ($resultado === null) {
            return;
        }
        $pref = self::PREF_RESULTADO . $courseid;
        if (get_user_preferences($pref, null, $userid) === $resultado) {
            return; // Ya se registró este resultado; no se repite la alerta.
        }
        set_user_preference($pref, $resultado, $userid);

        if ($resultado === 'aprobado') {
            $estudiante = core_user::get_user($userid);
            $curso = get_course($courseid);
            $a = (object) [
                'estudiante' => fullname($estudiante),
                'correo' => $estudiante->email,
                'curso' => format_string($curso->fullname),
                'nota' => self::nota_final($courseid, $userid),
            ];
            self::notificar_coordinacion(context_course::instance($courseid), 'alertaaprobacion',
                get_string('aprobacion_asunto', 'local_cee', $a),
                get_string('aprobacion_cuerpo', 'local_cee', $a),
                new \moodle_url('/grade/report/grader/index.php', ['id' => $courseid])
            );
        }
    }

    /**
     * Resultado del curso para un estudiante, o null si aún le falta alguna nota.
     *
     * @param int $courseid
     * @param int $userid
     * @param grade_item|null $actualizado ítem recién calificado, si se llama desde el evento user_graded
     * @return string|null 'aprobado' o 'participacion'
     */
    public static function resultado(int $courseid, int $userid, ?grade_item $actualizado = null): ?string {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');

        if (!user_has_role_assignment($userid, self::rol('student'), context_course::instance($courseid)->id)) {
            return null;
        }
        foreach (grade_item::fetch_all(['courseid' => $courseid]) ?: [] as $item) {
            if ($item->is_course_item() || $item->is_category_item() || $item->gradetype == GRADE_TYPE_NONE) {
                continue;
            }
            $grade = grade_grade::fetch(['itemid' => $item->id, 'userid' => $userid]);
            if (!$grade || is_null($grade->finalgrade)) {
                return null; // ¿Es la última tarea del curso? No.
            }
        }
        // El evento user_graded llega antes de que Moodle recalcule el total del curso: sin esto se
        // leería el total anterior (o ninguno, si es la primera vez). Se recalcula solo este estudiante
        // y, si Moodle no puede hacerlo rápido, el curso completo.
        if (!$actualizado || grade_regrade_final_grades($courseid, $userid, $actualizado) !== true) {
            grade_regrade_final_grades_if_required(get_course($courseid));
        }
        $total = grade_item::fetch_course_item($courseid);
        $grade = grade_grade::fetch(['itemid' => $total->id, 'userid' => $userid]);
        if (!$grade || is_null($grade->finalgrade)) {
            return null;
        }
        return $grade->is_passed($total) ? 'aprobado' : 'participacion';
    }

    /**
     * Nota final del curso, como se muestra en el libro de calificaciones.
     *
     * @param int $courseid
     * @param int $userid
     * @return string
     */
    public static function nota_final(int $courseid, int $userid): string {
        $total = grade_item::fetch_course_item($courseid);
        $grade = grade_grade::fetch(['itemid' => $total->id, 'userid' => $userid]);
        return grade_format_gradevalue($grade->finalgrade ?? null, $total);
    }

    // ------------------------------------------------------------ cuentas

    /** Usuarios cuya contraseña puso otra persona en esta petición. */
    private static $claveajena = [];

    /**
     * Toda cuenta que crea la administración (formulario, CSV o servicio web) debe cambiar
     * su contraseña al primer ingreso, aunque no se marque la casilla. No aplica a la línea
     * de comandos: los datos de ejemplo y las pruebas de carga usan contraseñas fijas.
     *
     * @param \core\event\user_created $event
     */
    public static function usuario_creado(\core\event\user_created $event): void {
        self::forzar_cambio((int) $event->objectid);
    }

    /**
     * Si otra persona (la administración) puso la contraseña, el usuario debe cambiarla al
     * ingresar. No cuenta cuando la cambia el propio usuario, ni el reinicio por correo, ni
     * la actualización del cifrado al iniciar sesión (ahí aún no hay sesión o es la de invitado).
     *
     * @param \core\event\user_password_updated $event
     */
    public static function clave_actualizada(\core\event\user_password_updated $event): void {
        $quien = (int) $event->userid;
        $usuario = (int) $event->relateduserid;
        if (!$quien || $quien == $usuario || isguestuser($quien) || !empty($event->other['forgottenreset'])) {
            return;
        }
        if (self::forzar_cambio($usuario)) {
            // El formulario de edición guarda sus preferencias (con la casilla sin marcar)
            // después de este evento; se vuelve a aplicar al avisar que el usuario se actualizó.
            self::$claveajena[$usuario] = true;
        }
    }

    /**
     * @param \core\event\user_updated $event
     */
    public static function usuario_actualizado(\core\event\user_updated $event): void {
        $usuario = (int) $event->objectid;
        if (isset(self::$claveajena[$usuario])) {
            unset(self::$claveajena[$usuario]);
            self::forzar_cambio($usuario);
        }
    }

    /**
     * Marca la cuenta para cambiar la contraseña en el próximo ingreso.
     *
     * @param int $userid
     * @return bool si se marcó
     */
    private static function forzar_cambio(int $userid): bool {
        if (CLI_SCRIPT || !$userid) {
            return false;
        }
        $usuario = core_user::get_user($userid, 'id, auth, deleted');
        if (!$usuario || $usuario->deleted || $usuario->auth !== 'manual') {
            return false;
        }
        set_user_preference('auth_forcepasswordchange', 1, $usuario->id);
        return true;
    }

    // ------------------------------------------------------------ asistencia

    /**
     * Curso copiado desde la plantilla: las sesiones de asistencia llegan con las fechas del
     * curso nuevo pero conservan la marca «cerrada» de la plantilla, y así la tarea de
     * mod_attendance no pondría falta a quien no registró su asistencia. Se reabren las
     * sesiones que aún no tienen registros.
     *
     * @param \core\event\course_restored $event
     */
    public static function curso_restaurado(\core\event\course_restored $event): void {
        global $DB;
        $DB->execute("UPDATE {attendance_sessions}
                         SET automarkcompleted = 0, lasttaken = NULL, lasttakenby = 0
                       WHERE automark > 0
                         AND attendanceid IN (SELECT id FROM {attendance} WHERE course = ?)
                         AND NOT EXISTS (SELECT 1 FROM {attendance_log} l WHERE l.sessionid = {attendance_sessions}.id)",
            [$event->objectid]);
    }

    // ------------------------------------------------------------ comunes

    /**
     * Envía una notificación de Moodle a la coordinación académica del curso: quienes tienen
     * el rol Gestor en el curso, su categoría o el sitio. Si no hay ninguno, a los administradores.
     *
     * @param context $context contexto del curso
     * @param string $tipo proveedor de mensajes (db/messages.php)
     * @param string $asunto
     * @param string $cuerpo
     * @param \moodle_url $url
     * @return int cuántas notificaciones se enviaron
     */
    public static function notificar_coordinacion(context $context, string $tipo, string $asunto,
            string $cuerpo, \moodle_url $url): int {
        // La coordinadora es Gestor en la categoría y no está matriculada en el curso ($all = true).
        $destinatarios = get_role_users(self::rol('manager'), $context, true, 'u.*', null, true);
        if (!$destinatarios) {
            $destinatarios = get_admins();
        }
        $enviadas = 0;
        foreach ($destinatarios as $usuario) {
            $mensaje = new \core\message\message();
            $mensaje->component = 'local_cee';
            $mensaje->name = $tipo;
            $mensaje->userfrom = core_user::get_noreply_user();
            $mensaje->userto = $usuario;
            $mensaje->subject = $asunto;
            $mensaje->fullmessage = $cuerpo;
            $mensaje->fullmessageformat = FORMAT_PLAIN;
            $mensaje->fullmessagehtml = '';
            $mensaje->smallmessage = $asunto;
            $mensaje->notification = 1;
            $mensaje->contexturl = $url->out(false);
            $mensaje->contexturlname = $asunto;
            $mensaje->courseid = $context->instanceid;
            if (message_send($mensaje)) {
                $enviadas++;
            }
        }
        return $enviadas;
    }

    /**
     * Id de un rol por su nombre corto.
     *
     * @param string $shortname
     * @return int
     */
    private static function rol(string $shortname): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname]);
    }
}
