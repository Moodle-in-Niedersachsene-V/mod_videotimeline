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

use xmldb_table;

/**
 * Tests for taking over the activities of the former mod_videoplaylist.
 *
 * The tables of the former plugin are created for the test and dropped afterwards.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_videotimeline\local\legacy_migration::class)]
final class legacy_migration_test extends \advanced_testcase {
    /**
     * Create the tables of build 2026112001 of mod_videoplaylist.
     */
    private function create_legacy_tables(): void {
        global $DB;
        $dbman = $DB->get_manager();

        $table = new xmldb_table('videoplaylist');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('course', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
        $table->add_field('intro', XMLDB_TYPE_TEXT);
        $table->add_field('introformat', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('completionwatchedpercent', XMLDB_TYPE_INTEGER, '3', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $dbman->create_table($table);

        $table = new xmldb_table('videoplaylist_items');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('videoplaylistid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('title', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL);
        $table->add_field('videourl', XMLDB_TYPE_CHAR, '1333', null, XMLDB_NOTNULL);
        $table->add_field('duration', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('transition', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('transitiontext', XMLDB_TYPE_TEXT);
        $table->add_field('transitiontextformat', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $dbman->create_table($table);

        $table = new xmldb_table('videoplaylist_progress');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
        $table->add_field('videoplaylistid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('itemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
        $table->add_field('duration', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('bucketsize', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '2');
        $table->add_field('watchmap', XMLDB_TYPE_TEXT);
        $table->add_field('watchedpercent', XMLDB_TYPE_INTEGER, '3', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('lastposition', XMLDB_TYPE_NUMBER, '10, 2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $dbman->create_table($table);
    }

    /**
     * Drop the tables of the former plugin.
     */
    private function drop_legacy_tables(): void {
        global $DB;
        $dbman = $DB->get_manager();
        foreach (['videoplaylist_progress', 'videoplaylist_items', 'videoplaylist'] as $name) {
            $table = new xmldb_table($name);
            if ($dbman->table_exists($table)) {
                $dbman->drop_table($table);
            }
        }
    }

    /**
     * Without the tables of the former plugin nothing happens.
     */
    public function test_nothing_to_take_over(): void {
        $this->resetAfterTest();
        $this->assertFalse(legacy_migration::has_legacy_data());
        $this->assertSame(0, legacy_migration::run());
    }

    /**
     * A course module of the former plugin keeps its id and gets this plugin with clips, progress,
     * calendar entry and permission overrides.
     */
    public function test_activity_is_taken_over(): void {
        global $DB;
        $this->resetAfterTest();
        $this->create_legacy_tables();
        try {
            $generator = $this->getDataGenerator();
            $course = $generator->create_course();
            $user = $generator->create_user();
            $newmoduleid = (int) $DB->get_field('modules', 'id', ['name' => 'videotimeline']);
            $oldmodule = (object) ['name' => 'videoplaylist', 'visible' => 1, 'search' => ''];
            $oldmoduleid = (int) $DB->insert_record('modules', $oldmodule);

            // A course module that the former plugin owns.
            $placeholder = $generator->create_module('videotimeline', ['course' => $course->id]);
            $cmid = (int) $placeholder->cmid;
            $oldid = (int) $DB->insert_record('videoplaylist', (object) [
                'course' => $course->id,
                'name' => 'Experiment',
                'intro' => '',
                'introformat' => FORMAT_HTML,
                'completionwatchedpercent' => 80,
            ]);
            $DB->update_record('course_modules', (object) ['id' => $cmid, 'module' => $oldmoduleid, 'instance' => $oldid]);
            $first = (int) $DB->insert_record('videoplaylist_items', (object) [
                'videoplaylistid' => $oldid, 'sortorder' => 0, 'title' => 'Intro',
                'videourl' => 'https://tube.example.org/w/abc', 'duration' => 60,
            ]);
            $DB->insert_record('videoplaylist_items', (object) [
                'videoplaylistid' => $oldid, 'sortorder' => 1, 'title' => 'Task', 'transition' => 1,
                'videourl' => 'https://tube.example.org/w/def', 'duration' => 90,
            ]);
            $DB->insert_record('videoplaylist_progress', (object) [
                'videoplaylistid' => $oldid, 'itemid' => $first, 'userid' => $user->id,
                'duration' => 60, 'watchmap' => 'AQ==', 'watchedpercent' => 55, 'lastposition' => 33,
            ]);
            $DB->insert_record('event', (object) [
                'name' => 'Expected', 'description' => '', 'uuid' => '',
                'modulename' => 'videoplaylist', 'instance' => $oldid,
                'courseid' => $course->id, 'eventtype' => 'expectcompletionon', 'timestart' => time(),
            ]);
            $context = \context_module::instance($cmid);
            $studentrole = (int) $DB->get_field('role', 'id', ['shortname' => 'student']);
            $DB->insert_record('role_capabilities', (object) [
                'contextid' => $context->id, 'roleid' => $studentrole, 'capability' => 'mod/videoplaylist:view',
                'permission' => CAP_PROHIBIT, 'timemodified' => time(), 'modifierid' => 0,
            ]);

            $this->assertTrue(legacy_migration::has_legacy_data());
            $this->assertSame(1, legacy_migration::run());

            $cm = $DB->get_record('course_modules', ['id' => $cmid], '*', MUST_EXIST);
            $this->assertSame($newmoduleid, (int) $cm->module);
            $activity = $DB->get_record('videotimeline', ['id' => $cm->instance], '*', MUST_EXIST);
            $this->assertSame('Experiment', $activity->name);
            $this->assertSame(80, (int) $activity->completionwatchedpercent);

            $items = array_values(items::get_items((int) $activity->id));
            $this->assertSame(['Intro', 'Task'], array_map(fn($item) => $item->title, $items));
            $this->assertSame(items::TRANSITION_STOP, (int) $items[1]->transition);

            $progress = progress::get((int) $items[0]->id, (int) $user->id);
            $this->assertSame(55, (int) $progress->watchedpercent);
            $this->assertSame((int) $activity->id, (int) $progress->videotimelineid);

            $event = $DB->get_record('event', ['eventtype' => 'expectcompletionon', 'courseid' => $course->id]);
            $this->assertSame('videotimeline', $event->modulename);
            $this->assertSame((int) $activity->id, (int) $event->instance);

            $this->assertTrue($DB->record_exists('role_capabilities', [
                'contextid' => $context->id, 'roleid' => $studentrole, 'capability' => 'mod/videotimeline:view',
                'permission' => CAP_PROHIBIT,
            ]));

            // A second run finds no course module of the former plugin any more.
            $this->assertSame(0, legacy_migration::run());
        } finally {
            $this->drop_legacy_tables();
        }
    }
}
