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

namespace mod_videotimeline\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\helper;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider of mod_videotimeline: the watched parts of each clip per user.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Stored and transmitted personal data.
     *
     * @param collection $collection The collection to add to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('videotimeline_progress', [
            'userid' => 'privacy:metadata:progress:userid',
            'itemid' => 'privacy:metadata:progress:itemid',
            'watchmap' => 'privacy:metadata:progress:watchmap',
            'watchedpercent' => 'privacy:metadata:progress:watchedpercent',
            'lastposition' => 'privacy:metadata:progress:lastposition',
            'timemodified' => 'privacy:metadata:progress:timemodified',
        ], 'privacy:metadata:progress');

        // Learners' browsers load the clips from the PeerTube instance, which sees their IP address.
        $collection->add_external_location_link('peertube', [
            'ipaddress' => 'privacy:metadata:peertube:ipaddress',
        ], 'privacy:metadata:peertube');

        return $collection;
    }

    /**
     * Contexts with progress of a user.
     *
     * @param int $userid User id.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $sql = "SELECT DISTINCT ctx.id
                  FROM {context} ctx
                  JOIN {course_modules} cm ON cm.id = ctx.instanceid AND ctx.contextlevel = :contextlevel
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {videotimeline_progress} p ON p.videotimelineid = cm.instance
                 WHERE p.userid = :userid";
        $contextlist = new contextlist();
        $contextlist->add_from_sql($sql, [
            'contextlevel' => CONTEXT_MODULE,
            'modname' => 'videotimeline',
            'userid' => $userid,
        ]);
        return $contextlist;
    }

    /**
     * Users with progress in a context.
     *
     * @param userlist $userlist The list to fill.
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $sql = "SELECT p.userid
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module AND m.name = :modname
                  JOIN {videotimeline_progress} p ON p.videotimelineid = cm.instance
                 WHERE cm.id = :cmid";
        $userlist->add_from_sql('userid', $sql, ['modname' => 'videotimeline', 'cmid' => $context->instanceid]);
    }

    /**
     * Export the progress of a user.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $cm = get_coursemodule_from_id('videotimeline', $context->instanceid);
            if (!$cm) {
                continue;
            }
            $sql = "SELECT p.*, i.title, i.sortorder
                      FROM {videotimeline_progress} p
                      JOIN {videotimeline_items} i ON i.id = p.itemid
                     WHERE p.videotimelineid = :videotimelineid AND p.userid = :userid
                  ORDER BY i.sortorder";
            $records = $DB->get_records_sql($sql, ['videotimelineid' => $cm->instance, 'userid' => $userid]);
            if (!$records) {
                continue;
            }
            $clips = [];
            foreach ($records as $record) {
                $clips[] = [
                    'clip' => format_string($record->title, true, ['context' => $context]),
                    'watchedpercent' => (int) $record->watchedpercent,
                    'lastposition' => (float) $record->lastposition,
                    'timemodified' => transform::datetime($record->timemodified),
                ];
            }
            $data = helper::get_context_data($context, $contextlist->get_user());
            $data->clips = $clips;
            writer::with_context($context)->export_data([], $data);
            helper::export_context_files($context, $contextlist->get_user());
        }
    }

    /**
     * Delete the progress of all users in a context.
     *
     * @param \context $context The context.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if (!$context instanceof \context_module) {
            return;
        }
        $cm = get_coursemodule_from_id('videotimeline', $context->instanceid);
        if ($cm) {
            $DB->delete_records('videotimeline_progress', ['videotimelineid' => $cm->instance]);
        }
    }

    /**
     * Delete the progress of a user in the approved contexts.
     *
     * @param approved_contextlist $contextlist Approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $cm = get_coursemodule_from_id('videotimeline', $context->instanceid);
            if ($cm) {
                $DB->delete_records('videotimeline_progress', ['videotimelineid' => $cm->instance, 'userid' => $userid]);
            }
        }
    }

    /**
     * Delete the progress of several users in a context.
     *
     * @param approved_userlist $userlist Approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        global $DB;
        $context = $userlist->get_context();
        if (!$context instanceof \context_module || !$userlist->get_userids()) {
            return;
        }
        $cm = get_coursemodule_from_id('videotimeline', $context->instanceid);
        if (!$cm) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userlist->get_userids(), SQL_PARAMS_NAMED);
        $params['videotimelineid'] = $cm->instance;
        $DB->delete_records_select('videotimeline_progress', "videotimelineid = :videotimelineid AND userid $insql", $params);
    }
}
