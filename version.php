<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Plugin version and other meta-data are defined here.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @author      Moodle in Niedersachsen e. V.
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version    = 2026112001;
$plugin->requires   = 2025100600; // Moodle 5.1.
$plugin->supported  = [501, 503];
$plugin->component  = 'mod_videoplaylist';
$plugin->maturity   = MATURITY_BETA;
$plugin->release    = '2026112001';
$plugin->maintainer = 'Moodle in Niedersachsen e. V.';
