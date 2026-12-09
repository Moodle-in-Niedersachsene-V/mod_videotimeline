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

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;
use mod_videotimeline\local\progress;

/**
 * Tests for the privacy provider.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_videotimeline\privacy\provider::class)]
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * The progress of a user is found, exported and deleted; other users keep theirs.
     */
    public function test_export_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $user = $generator->create_user();
        $other = $generator->create_user();
        $videotimeline = $generator->create_module('videotimeline', ['course' => $course->id]);
        $item = $generator->get_plugin_generator('mod_videotimeline')->create_item($videotimeline, ['title' => 'Intro']);
        progress::record($item, (int) $user->id, [['start' => 0, 'end' => 20]], 20, 100, 1000);
        progress::record($item, (int) $other->id, [['start' => 0, 'end' => 20]], 20, 100, 1000);
        $context = \context_module::instance($videotimeline->cmid);

        $contextlist = provider::get_contexts_for_userid((int) $user->id);
        $this->assertSame([(int) $context->id], array_map('intval', $contextlist->get_contextids()));

        $approved = new approved_contextlist($user, 'mod_videotimeline', [$context->id]);
        provider::export_user_data($approved);
        $data = writer::with_context($context)->get_data([]);
        $this->assertSame('Intro', $data->clips[0]['clip']);
        $this->assertSame(20, $data->clips[0]['watchedpercent']);

        provider::delete_data_for_user($approved);
        $this->assertFalse($DB->record_exists('videotimeline_progress', ['userid' => $user->id]));
        $this->assertTrue($DB->record_exists('videotimeline_progress', ['userid' => $other->id]));
    }
}
