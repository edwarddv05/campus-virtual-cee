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

$string['tutor'] = 'Tutor IA';
$string['tutor_desc'] = 'El tutor IA lee los PDF de las actividades «Archivo» y «Carpeta» de los cursos visibles (sección y actividad visibles y sin restricciones de acceso). El campus es la única fuente: lo que el docente sube, cambia, oculta o borra le llega al tutor en su siguiente revisión.';
$string['tutorclave'] = 'Clave del tutor';
$string['tutorclave_desc'] = 'La misma clave va en CAMPUS_CLAVE del .env del tutor (cabecera X-Clave-Tutor). Vacía = el tutor no puede leer los materiales. Usa una clave larga y aleatoria.';
$string['tutormateriales'] = 'Materiales del tutor IA';
$string['tutorsinclave'] = 'Falta la clave del tutor: el tutor todavía no puede leer esta lista.';
$string['tutorresumen'] = '{$a->cursos} cursos visibles; el tutor lee {$a->documentos} PDF y no lee {$a->omitidos} archivos.';
$string['tutortitulo'] = 'Título con el que lo cita el tutor';
$string['tutorleidos'] = 'Lo que lee el tutor';
$string['tutoromitidos'] = 'Lo que no lee';
$string['tutormotivo'] = 'Motivo';
$string['tutoromitido_curso_oculto'] = 'El curso está oculto';
$string['tutoromitido_borrandose'] = 'La actividad se está borrando';
$string['tutoromitido_oculto'] = 'La actividad o su sección están ocultas';
$string['tutoromitido_restringido'] = 'Tiene restricciones de acceso (fecha, grupo o avance)';
$string['tutoromitido_no_es_pdf'] = 'No es PDF (el tutor solo lee PDF con texto)';
$string['tutoromitido_archivo_secundario'] = 'Archivo adicional de una actividad «Archivo» (solo se lee el principal)';
$string['tutorwidget'] = 'Dirección del chat';
$string['tutorwidget_desc'] = 'Archivo tutor-cee.js del tutor. El campus lo agrega solo en todas las páginas de quien inició sesión (no hace falta pegarlo en «HTML adicional»). Vacío = sin chat.';
$string['tutorapi'] = 'Dirección de la API del tutor';
$string['tutorapi_desc'] = 'A dónde manda las preguntas el chat. En el servidor, /tutor/api (Apache la pasa al tutor).';
