<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * English strings.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'CEE rules';
$string['cee'] = 'Centro de Especialización Ejecutiva - UNI';
$string['messageprovider:requerimientodocente'] = 'Teacher request (the teacher already teaches two courses)';
$string['messageprovider:alertaaprobacion'] = 'Pass alert (issue the certificate of approval)';

$string['requerimiento_asunto'] = 'Teacher request: {$a->curso}';
$string['requerimiento_cuerpo'] = '{$a->docente} already teaches {$a->max} ongoing courses and cannot be assigned to "{$a->curso}". Another teacher must be proposed for this course.';
$string['requerimiento_aviso'] = '{$a->docente} was not assigned to "{$a->curso}": they already teach {$a->max} ongoing courses. The teacher request was sent to the academic coordination.';

$string['aprobacion_asunto'] = 'Certificate of approval: {$a->estudiante}';
$string['aprobacion_cuerpo'] = '{$a->estudiante} ({$a->correo}) passed the course "{$a->curso}" with a final grade of {$a->nota}. Their certificate of approval should be issued.';

$string['certificado'] = 'Certificate of participation';
$string['certificado_titulo'] = 'CERTIFICATE OF PARTICIPATION';
$string['certificado_otorgado'] = 'This certificate is awarded to';
$string['certificado_texto'] = 'for their participation in the course "{$a}".';
$string['certificado_fecha'] = 'Lima, {$a}';
$string['sincertificado'] = 'The certificate of participation is available once the course has all your grades and you did not reach the passing grade.';
$string['privacy:metadata:preference:resultado'] = 'Student result in each course (passed or participation), so the pass alert is not repeated.';
