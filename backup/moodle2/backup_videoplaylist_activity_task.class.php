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
 * Backup task of mod_videoplaylist.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/videoplaylist/backup/moodle2/backup_videoplaylist_stepslib.php');

/**
 * Backup task of a video playlist: one structure step with the clips and, with user data, the progress.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_videoplaylist_activity_task extends backup_activity_task {
    /**
     * No particular settings for this activity.
     */
    protected function define_my_settings(): void {
    }

    /**
     * Define the backup steps.
     */
    protected function define_my_steps(): void {
        $this->add_step(new backup_videoplaylist_activity_structure_step('videoplaylist_structure', 'videoplaylist.xml'));
    }

    /**
     * Encode links to the activity in texts.
     *
     * @param string $content Text.
     * @return string
     */
    public static function encode_content_links($content): string {
        global $CFG;
        $base = preg_quote($CFG->wwwroot, '/');
        $content = preg_replace(
            '/(' . $base . '\/mod\/videoplaylist\/index.php\?id\=)([0-9]+)/',
            '$@VIDEOPLAYLISTINDEX*$2@$',
            $content
        );
        $content = preg_replace(
            '/(' . $base . '\/mod\/videoplaylist\/view.php\?id\=)([0-9]+)/',
            '$@VIDEOPLAYLISTVIEWBYID*$2@$',
            $content
        );
        return $content;
    }
}
