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
 * Restore structure of mod_videoplaylist.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restore structure of a video playlist.
 *
 * The inserts below run inside Moodle's restore process, not in a request a user sends, so no sesskey applies.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_videoplaylist_activity_structure_step extends restore_activity_structure_step {
    /**
     * Paths of the elements to restore.
     *
     * @return array
     */
    protected function define_structure() {
        $paths = [];
        $paths[] = new restore_path_element('videoplaylist', '/activity/videoplaylist');
        $paths[] = new restore_path_element('videoplaylist_item', '/activity/videoplaylist/items/item');
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element(
                'videoplaylist_progress',
                '/activity/videoplaylist/items/item/progresses/progress'
            );
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restore the activity record.
     *
     * @param array $data Data from the backup.
     */
    protected function process_videoplaylist($data): void {
        global $DB;
        $data = (object) $data;
        $data->course = $this->get_courseid();
        // phpcs:ignore moodle.Commenting.InlineComment
        $newitemid = $DB->insert_record('videoplaylist', $data); // nosemgrep: moodle-fehlender-sesskey
        $this->apply_activity_instance($newitemid);
    }

    /**
     * Restore a clip.
     *
     * @param array $data Data from the backup.
     */
    protected function process_videoplaylist_item($data): void {
        global $DB;
        $data = (object) $data;
        $oldid = $data->id;
        $data->videoplaylistid = $this->get_new_parentid('videoplaylist');
        // phpcs:ignore moodle.Commenting.InlineComment
        $newitemid = $DB->insert_record('videoplaylist_items', $data); // nosemgrep: moodle-fehlender-sesskey
        $this->set_mapping('videoplaylist_item', $oldid, $newitemid);
    }

    /**
     * Restore the progress of a user for a clip.
     *
     * @param array $data Data from the backup.
     */
    protected function process_videoplaylist_progress($data): void {
        global $DB;
        $data = (object) $data;
        $data->videoplaylistid = $this->get_new_parentid('videoplaylist');
        $data->itemid = $this->get_new_parentid('videoplaylist_item');
        $data->userid = $this->get_mappingid('user', $data->userid);
        if (!$data->userid) {
            return;
        }
        // phpcs:ignore moodle.Commenting.InlineComment
        $DB->insert_record('videoplaylist_progress', $data); // nosemgrep: moodle-fehlender-sesskey
    }

    /**
     * Restore the files of the description.
     */
    protected function after_execute(): void {
        $this->add_related_files('mod_videoplaylist', 'intro', null);
    }
}
