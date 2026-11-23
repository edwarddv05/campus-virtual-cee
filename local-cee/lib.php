<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Enlaces del plugin en la navegación.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * BPMN 3: el estudiante que terminó el curso sin aprobarlo descarga desde el curso
 * su certificado de participación.
 *
 * @param navigation_node $nodo
 * @param stdClass $curso
 * @param context_course $context
 */
function local_cee_extend_navigation_course(navigation_node $nodo, stdClass $curso, context_course $context) {
    global $USER;
    if (!isloggedin() || isguestuser()) {
        return;
    }
    $pref = \local_cee\observer::PREF_RESULTADO . $curso->id;
    if (get_user_preferences($pref, null, $USER->id) !== 'participacion') {
        return;
    }
    $nodo->add(
        get_string('certificado', 'local_cee'),
        new moodle_url('/local/cee/certificado.php', ['id' => $curso->id]),
        navigation_node::TYPE_CUSTOM,
        null,
        'local_cee_certificado',
        new pix_icon('i/report', '')
    );
}
