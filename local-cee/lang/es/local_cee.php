<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Textos en español.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Reglas del CEE';
$string['cee'] = 'Centro de Especialización Ejecutiva - UNI';
$string['messageprovider:requerimientodocente'] = 'Requerimiento de docente (el docente ya dicta dos cursos)';
$string['messageprovider:alertaaprobacion'] = 'Alerta de aprobación (emitir certificado de aprobación)';

$string['requerimiento_asunto'] = 'Requerimiento de docente: {$a->curso}';
$string['requerimiento_cuerpo'] = '{$a->docente} ya dicta {$a->max} cursos en curso y no se le puede asociar a «{$a->curso}». Se necesita proponer a otro docente para este curso.';
$string['requerimiento_aviso'] = 'No se asoció a {$a->docente} con «{$a->curso}»: ya dicta {$a->max} cursos en curso. Se envió el requerimiento de docente a la coordinación académica.';

$string['aprobacion_asunto'] = 'Certificado de aprobación: {$a->estudiante}';
$string['aprobacion_cuerpo'] = '{$a->estudiante} ({$a->correo}) aprobó el curso «{$a->curso}» con nota final {$a->nota}. Corresponde emitir su certificado de aprobación.';

$string['certificado'] = 'Certificado de participación';
$string['certificado_titulo'] = 'CERTIFICADO DE PARTICIPACIÓN';
$string['certificado_otorgado'] = 'Se otorga el presente certificado a';
$string['certificado_texto'] = 'por su participación en el curso «{$a}».';
$string['certificado_fecha'] = 'Lima, {$a}';
$string['sincertificado'] = 'El certificado de participación está disponible cuando el curso tiene todas tus notas y no alcanzaste la nota mínima aprobatoria.';
$string['privacy:metadata:preference:resultado'] = 'Resultado del estudiante en cada curso (aprobado o participación), para no repetir la alerta de aprobación.';
