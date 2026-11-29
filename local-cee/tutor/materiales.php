<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Lista de materiales para el tutor IA (JSON). Cabecera X-Clave-Tutor obligatoria.
 *
 * Responde 304 si el tutor manda If-None-Match con la versión que ya tiene.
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

header('Cache-Control: no-store');
if (!materiales::clave_valida(materiales::clave_recibida())) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Clave del tutor incorrecta o no configurada.']);
    die();
}

$lista = materiales::lista();
$etag = '"' . $lista['version'] . '"';
header('ETag: ' . $etag);
if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
    http_response_code(304);
    die();
}
header('Content-Type: application/json; charset=utf-8');
echo json_encode($lista, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
