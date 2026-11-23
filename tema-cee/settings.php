<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Ajustes del tema CEE.
 *
 * @package   theme_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $setting = new admin_setting_configcolourpicker('theme_cee/brandcolor',
        get_string('brandcolor', 'theme_cee'), get_string('brandcolor_desc', 'theme_cee'), '#8c1028');
    $setting->set_updatedcallback('theme_reset_all_caches');
    $settings->add($setting);
}
