<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Ajustes del plugin: clave con la que el tutor IA lee los materiales.
 *
 * @package   local_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_cee', get_string('pluginname', 'local_cee'));
    $ADMIN->add('localplugins', $settings);
    $settings->add(new admin_setting_heading('local_cee/tutor', get_string('tutor', 'local_cee'),
        get_string('tutor_desc', 'local_cee')));
    $settings->add(new admin_setting_configpasswordunmask('local_cee/tutorclave',
        get_string('tutorclave', 'local_cee'), get_string('tutorclave_desc', 'local_cee'), ''));
    $settings->add(new admin_setting_configtext('local_cee/tutorwidget',
        get_string('tutorwidget', 'local_cee'), get_string('tutorwidget_desc', 'local_cee'),
        '/tutor/widget/tutor-cee.js', PARAM_RAW_TRIMMED));
    $settings->add(new admin_setting_configtext('local_cee/tutorapi',
        get_string('tutorapi', 'local_cee'), get_string('tutorapi_desc', 'local_cee'), '/tutor/api', PARAM_RAW_TRIMMED));

    $ADMIN->add('localplugins', new admin_externalpage('local_cee_tutor',
        get_string('tutormateriales', 'local_cee'), new moodle_url('/local/cee/tutor/estado.php')));
}
