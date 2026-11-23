<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Tema institucional del Centro de Especialización Ejecutiva (CEE).
 *
 * @package   theme_cee
 * @copyright 2026 Grupo 3 - Campus Virtual CEE
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'theme_cee';
$plugin->version   = 2026110800;
$plugin->release   = '1.0 (versión estable)';
$plugin->maturity  = MATURITY_STABLE;
$plugin->requires  = 2026100200; // Moodle 5.3 LTS.
$plugin->dependencies = ['theme_boost' => 2026100500];
