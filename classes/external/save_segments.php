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

namespace mod_videoplaylist\external;

use context_module;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_videoplaylist\local\items;
use mod_videoplaylist\local\progress;

/**
 * Store the parts of a clip the current user has watched.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_segments extends external_api {
    /** @var int Maximum number of segments per report. */
    private const MAX_SEGMENTS = 200;

    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id'),
            'itemid' => new external_value(PARAM_INT, 'Clip id'),
            'segments' => new external_multiple_structure(
                new external_single_structure([
                    'start' => new external_value(PARAM_FLOAT, 'Start of the watched segment in seconds'),
                    'end' => new external_value(PARAM_FLOAT, 'End of the watched segment in seconds'),
                ]),
                'Watched segments since the last report',
                VALUE_DEFAULT,
                []
            ),
            'position' => new external_value(PARAM_FLOAT, 'Current playback position in seconds'),
            'duration' => new external_value(PARAM_FLOAT, 'Duration reported by the player in seconds'),
        ]);
    }

    /**
     * Store the segments.
     *
     * Guests are not recorded: they all share one account.
     *
     * @param int $cmid Course module id.
     * @param int $itemid Clip id.
     * @param array $segments Watched segments.
     * @param float $position Current position.
     * @param float $duration Duration reported by the player.
     * @return array
     */
    public static function execute(int $cmid, int $itemid, array $segments, float $position, float $duration): array {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'itemid' => $itemid,
            'segments' => $segments,
            'position' => $position,
            'duration' => $duration,
        ]);
        $cm = get_coursemodule_from_id('videoplaylist', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/videoplaylist:view', $context);

        $item = items::get_item($params['itemid'], (int) $cm->instance);
        if (isguestuser() || !isloggedin()) {
            return ['percent' => 0, 'ranges' => []];
        }

        $before = progress::get((int) $item->id, (int) $USER->id);
        $record = progress::record(
            $item,
            (int) $USER->id,
            array_slice($params['segments'], 0, self::MAX_SEGMENTS),
            $params['position'],
            $params['duration']
        );

        // Completion only changes when this clip crosses the threshold.
        $threshold = (int) $DB->get_field('videoplaylist', 'completionwatchedpercent', ['id' => $cm->instance]);
        $old = $before ? (int) $before->watchedpercent : 0;
        if ($threshold > 0 && $old < $threshold && (int) $record->watchedpercent >= $threshold) {
            $course = get_course($cm->course);
            $completion = new \completion_info($course);
            if ($completion->is_enabled($cm) == COMPLETION_TRACKING_AUTOMATIC) {
                $completion->update_state($cm, COMPLETION_UNKNOWN, (int) $USER->id);
            }
        }

        $ranges = progress::ranges(progress::decode($record->watchmap), (float) $record->duration);
        return [
            'percent' => (int) $record->watchedpercent,
            'ranges' => array_map(fn($range) => ['start' => $range[0], 'end' => $range[1]], $ranges),
        ];
    }

    /**
     * Return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'percent' => new external_value(PARAM_INT, 'Watched share of the clip in percent'),
            'ranges' => new external_multiple_structure(new external_single_structure([
                'start' => new external_value(PARAM_FLOAT, 'Start of a watched range'),
                'end' => new external_value(PARAM_FLOAT, 'End of a watched range'),
            ])),
        ]);
    }
}
