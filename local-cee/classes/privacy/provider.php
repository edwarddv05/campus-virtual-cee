<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

namespace local_cee\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;

/**
 * Datos personales: solo una preferencia por curso con el resultado del estudiante.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\user_preference_provider {

    public static function get_metadata(collection $collection): collection {
        $collection->add_user_preference('local_cee_resultado_', 'privacy:metadata:preference:resultado');
        return $collection;
    }

    public static function export_user_preferences(int $userid) {
        foreach (get_user_preferences(null, null, $userid) as $nombre => $valor) {
            if (str_starts_with($nombre, \local_cee\observer::PREF_RESULTADO)) {
                writer::export_user_preference('local_cee', $nombre, $valor,
                    get_string('privacy:metadata:preference:resultado', 'local_cee'));
            }
        }
    }
}
