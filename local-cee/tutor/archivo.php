<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Entrega al tutor IA un PDF de la lista de materiales. Cabecera X-Clave-Tutor obligatoria.
 *
 * Solo sirve archivos que hoy están en la lista: la clave no da acceso a entregas, archivos
 * ocultos ni de otras áreas.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_MOODLE_COOKIES', true);
define('NO_DEBUG_DISPLAY', true);

// La carpeta del plugin puede ser un enlace (instalar.ps1): se parte de la ruta del script, no de __DIR__.
require(dirname($_SERVER['SCRIPT_FILENAME'], 4) . '/config.php');

use local_cee\tutor\materiales;

$id = required_param('id', PARAM_INT);

header('Cache-Control: no-store');
if (!materiales::clave_valida(materiales::clave_recibida())) {
    http_response_code(401);
    die();
}
$archivo = materiales::archivo($id);
if (!$archivo) {
    http_response_code(404);
    die();
}
header('Content-Type: application/pdf');
header('Content-Length: ' . $archivo->get_filesize());
header('X-Sha1: ' . $archivo->get_contenthash());
$archivo->readfile();
