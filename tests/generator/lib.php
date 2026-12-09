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
 * Data generator for mod_videotimeline.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_videotimeline_generator extends testing_module_generator {
    /**
     * Create a video timeline. A completionwatchedpercent greater than 0 enables the completion rule.
     *
     * @param array|stdClass|null $record Instance data.
     * @param array|null $options Generator options.
     * @return stdClass Activity record with cmid.
     */
    public function create_instance($record = null, ?array $options = null) {
        $record = (object) (array) $record;
        $record->completionwatchedpercent = (int) ($record->completionwatchedpercent ?? 0);
        $record->completionwatchedenabled = $record->completionwatchedpercent > 0 ? 1 : 0;
        return parent::create_instance($record, (array) $options);
    }

    /**
     * Add a clip directly to the database (without asking PeerTube).
     *
     * @param stdClass $videotimeline Activity record.
     * @param array $record Clip data; defaults: a 100 second clip that continues with the next one.
     * @return stdClass Clip record.
     */
    public function create_item(stdClass $videotimeline, array $record = []): stdClass {
        global $DB;
        $now = time();
        $item = (object) array_merge([
            'videotimelineid' => $videotimeline->id,
            'sortorder' => $DB->count_records('videotimeline_items', ['videotimelineid' => $videotimeline->id]),
            'title' => 'Clip',
            'videourl' => 'https://tube.example.org/w/9c9de5e8-0a1e-484a-b099-e80766180a6d',
            'duration' => 100,
            'transition' => 0,
            'transitiontext' => '',
            'transitiontextformat' => FORMAT_HTML,
            'timecreated' => $now,
            'timemodified' => $now,
        ], $record);
        $item->id = $DB->insert_record('videotimeline_items', $item);
        return $item;
    }
}
