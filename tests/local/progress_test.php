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

/**
 * Tests for the measurement of watched parts per clip.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_videotimeline\local\progress::class)]
final class progress_test extends \advanced_testcase {
    /**
     * Buckets count when a segment covers at least half of them; the share is rounded down.
     */
    public function test_apply_segments_and_percent(): void {
        // A 10 second clip has 5 buckets of 2 seconds.
        $counts = progress::apply_segments([], [['start' => 0.0, 'end' => 3.0]], 10.0);
        $this->assertSame([1, 1, 0, 0, 0], $counts);
        $this->assertSame(40, progress::percent($counts));
        $this->assertSame([[0.0, 4.0]], progress::ranges($counts, 10.0));
        $this->assertSame($counts, progress::decode(progress::encode($counts)));
    }

    /**
     * A report cannot contain more video time than could have played since the previous one.
     */
    public function test_record_limits_reported_time(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $user = $generator->create_user();
        $videotimeline = $generator->create_module('videotimeline', ['course' => $course->id]);
        $item = $generator->get_plugin_generator('mod_videotimeline')->create_item($videotimeline, ['duration' => 100]);

        // First report: at most FIRST_REPORT seconds count, even if the whole clip is claimed.
        $record = progress::record($item, (int) $user->id, [['start' => 0, 'end' => 100]], 100, 100, 1000);
        $this->assertSame(progress::FIRST_REPORT, (int) $record->watchedpercent);

        // Forty seconds later another 40 * MAX_RATE + TOLERANCE seconds are accepted.
        $record = progress::record($item, (int) $user->id, [['start' => 30, 'end' => 100]], 100, 100, 1040);
        $this->assertSame(100, (int) $record->watchedpercent);
        $this->assertSame(100.0, (float) $record->lastposition);
    }

    /**
     * Every clip must reach the threshold; an activity without clips is never complete.
     */
    public function test_all_watched(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $user = $generator->create_user();
        $videotimeline = $generator->create_module('videotimeline', ['course' => $course->id]);
        $this->assertFalse(progress::all_watched((int) $videotimeline->id, (int) $user->id, 90));

        $plugingenerator = $generator->get_plugin_generator('mod_videotimeline');
        $first = $plugingenerator->create_item($videotimeline, ['duration' => 20]);
        $second = $plugingenerator->create_item($videotimeline, ['duration' => 20]);
        progress::record($first, (int) $user->id, [['start' => 0, 'end' => 20]], 20, 20, 1000);
        $this->assertFalse(progress::all_watched((int) $videotimeline->id, (int) $user->id, 90));

        progress::record($second, (int) $user->id, [['start' => 0, 'end' => 20]], 20, 20, 1000);
        $this->assertTrue(progress::all_watched((int) $videotimeline->id, (int) $user->id, 90));
    }
}
