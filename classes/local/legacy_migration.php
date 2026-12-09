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

use stdClass;

/**
 * Takes over the activities of the former mod_videoplaylist (build 2026112001 of Moodle in Niedersachsen e. V.).
 *
 * The plugin was renamed because the Moodle plugins directory has a different plugin of that name. The data
 * of the former plugin is copied into the tables of this plugin, and the existing course modules are switched
 * to this plugin. The course module keeps its id, so its context, position in the course, restrictions,
 * completion states of the learners and permission overrides stay as they are.
 *
 * The site settings of the former plugin are copied as well.
 *
 * Moodle has no API to change the module type of a course module, so this class writes course_modules,
 * files and event directly (coding standard D1, reason stated here). The tables of the former plugin are
 * left untouched; they go when that plugin is uninstalled.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class legacy_migration {
    /** @var string Module name of the former plugin. */
    public const LEGACY_MODULE = 'videoplaylist';

    /** @var string[] Capabilities whose overrides in the activity contexts are taken over. */
    private const CAPABILITIES = ['view', 'manage', 'viewreports'];

    /**
     * Whether the database holds data of the former plugin in its own structure.
     *
     * The marketplace plugin of the same name uses other tables (videoplaylist_videos); only the structure of
     * build 2026112001 (videoplaylist_items with videourl, videoplaylist with completionwatchedpercent) is taken over.
     *
     * @return bool
     */
    public static function has_legacy_data(): bool {
        global $DB;
        $dbman = $DB->get_manager();
        $activity = new \xmldb_table('videoplaylist');
        $items = new \xmldb_table('videoplaylist_items');
        $progress = new \xmldb_table('videoplaylist_progress');
        return $dbman->table_exists($activity)
            && $dbman->table_exists($items)
            && $dbman->table_exists($progress)
            && $dbman->field_exists($activity, new \xmldb_field('completionwatchedpercent'))
            && $dbman->field_exists($items, new \xmldb_field('videourl'))
            && $dbman->field_exists($progress, new \xmldb_field('watchmap'));
    }

    /**
     * Take over every course module of the former plugin.
     *
     * @return int Number of activities taken over.
     */
    public static function run(): int {
        global $DB;
        if (!self::has_legacy_data()) {
            return 0;
        }
        self::migrate_settings();
        $oldmoduleid = $DB->get_field('modules', 'id', ['name' => self::LEGACY_MODULE]);
        $newmoduleid = $DB->get_field('modules', 'id', ['name' => 'videotimeline'], MUST_EXIST);
        if (!$oldmoduleid) {
            return 0;
        }

        $sql = "SELECT cm.id AS cmid, cm.course AS cmcourse, v.*
                  FROM {course_modules} cm
                  JOIN {videoplaylist} v ON v.id = cm.instance
                 WHERE cm.module = :moduleid
              ORDER BY cm.id";
        $activities = $DB->get_records_sql($sql, ['moduleid' => $oldmoduleid]);
        if (!$activities) {
            return 0;
        }

        $courses = [];
        $transaction = $DB->start_delegated_transaction();
        foreach ($activities as $activity) {
            self::migrate_activity($activity, (int) $newmoduleid);
            $courses[(int) $activity->cmcourse] = true;
        }
        $transaction->allow_commit();

        foreach (array_keys($courses) as $courseid) {
            rebuild_course_cache($courseid, true);
        }
        return count($activities);
    }

    /**
     * Take over the site settings of the former plugin (allowed PeerTube instances, peer-to-peer).
     */
    private static function migrate_settings(): void {
        foreach (['peertubehosts', 'peertubep2p'] as $name) {
            $value = get_config('mod_' . self::LEGACY_MODULE, $name);
            if ($value !== false && get_config('mod_videotimeline', $name) === false) {
                set_config($name, $value, 'mod_videotimeline');
            }
        }
    }

    /**
     * Copy one activity with its clips and progress and switch its course module.
     *
     * @param stdClass $old Record of the former activity with cmid and cmcourse.
     * @param int $newmoduleid Id of this module in the modules table.
     */
    private static function migrate_activity(stdClass $old, int $newmoduleid): void {
        global $DB;

        $newid = $DB->insert_record('videotimeline', (object) [
            'course' => $old->cmcourse,
            'name' => $old->name,
            'intro' => $old->intro,
            'introformat' => $old->introformat,
            'completionwatchedpercent' => $old->completionwatchedpercent,
            'timecreated' => $old->timecreated,
            'timemodified' => $old->timemodified,
        ]);

        $itemmap = [];
        $items = $DB->get_records('videoplaylist_items', ['videoplaylistid' => $old->id], 'sortorder ASC, id ASC');
        foreach ($items as $item) {
            $itemmap[(int) $item->id] = $DB->insert_record('videotimeline_items', (object) [
                'videotimelineid' => $newid,
                'sortorder' => $item->sortorder,
                'title' => $item->title,
                'videourl' => $item->videourl,
                'duration' => $item->duration,
                'transition' => $item->transition,
                'transitiontext' => $item->transitiontext,
                'transitiontextformat' => $item->transitiontextformat,
                'timecreated' => $item->timecreated,
                'timemodified' => $item->timemodified,
            ]);
        }

        $recordset = $DB->get_recordset('videoplaylist_progress', ['videoplaylistid' => $old->id]);
        foreach ($recordset as $progress) {
            if (!isset($itemmap[(int) $progress->itemid])) {
                continue;
            }
            $DB->insert_record('videotimeline_progress', (object) [
                'videotimelineid' => $newid,
                'itemid' => $itemmap[(int) $progress->itemid],
                'userid' => $progress->userid,
                'duration' => $progress->duration,
                'bucketsize' => $progress->bucketsize,
                'watchmap' => $progress->watchmap,
                'watchedpercent' => $progress->watchedpercent,
                'lastposition' => $progress->lastposition,
                'timecreated' => $progress->timecreated,
                'timemodified' => $progress->timemodified,
            ]);
        }
        $recordset->close();

        // The course module stays; only its module type and instance change.
        $DB->update_record('course_modules', (object) [
            'id' => $old->cmid,
            'module' => $newmoduleid,
            'instance' => $newid,
        ]);

        $context = \context_module::instance((int) $old->cmid);
        self::migrate_files((int) $context->id);
        self::migrate_overrides((int) $context->id);

        // Calendar entries (expected completion date), changed by id so that no other activity is touched.
        $eventids = $DB->get_fieldset_select(
            'event',
            'id',
            'modulename = :modulename AND instance = :instance',
            ['modulename' => self::LEGACY_MODULE, 'instance' => $old->id]
        );
        foreach ($eventids as $eventid) {
            $DB->update_record('event', (object) ['id' => $eventid, 'modulename' => 'videotimeline', 'instance' => $newid]);
        }
    }

    /**
     * Move the files of the description to this component; the path name hash contains the component.
     *
     * @param int $contextid Activity context.
     */
    private static function migrate_files(int $contextid): void {
        global $DB;
        $files = $DB->get_records('files', ['contextid' => $contextid, 'component' => 'mod_' . self::LEGACY_MODULE]);
        foreach ($files as $file) {
            $DB->update_record('files', (object) [
                'id' => $file->id,
                'component' => 'mod_videotimeline',
                'pathnamehash' => \file_storage::get_pathname_hash(
                    $contextid,
                    'mod_videotimeline',
                    $file->filearea,
                    $file->itemid,
                    $file->filepath,
                    $file->filename
                ),
            ]);
        }
    }

    /**
     * Take over role overrides of the former capabilities in the activity context.
     *
     * @param int $contextid Activity context.
     */
    private static function migrate_overrides(int $contextid): void {
        global $DB;
        foreach (self::CAPABILITIES as $name) {
            $overrides = $DB->get_records('role_capabilities', [
                'contextid' => $contextid,
                'capability' => 'mod/' . self::LEGACY_MODULE . ':' . $name,
            ]);
            foreach ($overrides as $override) {
                // The capabilities of this plugin are registered only after install.php, so assign_capability()
                // cannot be used yet; the override row is written directly.
                $newcapability = 'mod/videotimeline:' . $name;
                $exists = $DB->record_exists('role_capabilities', [
                    'contextid' => $contextid,
                    'roleid' => $override->roleid,
                    'capability' => $newcapability,
                ]);
                if (!$exists) {
                    $DB->insert_record('role_capabilities', (object) [
                        'contextid' => $contextid,
                        'roleid' => $override->roleid,
                        'capability' => $newcapability,
                        'permission' => $override->permission,
                        'timemodified' => time(),
                        'modifierid' => $override->modifierid,
                    ]);
                }
            }
        }
    }
}
