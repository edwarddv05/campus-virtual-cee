<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Hooks del plugin.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    // Chat del tutor IA en todas las páginas de quien inició sesión.
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_cee\hook_callbacks::class, 'widget_tutor'],
    ],
];
