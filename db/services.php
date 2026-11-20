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
 * External functions of mod_videoplaylist.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'mod_videoplaylist_save_segments' => [
        'classname' => 'mod_videoplaylist\external\save_segments',
        'methodname' => 'execute',
        'description' => 'Store the parts of a clip the current user has watched.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/videoplaylist:view',
    ],
    'mod_videoplaylist_reorder_items' => [
        'classname' => 'mod_videoplaylist\external\reorder_items',
        'methodname' => 'execute',
        'description' => 'Store the order of the clips on the timeline.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/videoplaylist:manage',
    ],
];
