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

namespace mod_videotimeline\event;

/**
 * A clip was deleted from a video timeline.
 *
 * The other data holds the id of the activity as videotimelineid.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class item_deleted extends \core\event\base {
    /**
     * Init method.
     */
    protected function init(): void {
        $this->data['objecttable'] = 'videotimeline_items';
        $this->data['crud'] = 'd';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name(): string {
        return get_string('eventitemdeleted', 'mod_videotimeline');
    }

    /**
     * Description for the logs.
     *
     * @return string
     */
    public function get_description(): string {
        return "The user with id '$this->userid' deleted a clip with id '$this->objectid' " .
            "in the video timeline with course module id '$this->contextinstanceid'.";
    }

    /**
     * Link to the timeline page.
     *
     * @return \moodle_url
     */
    public function get_url(): \moodle_url {
        return new \moodle_url('/mod/videotimeline/edit.php', ['cmid' => $this->contextinstanceid]);
    }

    /**
     * Check the data of the event.
     */
    protected function validate_data(): void {
        parent::validate_data();
        if (!isset($this->other['videotimelineid'])) {
            throw new \coding_exception('The videotimelineid must be set in other.');
        }
    }

    /**
     * Object id mapping for backup and restore.
     *
     * @return array
     */
    public static function get_objectid_mapping(): array {
        return ['db' => 'videotimeline_items', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Mapping of the other data for backup and restore.
     *
     * @return array
     */
    public static function get_other_mapping(): array {
        return ['videotimelineid' => ['db' => 'videotimeline', 'restore' => 'videotimeline']];
    }
}
