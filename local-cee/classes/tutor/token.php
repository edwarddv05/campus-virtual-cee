<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Token firmado que le dice al tutor IA de qué cursos puede responder a quien pregunta.
 *
 * Lleva solo un id opaco (no el nombre ni el correo), los ids de los cursos en los que el usuario
 * tiene una matrícula activa y el vencimiento. Se firma con la clave del tutor (HMAC-SHA256):
 * el navegador no puede cambiar los cursos sin que el tutor lo note.
 *
 * Formato: base64url(json) "." base64url(hmac_sha256("tutor-token." . base64url(json), clave)).
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_cee\tutor;

/**
 * Crea el token del usuario con sesión iniciada.
 */
class token {

    /** Segundos que dura un token; el widget pide otro cuando vence. */
    const DURACION = 60 * 60;

    /**
     * @param string $datos
     * @return string
     */
    protected static function b64(string $datos): string {
        return rtrim(strtr(base64_encode($datos), '+/', '-_'), '=');
    }

    /**
     * Cursos de los que el tutor puede responder: "*" para quien ve todos los cursos (administración y
     * gestión académica), o los ids de sus matrículas activas en cursos visibles.
     *
     * @param int $userid
     * @return array|string
     */
    public static function cursos(int $userid) {
        if (is_siteadmin($userid) || has_capability('moodle/course:viewhiddencourses', \context_system::instance(), $userid)) {
            return '*';
        }
        // Matrículas activas (estudiante, docente) y los cursos que su rol le deja ver sin matrícula
        // (gestor de una categoría, como la coordinación académica).
        $ids = array_keys(enrol_get_users_courses($userid, true, 'id'));
        foreach (get_user_capability_course('moodle/course:view', $userid, true, '', 'id') ?: [] as $c) {
            $ids[] = $c->id;
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);
        return array_values(array_diff($ids, [SITEID]));
    }

    /**
     * Token del usuario, o null si falta la clave del tutor.
     *
     * @param int $userid
     * @return array|null ['token' => string, 'vence' => int]
     */
    public static function crear(int $userid): ?array {
        $clave = (string)get_config('local_cee', 'tutorclave');
        if ($clave === '') {
            return null;
        }
        $vence = time() + self::DURACION;
        $datos = [
            'v' => 1,
            // Id opaco: sirve para limitar preguntas por persona, pero no dice quién es.
            'u' => substr(hash_hmac('sha256', 'usuario.' . $userid, $clave), 0, 16),
            'c' => self::cursos($userid),
            'exp' => $vence,
        ];
        $cuerpo = self::b64(json_encode($datos));
        $firma = self::b64(hash_hmac('sha256', 'tutor-token.' . $cuerpo, $clave, true));
        return ['token' => $cuerpo . '.' . $firma, 'vence' => $vence];
    }
}
