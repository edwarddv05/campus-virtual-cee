<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Reglas del CEE que Moodle no trae: lÃ­mite de dos cursos por docente, alerta de
 * aprobaciÃ³n a la DirecciÃ³n y certificado de participaciÃ³n (BPMN 2 y 3).
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'local_cee';
$plugin->version   = 2026112900;
$plugin->release   = '1.0';
$plugin->maturity  = MATURITY_STABLE;
$plugin->requires  = 2026100200; // Moodle 5.3 LTS.
