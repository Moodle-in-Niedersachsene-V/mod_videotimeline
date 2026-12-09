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

namespace mod_videotimeline\external;

use core_external\external_api;

/**
 * Tests for storing watched segments through the web service.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_videotimeline\external\save_segments::class)]
final class save_segments_test extends \advanced_testcase {
    /**
     * An enrolled learner stores progress for a clip of the activity.
     */
    public function test_learner_stores_progress(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $videotimeline = $generator->create_module('videotimeline', ['course' => $course->id]);
        $item = $generator->get_plugin_generator('mod_videotimeline')->create_item($videotimeline, ['duration' => 20]);
        $this->setUser($student);

        $result = save_segments::execute((int) $videotimeline->cmid, (int) $item->id, [['start' => 0, 'end' => 10]], 10, 20);
        $result = external_api::clean_returnvalue(save_segments::execute_returns(), $result);
        $this->assertSame(50, $result['percent']);
        $this->assertSame([['start' => 0.0, 'end' => 10.0]], $result['ranges']);
    }

    /**
     * A clip of another activity is refused.
     */
    public function test_clip_of_other_activity_is_refused(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $first = $generator->create_module('videotimeline', ['course' => $course->id]);
        $second = $generator->create_module('videotimeline', ['course' => $course->id]);
        $item = $generator->get_plugin_generator('mod_videotimeline')->create_item($second);
        $this->setUser($student);

        $this->expectException(\dml_missing_record_exception::class);
        save_segments::execute((int) $first->cmid, (int) $item->id, [['start' => 0, 'end' => 10]], 10, 100);
    }

    /**
     * Users without the capability to view the activity are refused.
     */
    public function test_missing_capability(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $videotimeline = $generator->create_module('videotimeline', ['course' => $course->id]);
        $item = $generator->get_plugin_generator('mod_videotimeline')->create_item($videotimeline);
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('mod/videotimeline:view', CAP_PROHIBIT, $roleid, \context_module::instance($videotimeline->cmid));
        $this->setUser($student);

        $this->expectException(\required_capability_exception::class);
        save_segments::execute((int) $videotimeline->cmid, (int) $item->id, [['start' => 0, 'end' => 10]], 10, 100);
    }
}
