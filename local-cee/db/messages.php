<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Notificaciones del plugin. Solo llegan dentro de Moodle (campana), sin correo.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$soloweb = [
    'popup' => MESSAGE_PERMITTED + MESSAGE_DEFAULT_ENABLED,
    'email' => MESSAGE_DISALLOWED,
];

$messageproviders = [
    // BPMN 2: el docente propuesto ya dicta dos cursos.
    'requerimientodocente' => ['defaults' => $soloweb],
    // BPMN 3: un estudiante aprobó el curso; se debe emitir su certificado de aprobación.
    'alertaaprobacion' => ['defaults' => $soloweb],
];
