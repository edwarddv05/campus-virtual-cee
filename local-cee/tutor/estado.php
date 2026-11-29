<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Para el administrador: qué materiales lee el tutor IA y cuáles no (con el motivo).
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// La carpeta del plugin puede ser un enlace (instalar.ps1): se parte de la ruta del script, no de __DIR__.
require(dirname($_SERVER['SCRIPT_FILENAME'], 4) . '/config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_cee\tutor\materiales;

admin_externalpage_setup('local_cee_tutor');

$lista = materiales::lista();

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('tutormateriales', 'local_cee'));

if ((string)get_config('local_cee', 'tutorclave') === '') {
    echo $OUTPUT->notification(get_string('tutorsinclave', 'local_cee'), 'warning');
}
echo html_writer::tag('p', get_string('tutorresumen', 'local_cee', (object)[
    'cursos' => count($lista['cursos']),
    'documentos' => count($lista['documentos']),
    'omitidos' => count($lista['omitidos']),
]));

$tabla = new html_table();
$tabla->head = [get_string('course'), get_string('tutortitulo', 'local_cee'), get_string('file'), get_string('size')];
foreach ($lista['documentos'] as $d) {
    $tabla->data[] = [s($d['curso'] ?? 'General'), s($d['titulo']), s($d['archivo']), display_size($d['bytes'])];
}
echo $OUTPUT->heading(get_string('tutorleidos', 'local_cee'), 3);
echo $tabla->data ? html_writer::table($tabla) : html_writer::tag('p', get_string('none'));

$tabla = new html_table();
$tabla->head = [get_string('course'), get_string('activity'), get_string('file'), get_string('tutormotivo', 'local_cee')];
foreach ($lista['omitidos'] as $d) {
    $tabla->data[] = [s($d['curso'] ?? 'General'), s($d['actividad']), s($d['archivo']),
        get_string('tutoromitido_' . $d['motivo'], 'local_cee')];
}
echo $OUTPUT->heading(get_string('tutoromitidos', 'local_cee'), 3);
echo $tabla->data ? html_writer::table($tabla) : html_writer::tag('p', get_string('none'));

echo $OUTPUT->footer();
