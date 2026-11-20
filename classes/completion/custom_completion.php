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

namespace mod_videoplaylist\completion;

use core_completion\activity_custom_completion;
use mod_videoplaylist\local\progress;

/**
 * Completion rule of mod_videoplaylist: every clip watched to a share.
 *
 * The threshold comes from the course module cache (videoplaylist_get_coursemodule_info()).
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class custom_completion extends activity_custom_completion {
    /**
     * Completion state of a rule.
     *
     * @param string $rule The completion rule.
     * @return int The completion state.
     */
    public function get_state(string $rule): int {
        $this->validate_rule($rule);
        $threshold = (int) (((array) $this->cm->get_custom_data())['customcompletionrules'][$rule] ?? 0);
        $complete = $threshold > 0 && progress::all_watched((int) $this->cm->instance, $this->userid, $threshold);
        return $complete ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    /**
     * Custom rules of the module.
     *
     * @return array
     */
    public static function get_defined_custom_rules(): array {
        return ['completionwatched'];
    }

    /**
     * Descriptions of the custom rules.
     *
     * @return array
     */
    public function get_custom_rule_descriptions(): array {
        $rules = ((array) $this->cm->get_custom_data())['customcompletionrules'] ?? [];
        return [
            'completionwatched' => get_string(
                'completionwatched_desc',
                'mod_videoplaylist',
                (int) ($rules['completionwatched'] ?? 0)
            ),
        ];
    }

    /**
     * All completion rules in display order.
     *
     * @return array
     */
    public function get_sort_order(): array {
        return ['completionview', 'completionwatched'];
    }
}
