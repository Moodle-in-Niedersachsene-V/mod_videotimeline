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
 * Backup structure of mod_videoplaylist.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Backup structure of a video playlist.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_videoplaylist_activity_structure_step extends backup_activity_structure_step {
    /**
     * Define the structure: activity, clips and (with user data) the progress per clip.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $videoplaylist = new backup_nested_element('videoplaylist', ['id'], [
            'name', 'intro', 'introformat', 'completionwatchedpercent', 'timecreated', 'timemodified',
        ]);
        $items = new backup_nested_element('items');
        $item = new backup_nested_element('item', ['id'], [
            'sortorder', 'title', 'videourl', 'duration', 'transition', 'transitiontext', 'transitiontextformat',
            'timecreated', 'timemodified',
        ]);
        $progresses = new backup_nested_element('progresses');
        $progress = new backup_nested_element('progress', ['id'], [
            'userid', 'duration', 'bucketsize', 'watchmap', 'watchedpercent', 'lastposition', 'timecreated', 'timemodified',
        ]);

        $videoplaylist->add_child($items);
        $items->add_child($item);
        $item->add_child($progresses);
        $progresses->add_child($progress);

        $videoplaylist->set_source_table('videoplaylist', ['id' => backup::VAR_ACTIVITYID]);
        $item->set_source_table('videoplaylist_items', ['videoplaylistid' => backup::VAR_PARENTID], 'sortorder ASC');
        if ($userinfo) {
            $progress->set_source_table('videoplaylist_progress', ['itemid' => backup::VAR_PARENTID]);
        }
        $progress->annotate_ids('user', 'userid');

        $videoplaylist->annotate_files('mod_videoplaylist', 'intro', null);

        return $this->prepare_activity_structure($videoplaylist);
    }
}
