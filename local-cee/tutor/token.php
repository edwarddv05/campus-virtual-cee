<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * El widget del tutor IA pide aquí (con la sesión del usuario) el token con sus cursos.
 *
 * Solo responde a la misma página del campus: otro sitio no puede leer la respuesta (sin CORS).
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

// La carpeta del plugin puede ser un enlace (instalar.ps1): se parte de la ruta del script, no de __DIR__.
require(dirname($_SERVER['SCRIPT_FILENAME'], 4) . '/config.php');

header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');

if (!isloggedin() || isguestuser()) {
    http_response_code(401);
    echo json_encode(['error' => 'Sin sesión.']);
    die();
}
\core\session\manager::write_close(); // no bloquea otras páginas del usuario mientras responde

$token = \local_cee\tutor\token::crear((int)$USER->id);
if (!$token) {
    http_response_code(503);
    echo json_encode(['error' => 'Falta la clave del tutor en el campus.']);
    die();
}
echo json_encode($token);
