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

/**
 * How far each learner watched the clips of a video timeline.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use mod_videotimeline\local\report;

$cmid = required_param('cmid', PARAM_INT);

$cm = get_coursemodule_from_id('videotimeline', $cmid, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$videotimeline = $DB->get_record('videotimeline', ['id' => $cm->instance], '*', MUST_EXIST);

$url = new moodle_url('/mod/videotimeline/report.php', ['cmid' => $cm->id]);
$PAGE->set_url($url);
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/videotimeline:viewreports', $context);

$PAGE->set_title(format_string($videotimeline->name) . ': ' . get_string('report', 'mod_videotimeline'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_activity_record($videotimeline);
$PAGE->activityheader->disable();

$groupid = groups_get_activity_group($cm, true);
$data = report::build($videotimeline, $cm, $context, (int) $groupid);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('report', 'mod_videotimeline'));
groups_print_activity_menu($cm, $url);
echo $OUTPUT->render_from_template('mod_videotimeline/report', $data);
echo $OUTPUT->footer();
