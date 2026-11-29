<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Eventos que escucha el plugin.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    // BPMN 2: ¿El docente dicta menos de dos cursos?
    [
        'eventname' => '\core\event\role_assigned',
        'callback' => '\local_cee\observer::rol_asignado',
    ],
    // BPMN 3: ¿Es la última tarea del curso? → ¿El estudiante aprobó el curso?
    [
        'eventname' => '\core\event\user_graded',
        'callback' => '\local_cee\observer::estudiante_calificado',
    ],
    // Cuentas creadas o contraseñas puestas por la administración: cambio al primer ingreso.
    [
        'eventname' => '\core\event\user_created',
        'callback' => '\local_cee\observer::usuario_creado',
    ],
    [
        'eventname' => '\core\event\user_password_updated',
        'callback' => '\local_cee\observer::clave_actualizada',
    ],
    [
        'eventname' => '\core\event\user_updated',
        'callback' => '\local_cee\observer::usuario_actualizado',
    ],
    // Copia de la plantilla: reabre las sesiones de asistencia para la falta automática.
    [
        'eventname' => '\core\event\course_restored',
        'callback' => '\local_cee\observer::curso_restaurado',
    ],
];
