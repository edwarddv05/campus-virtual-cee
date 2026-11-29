<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Materiales de los cursos que lee el tutor IA (Grupo 5).
 *
 * El campus es la única fuente: el docente sube el PDF a su curso y el tutor lo lee de aquí.
 * El tutor no copia los archivos; solo guarda el texto y los vectores que necesita para buscar.
 *
 * Qué entra: archivos de las actividades "Archivo" (mod_resource) y "Carpeta" (mod_folder) que
 * un estudiante matriculado puede ver hoy: curso visible, sección visible, actividad visible,
 * sin restricciones de acceso y que no se esté borrando. El resto sale en "omitidos" con su motivo.
 *
 * Material general (reglamento, guías del CEE): las mismas actividades en la portada del sitio. Salen con
 * "general": true y el tutor se las muestra a todos, sin importar sus cursos.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_cee\tutor;

/**
 * Arma la lista de materiales y valida los archivos que pide el tutor.
 */
class materiales {

    /** Versión del formato de la lista. Si cambia, el tutor debe actualizarse. */
    const FORMATO = 1;

    /**
     * Filas de archivos candidatos (todas las condiciones de visibilidad se revisan después).
     *
     * @param int|null $fileid Solo este archivo.
     * @return array
     */
    protected static function filas(?int $fileid = null): array {
        global $DB;
        $params = ['nivel' => CONTEXT_MODULE];
        $soloarchivo = '';
        if ($fileid !== null) {
            $soloarchivo = 'AND f.id = :fileid';
            $params['fileid'] = $fileid;
        }
        // Una sola consulta para todos los cursos: el tutor la pide cada pocos minutos.
        $sql = "SELECT f.id AS fileid, f.contenthash, f.filepath, f.filename, f.filesize, f.mimetype,
                       f.timemodified, f.sortorder,
                       cm.id AS cmid, cm.visible AS cmvisible, cm.deletioninprogress, cm.availability AS cmavailability,
                       cs.visible AS seccionvisible, cs.availability AS seccionavailability,
                       m.name AS modulo, COALESCE(r.name, fo.name) AS actividad,
                       c.id AS cursoid, c.shortname, c.fullname, c.visible AS cursovisible
                  FROM {files} f
                  JOIN {context} ctx ON ctx.id = f.contextid AND ctx.contextlevel = :nivel
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid
                  JOIN {modules} m ON m.id = cm.module
                  JOIN {course} c ON c.id = cm.course
                  JOIN {course_sections} cs ON cs.id = cm.section
             LEFT JOIN {resource} r ON m.name = 'resource' AND r.id = cm.instance
             LEFT JOIN {folder} fo ON m.name = 'folder' AND fo.id = cm.instance
                 WHERE f.filearea = 'content' AND f.filename <> '.'
                   AND ((m.name = 'resource' AND f.component = 'mod_resource')
                        OR (m.name = 'folder' AND f.component = 'mod_folder'))
                   $soloarchivo
              ORDER BY c.id, cm.id, f.sortorder DESC, f.filepath, f.filename";
        return $DB->get_records_sql($sql, $params);
    }

    /**
     * Por qué un archivo no le llega al tutor, o null si le llega.
     *
     * @param \stdClass $f Fila de filas().
     * @return string|null
     */
    protected static function motivo_omitido(\stdClass $f): ?string {
        if (!$f->cursovisible) {
            return 'curso_oculto';
        }
        if ($f->deletioninprogress) {
            return 'borrandose';
        }
        if (!$f->seccionvisible || !$f->cmvisible) {
            return 'oculto';
        }
        // Material con fecha de apertura, por grupo o por avance: el tutor lo revelaría antes de tiempo.
        if (!self::sin_restricciones($f->cmavailability) || !self::sin_restricciones($f->seccionavailability)) {
            return 'restringido';
        }
        if (!self::es_pdf($f)) {
            return 'no_es_pdf';
        }
        return null;
    }

    /**
     * Una restricción vacía ({"op":"&","c":[]}) es como no tener ninguna.
     *
     * @param string|null $json Campo availability.
     * @return bool
     */
    protected static function sin_restricciones(?string $json): bool {
        if ($json === null || trim($json) === '') {
            return true;
        }
        $datos = json_decode($json);
        return $datos && empty($datos->c);
    }

    /**
     * El tutor solo lee PDF con texto.
     *
     * @param \stdClass $f Fila de filas().
     * @return bool
     */
    protected static function es_pdf(\stdClass $f): bool {
        return $f->mimetype === 'application/pdf' || \core_text::strtolower(pathinfo($f->filename, PATHINFO_EXTENSION)) === 'pdf';
    }

    /**
     * Clave estable del material: no cambia si el docente reemplaza el archivo, ni si cambia el nombre
     * de la actividad o del curso. En una carpeta, cada archivo es un material.
     *
     * @param \stdClass $f Fila de filas().
     * @return string
     */
    protected static function clave(\stdClass $f): string {
        if ($f->modulo === 'resource') {
            return 'cm' . $f->cmid;
        }
        return 'cm' . $f->cmid . $f->filepath . $f->filename;
    }

    /**
     * Título con el que el tutor cita la fuente: "Curso – Actividad" o "Curso – Carpeta – archivo".
     *
     * @param \stdClass $f Fila de filas().
     * @return string
     */
    protected static function titulo(\stdClass $f): string {
        $curso = $f->cursoid == SITEID ? 'General' : format_string($f->fullname, true, ['escape' => false]);
        $actividad = format_string($f->actividad, true, ['escape' => false]);
        $titulo = $curso . ' – ' . $actividad;
        if ($f->modulo === 'folder') {
            $titulo .= ' – ' . pathinfo($f->filename, PATHINFO_FILENAME);
        }
        return $titulo;
    }

    /**
     * Lista completa para el tutor.
     *
     * @return array ['formato', 'version', 'cursos', 'documentos', 'omitidos']
     */
    public static function lista(): array {
        global $DB;
        $cursos = [];
        foreach ($DB->get_records_select('course', 'id <> :sitio AND visible = 1', ['sitio' => SITEID],
                'id', 'id, shortname, fullname, startdate, enddate') as $c) {
            $cursos[] = [
                'id' => (int)$c->id,
                'codigo' => $c->shortname,
                'nombre' => format_string($c->fullname, true, ['escape' => false]),
                'inicio' => $c->startdate ? date('Y-m-d', $c->startdate) : null,
                'fin' => $c->enddate ? date('Y-m-d', $c->enddate) : null,
            ];
        }

        $documentos = [];
        $omitidos = [];
        $resourcevista = [];
        foreach (self::filas() as $f) {
            $base = [
                'clave' => self::clave($f),
                'curso_id' => (int)$f->cursoid,
                'curso_codigo' => $f->shortname,
                'curso' => $f->cursoid == SITEID ? null : format_string($f->fullname, true, ['escape' => false]),
                'general' => $f->cursoid == SITEID,
                'actividad' => format_string($f->actividad, true, ['escape' => false]),
                'archivo' => $f->filename,
            ];
            $motivo = self::motivo_omitido($f);
            // "Archivo" con varios ficheros (p. ej. un PDF con anexos): el principal tiene sortorder > 0;
            // la clave es la actividad, así que solo entra un PDF por actividad.
            if ($motivo === null && $f->modulo === 'resource') {
                if (isset($resourcevista[$f->cmid])) {
                    $motivo = 'archivo_secundario';
                } else {
                    $resourcevista[$f->cmid] = true;
                }
            }
            if ($motivo !== null) {
                $omitidos[] = $base + ['motivo' => $motivo];
                continue;
            }
            $documentos[] = $base + [
                'titulo' => self::titulo($f),
                'sha1' => $f->contenthash,
                'bytes' => (int)$f->filesize,
                'modificado' => date('c', $f->timemodified),
                'archivo_id' => (int)$f->fileid,
            ];
        }
        // El "version" cambia con cualquier cambio que le importe al tutor (contenido, nombres, visibilidad):
        // si no cambió, el tutor recibe 304 y no hace nada más.
        $contenido = ['cursos' => $cursos, 'documentos' => $documentos, 'omitidos' => $omitidos];
        return ['formato' => self::FORMATO, 'version' => sha1(json_encode($contenido))] + $contenido;
    }

    /**
     * El archivo, solo si hoy está en la lista (así la clave no sirve para bajar entregas ni otros archivos).
     *
     * @param int $fileid
     * @return \stored_file|null
     */
    public static function archivo(int $fileid): ?\stored_file {
        foreach (self::lista()['documentos'] as $d) {
            if ($d['archivo_id'] === $fileid) {
                return get_file_storage()->get_file_by_id($fileid) ?: null;
            }
        }
        return null;
    }

    /**
     * Compara la clave que manda el tutor con la configurada. Vacía = desactivado.
     *
     * @param string|null $recibida
     * @return bool
     */
    public static function clave_valida(?string $recibida): bool {
        $clave = (string)get_config('local_cee', 'tutorclave');
        return $clave !== '' && $recibida !== null && hash_equals($clave, $recibida);
    }

    /**
     * Clave de la cabecera X-Clave-Tutor.
     *
     * @return string|null
     */
    public static function clave_recibida(): ?string {
        return $_SERVER['HTTP_X_CLAVE_TUTOR'] ?? null;
    }
}
