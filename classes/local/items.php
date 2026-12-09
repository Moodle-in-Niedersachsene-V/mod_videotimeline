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

namespace mod_videotimeline\local;

use context_module;
use stdClass;

/**
 * The clips on the timeline of a video timeline: create, change, sort, delete and export for the player.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class items {
    /** @var int After the clip the next clip starts. */
    public const TRANSITION_CONTINUE = 0;

    /** @var int After the clip playback stops and the text of the clip is shown. */
    public const TRANSITION_STOP = 1;

    /** @var int Most clips on one timeline. */
    public const MAX_ITEMS = 100;

    /**
     * Clips of an activity in timeline order.
     *
     * @param int $videotimelineid Activity id.
     * @return stdClass[] Records indexed by id.
     */
    public static function get_items(int $videotimelineid): array {
        global $DB;
        return $DB->get_records('videotimeline_items', ['videotimelineid' => $videotimelineid], 'sortorder ASC, id ASC');
    }

    /**
     * One clip of an activity.
     *
     * @param int $itemid Clip id.
     * @param int $videotimelineid Activity id the clip must belong to.
     * @return stdClass
     */
    public static function get_item(int $itemid, int $videotimelineid): stdClass {
        global $DB;
        return $DB->get_record(
            'videotimeline_items',
            ['id' => $itemid, 'videotimelineid' => $videotimelineid],
            '*',
            MUST_EXIST
        );
    }

    /**
     * Add a clip at the end of the timeline.
     *
     * @param stdClass $videotimeline Activity record.
     * @param stdClass $data Form data: videourl, title, transition, transitiontext (editor array).
     * @param context_module $context Activity context.
     * @return int New clip id.
     */
    public static function create(stdClass $videotimeline, stdClass $data, context_module $context): int {
        global $DB;
        $count = $DB->count_records('videotimeline_items', ['videotimelineid' => $videotimeline->id]);
        if ($count >= self::MAX_ITEMS) {
            throw new \moodle_exception('errortoomanyclips', 'mod_videotimeline', '', self::MAX_ITEMS);
        }
        $now = time();
        $record = self::normalise($data, $count + 1);
        $record->videotimelineid = $videotimeline->id;
        $record->sortorder = $count;
        $record->timecreated = $now;
        $record->timemodified = $now;
        $record->id = $DB->insert_record('videotimeline_items', $record);

        $event = \mod_videotimeline\event\item_created::create([
            'objectid' => $record->id,
            'context' => $context,
            'other' => ['videotimelineid' => (int) $videotimeline->id],
        ]);
        $event->add_record_snapshot('videotimeline_items', $record);
        $event->trigger();
        return (int) $record->id;
    }

    /**
     * Change a clip.
     *
     * @param stdClass $item Stored clip.
     * @param stdClass $data Form data: videourl, title, transition, transitiontext (editor array).
     * @param context_module $context Activity context.
     */
    public static function update(stdClass $item, stdClass $data, context_module $context): void {
        global $DB;
        $record = self::normalise($data, (int) $item->sortorder + 1);
        $record->id = $item->id;
        $record->timemodified = time();
        $DB->update_record('videotimeline_items', $record);

        // Progress measured for another video does not belong to the new one.
        if ($record->videourl !== $item->videourl) {
            $DB->delete_records('videotimeline_progress', ['itemid' => $item->id]);
        }

        $event = \mod_videotimeline\event\item_updated::create([
            'objectid' => $item->id,
            'context' => $context,
            'other' => ['videotimelineid' => (int) $item->videotimelineid],
        ]);
        $event->trigger();
    }

    /**
     * Delete a clip and the progress of all users for it, and close the gap in the order.
     *
     * @param stdClass $item Stored clip.
     * @param context_module $context Activity context.
     */
    public static function delete(stdClass $item, context_module $context): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $DB->delete_records('videotimeline_progress', ['itemid' => $item->id]);
        $DB->delete_records('videotimeline_items', ['id' => $item->id]);
        $position = 0;
        foreach (self::get_items((int) $item->videotimelineid) as $remaining) {
            if ((int) $remaining->sortorder !== $position) {
                $DB->set_field('videotimeline_items', 'sortorder', $position, ['id' => $remaining->id]);
            }
            $position++;
        }
        $transaction->allow_commit();

        $event = \mod_videotimeline\event\item_deleted::create([
            'objectid' => $item->id,
            'context' => $context,
            'other' => ['videotimelineid' => (int) $item->videotimelineid],
        ]);
        $event->add_record_snapshot('videotimeline_items', $item);
        $event->trigger();
    }

    /**
     * Store a new order of the clips.
     *
     * @param stdClass $videotimeline Activity record.
     * @param int[] $itemids All clip ids of the activity in the new order.
     * @param context_module $context Activity context.
     */
    public static function reorder(stdClass $videotimeline, array $itemids, context_module $context): void {
        global $DB;
        $itemids = array_map('intval', $itemids);
        $current = array_map('intval', array_keys(self::get_items((int) $videotimeline->id)));
        $sortedrequest = $itemids;
        sort($sortedrequest);
        sort($current);
        if ($sortedrequest !== $current) {
            throw new \invalid_parameter_exception('The list must contain every clip of the activity exactly once.');
        }
        $transaction = $DB->start_delegated_transaction();
        foreach ($itemids as $position => $itemid) {
            $DB->set_field('videotimeline_items', 'sortorder', $position, ['id' => $itemid]);
        }
        $transaction->allow_commit();

        $event = \mod_videotimeline\event\items_reordered::create([
            'objectid' => $videotimeline->id,
            'context' => $context,
        ]);
        $event->trigger();
    }

    /**
     * Turn form data into the stored fields of a clip.
     *
     * The title falls back to the title of the PeerTube video, then to "Clip n". The length comes from
     * PeerTube (the form check asked already; the answer is reused within the request).
     *
     * @param stdClass $data Form data.
     * @param int $number Number of the clip on the timeline (for the fallback title).
     * @return stdClass
     */
    private static function normalise(stdClass $data, int $number): stdClass {
        $record = new stdClass();
        $record->videourl = trim((string) $data->videourl);
        $info = ['duration' => 0, 'name' => ''];
        $video = peertube::get_allowed_video($record->videourl);
        if ($video) {
            $info = peertube::fetch_video_info($video['origin'], $video['id']);
        }
        $title = trim((string) ($data->title ?? ''));
        if ($title === '') {
            $title = $info['name'] !== '' ? $info['name'] : get_string('clipnumber', 'mod_videotimeline', $number);
        }
        $record->title = \core_text::substr($title, 0, 255);
        $record->duration = (int) $info['duration'];
        $record->transition = ((int) ($data->transition ?? 0)) === self::TRANSITION_STOP
            ? self::TRANSITION_STOP : self::TRANSITION_CONTINUE;
        $editor = $data->transitiontext ?? ['text' => '', 'format' => FORMAT_HTML];
        $record->transitiontext = is_array($editor) ? (string) ($editor['text'] ?? '') : (string) $editor;
        $record->transitiontextformat = is_array($editor) ? (int) ($editor['format'] ?? FORMAT_HTML) : FORMAT_HTML;
        return $record;
    }

    /**
     * Data of the clips for the player and the timeline.
     *
     * @param stdClass[] $items Clips in timeline order.
     * @param context_module $context Activity context.
     * @return array List of clips.
     */
    public static function export_for_player(array $items, context_module $context): array {
        $result = [];
        $number = 0;
        foreach ($items as $item) {
            $number++;
            $video = peertube::get_allowed_video((string) $item->videourl);
            $result[] = [
                'id' => (int) $item->id,
                'number' => $number,
                'title' => format_string($item->title, true, ['context' => $context]),
                // Unescaped title for the JavaScript, which only ever sets it as text.
                'titletext' => format_string($item->title, true, ['context' => $context, 'escape' => false]),
                'playable' => $video !== null,
                'embedurl' => $video ? peertube::build_embed_url($video['origin'], $video['id']) : '',
                'origin' => $video ? $video['origin'] : '',
                'duration' => (int) $item->duration,
                'stop' => (int) $item->transition === self::TRANSITION_STOP,
                'transitiontext' => format_text(
                    (string) $item->transitiontext,
                    (int) $item->transitiontextformat,
                    ['context' => $context]
                ),
            ];
        }
        return $result;
    }
}
