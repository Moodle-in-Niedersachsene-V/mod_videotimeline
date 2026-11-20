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
 * Plays the clips of a video playlist one after another.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');

use mod_videoplaylist\local\items;
use mod_videoplaylist\local\progress;

$id = required_param('id', PARAM_INT);

$cm = get_coursemodule_from_id('videoplaylist', $id, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$videoplaylist = $DB->get_record('videoplaylist', ['id' => $cm->instance], '*', MUST_EXIST);

$PAGE->set_url('/mod/videoplaylist/view.php', ['id' => $cm->id]);
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/videoplaylist:view', $context);

videoplaylist_view($videoplaylist, $course, $cm, $context);

$PAGE->set_title(format_string($videoplaylist->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_activity_record($videoplaylist);

$tracking = isloggedin() && !isguestuser();
$clips = items::export_for_player(items::get_items((int) $videoplaylist->id), $context);
$progressdata = $tracking ? progress::export((int) $videoplaylist->id, (int) $USER->id) : [];
$threshold = (int) $videoplaylist->completionwatchedpercent;

foreach ($clips as $index => $clip) {
    $clips[$index]['percent'] = $progressdata[$clip['id']]['percent'] ?? 0;
    $clips[$index]['durationtext'] = $clip['duration'] > 0 ? format_time($clip['duration']) : '';
    // Width on the timeline grows with the length; short or unknown clips keep a readable minimum.
    $clips[$index]['weight'] = max(30, $clip['duration']);
    $clips[$index]['index'] = $index;
}

$playerconfig = [
    'cmid' => (int) $cm->id,
    'tracking' => $tracking,
    'threshold' => $threshold > 0 ? $threshold : 90,
    'clips' => array_map(fn($clip) => [
        'id' => $clip['id'],
        'title' => $clip['titletext'],
        'playable' => $clip['playable'],
        'embedurl' => $clip['embedurl'],
        'origin' => $clip['origin'],
        'duration' => $clip['duration'],
        'stop' => $clip['stop'],
        'transitiontext' => $clip['transitiontext'],
    ], $clips),
    'progress' => (object) $progressdata,
];

$canmanage = has_capability('mod/videoplaylist:manage', $context);
$templatedata = [
    'uniqid' => html_writer::random_id('videoplaylist'),
    'config' => json_encode($playerconfig),
    'hasclips' => !empty($clips),
    'clips' => $clips,
    'clipcount' => count($clips),
    'tracking' => $tracking,
    'canmanage' => $canmanage,
    'editurl' => (new moodle_url('/mod/videoplaylist/edit.php', ['cmid' => $cm->id]))->out(false),
    'canviewreports' => has_capability('mod/videoplaylist:viewreports', $context),
    'reporturl' => (new moodle_url('/mod/videoplaylist/report.php', ['cmid' => $cm->id]))->out(false),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('mod_videoplaylist/view', $templatedata);
if ($clips) {
    $PAGE->requires->js_call_amd('mod_videoplaylist/playlist', 'init', [$templatedata['uniqid']]);
}
echo $OUTPUT->footer();
