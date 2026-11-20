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

/**
 * Tests for sorting and deleting clips.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\mod_videoplaylist\local\items::class)]
final class items_test extends \advanced_testcase {
    /**
     * A new order is stored; a list that does not contain every clip is refused.
     */
    public function test_reorder(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $videoplaylist = $generator->create_module('videoplaylist', ['course' => $course->id]);
        $context = \context_module::instance($videoplaylist->cmid);
        $plugingenerator = $generator->get_plugin_generator('mod_videoplaylist');
        $a = $plugingenerator->create_item($videoplaylist, ['title' => 'A']);
        $b = $plugingenerator->create_item($videoplaylist, ['title' => 'B']);
        $c = $plugingenerator->create_item($videoplaylist, ['title' => 'C']);

        items::reorder($videoplaylist, [$c->id, $a->id, $b->id], $context);
        $titles = array_values(array_map(fn($item) => $item->title, items::get_items((int) $videoplaylist->id)));
        $this->assertSame(['C', 'A', 'B'], $titles);

        $this->expectException(\invalid_parameter_exception::class);
        items::reorder($videoplaylist, [$c->id, $a->id], $context);
    }

    /**
     * Deleting a clip removes its progress and closes the gap in the order.
     */
    public function test_delete(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $user = $generator->create_user();
        $videoplaylist = $generator->create_module('videoplaylist', ['course' => $course->id]);
        $context = \context_module::instance($videoplaylist->cmid);
        $plugingenerator = $generator->get_plugin_generator('mod_videoplaylist');
        $a = $plugingenerator->create_item($videoplaylist, ['title' => 'A']);
        $b = $plugingenerator->create_item($videoplaylist, ['title' => 'B']);
        progress::record($a, (int) $user->id, [['start' => 0, 'end' => 20]], 20, 100, 1000);

        items::delete($a, $context);
        $this->assertFalse($DB->record_exists('videoplaylist_progress', ['itemid' => $a->id]));
        $remaining = items::get_items((int) $videoplaylist->id);
        $this->assertSame([(int) $b->id], array_map('intval', array_keys($remaining)));
        $this->assertSame(0, (int) $remaining[$b->id]->sortorder);
    }
}
