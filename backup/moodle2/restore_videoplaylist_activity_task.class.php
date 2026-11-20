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
 * Restore task of mod_videoplaylist.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/videoplaylist/backup/moodle2/restore_videoplaylist_stepslib.php');

/**
 * Restore task of a video playlist.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_videoplaylist_activity_task extends restore_activity_task {
    /**
     * No particular settings for this activity.
     */
    protected function define_my_settings(): void {
    }

    /**
     * Define the restore steps.
     */
    protected function define_my_steps(): void {
        $this->add_step(new restore_videoplaylist_activity_structure_step('videoplaylist_structure', 'videoplaylist.xml'));
    }

    /**
     * Texts that may contain encoded links.
     *
     * @return array
     */
    public static function define_decode_contents(): array {
        return [
            new restore_decode_content('videoplaylist', ['intro'], 'videoplaylist'),
            new restore_decode_content('videoplaylist_items', ['transitiontext'], 'videoplaylist_item'),
        ];
    }

    /**
     * Rules to decode the links.
     *
     * @return array
     */
    public static function define_decode_rules(): array {
        return [
            new restore_decode_rule('VIDEOPLAYLISTVIEWBYID', '/mod/videoplaylist/view.php?id=$1', 'course_module'),
            new restore_decode_rule('VIDEOPLAYLISTINDEX', '/mod/videoplaylist/index.php?id=$1', 'course'),
        ];
    }

    /**
     * Log rules of the activity.
     *
     * @return array
     */
    public static function define_restore_log_rules(): array {
        return [
            new restore_log_rule('videoplaylist', 'view', 'view.php?id={course_module}', '{videoplaylist}'),
        ];
    }

    /**
     * Log rules of the course.
     *
     * @return array
     */
    public static function define_restore_log_rules_for_course(): array {
        return [
            new restore_log_rule('videoplaylist', 'view all', 'index.php?id={course}', null),
        ];
    }
}
