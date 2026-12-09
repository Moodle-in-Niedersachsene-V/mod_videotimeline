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
 * Backup structure of mod_videotimeline.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Backup structure of a video timeline.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_videotimeline_activity_structure_step extends backup_activity_structure_step {
    /**
     * Define the structure: activity, clips and (with user data) the progress per clip.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $videotimeline = new backup_nested_element('videotimeline', ['id'], [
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

        $videotimeline->add_child($items);
        $items->add_child($item);
        $item->add_child($progresses);
        $progresses->add_child($progress);

        $videotimeline->set_source_table('videotimeline', ['id' => backup::VAR_ACTIVITYID]);
        $item->set_source_table('videotimeline_items', ['videotimelineid' => backup::VAR_PARENTID], 'sortorder ASC');
        if ($userinfo) {
            $progress->set_source_table('videotimeline_progress', ['itemid' => backup::VAR_PARENTID]);
        }
        $progress->annotate_ids('user', 'userid');

        $videotimeline->annotate_files('mod_videotimeline', 'intro', null);

        return $this->prepare_activity_structure($videotimeline);
    }
}
