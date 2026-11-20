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

namespace mod_videoplaylist\local;

use context_module;
use stdClass;

/**
 * Overview for teachers: watched share of every clip per learner.
 *
 * Learners are the users with active enrolment who may view the activity but not its report.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report {
    /** @var int Share that counts as watched when the activity has no completion rule. */
    public const DEFAULT_THRESHOLD = 90;

    /**
     * Data for the report template.
     *
     * @param stdClass $videoplaylist Activity record.
     * @param stdClass|\cm_info $cm Course module.
     * @param context_module $context Activity context.
     * @param int $groupid Selected group, 0 = all.
     * @return array
     */
    public static function build(stdClass $videoplaylist, $cm, context_module $context, int $groupid): array {
        global $DB;

        $threshold = (int) $videoplaylist->completionwatchedpercent ?: self::DEFAULT_THRESHOLD;
        $items = items::get_items((int) $videoplaylist->id);

        $clips = [];
        $number = 0;
        foreach ($items as $item) {
            $number++;
            $clips[] = [
                'number' => $number,
                'title' => format_string($item->title, true, ['context' => $context]),
            ];
        }

        $users = get_enrolled_users($context, 'mod/videoplaylist:view', $groupid, 'u.*', 'u.lastname, u.firstname', 0, 0, true);
        $percents = [];
        $recordset = $DB->get_recordset('videoplaylist_progress', ['videoplaylistid' => $videoplaylist->id]);
        foreach ($recordset as $record) {
            $percents[(int) $record->userid][(int) $record->itemid] = (int) $record->watchedpercent;
        }
        $recordset->close();

        $rows = [];
        foreach ($users as $user) {
            if (has_capability('mod/videoplaylist:viewreports', $context, $user)) {
                continue;
            }
            $cells = [];
            $done = 0;
            foreach ($items as $item) {
                $percent = $percents[(int) $user->id][(int) $item->id] ?? 0;
                $watched = $percent >= $threshold;
                $done += $watched ? 1 : 0;
                $cells[] = ['percent' => $percent, 'watched' => $watched, 'started' => $percent > 0 && !$watched];
            }
            $rows[] = [
                'fullname' => fullname($user, has_capability('moodle/site:viewfullnames', $context)),
                'cells' => $cells,
                'done' => $done,
                'total' => count($items),
                'complete' => $items && $done === count($items),
            ];
        }

        return [
            'threshold' => $threshold,
            'hasclips' => !empty($clips),
            'clips' => $clips,
            'hasrows' => !empty($rows),
            'rows' => $rows,
        ];
    }
}
