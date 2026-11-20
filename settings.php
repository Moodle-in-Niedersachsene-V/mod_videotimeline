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
 * Site settings of mod_videoplaylist.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_configtextarea(
        'mod_videoplaylist/peertubehosts',
        get_string('settings_peertubehosts', 'mod_videoplaylist'),
        get_string('settings_peertubehosts_desc', 'mod_videoplaylist'),
        '',
        PARAM_RAW_TRIMMED,
        60,
        4
    ));

    $settings->add(new admin_setting_configcheckbox(
        'mod_videoplaylist/peertubep2p',
        get_string('settings_peertubep2p', 'mod_videoplaylist'),
        get_string('settings_peertubep2p_desc', 'mod_videoplaylist'),
        0
    ));
}
