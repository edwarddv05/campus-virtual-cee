<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Funciones del tema CEE.
 *
 * @package   theme_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * SCSS principal: preset de Boost seguido de las reglas del CEE.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_cee_get_main_scss_content($theme) {
    global $CFG;
    $scss = file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    $scss .= "\n" . file_get_contents(__DIR__ . '/scss/post.scss');
    return $scss;
}

/**
 * SCSS adicional. Vacío a propósito: sustituye al de Boost, que pone una
 * foto de fondo en el panel de acceso; el CEE usa su isotipo.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_cee_get_extra_scss($theme) {
    return '';
}

/**
 * Variables iniciales: colores y tipografía institucionales.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_cee_get_pre_scss($theme) {
    $scss = file_get_contents(__DIR__ . '/scss/pre.scss');
    if (!empty($theme->settings->brandcolor)) {
        $scss .= '$primary: ' . $theme->settings->brandcolor . ";\n";
    }
    return $scss;
}
