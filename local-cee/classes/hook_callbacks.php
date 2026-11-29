<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Callbacks de hooks.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_cee;

/**
 * Callbacks de hooks.
 */
class hook_callbacks {

    /**
     * Agrega el chat del tutor IA antes del pie de página, con el token de los cursos de quien pregunta.
     *
     * Reemplaza el <script> que antes se pegaba a mano en "HTML adicional": basta con la clave del tutor.
     * Solo para usuarios con sesión (el token necesita la sesión de Moodle).
     *
     * @param \core\hook\output\before_footer_html_generation $hook
     */
    public static function widget_tutor(\core\hook\output\before_footer_html_generation $hook): void {
        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return;
        }
        $widget = trim((string)get_config('local_cee', 'tutorwidget'));
        if ($widget === '' || (string)get_config('local_cee', 'tutorclave') === '') {
            return;
        }
        $hook->add_html(\html_writer::tag('script', '', [
            'src' => $widget,
            'data-api' => trim((string)get_config('local_cee', 'tutorapi')),
            'data-token' => (new \moodle_url('/local/cee/tutor/token.php'))->out(false),
            // La conversación del chat sigue entre páginas mientras dure esta sesión de Moodle (cambia al volver a entrar).
            'data-sesion' => substr(hash('sha256', sesskey()), 0, 16),
            'defer' => 'defer',
        ]));
    }
}
