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
 * Timeline of a video playlist: add, change, sort and delete clips.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use mod_videoplaylist\form\item_form;
use mod_videoplaylist\local\items;

$cmid = required_param('cmid', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$itemid = optional_param('itemid', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$cm = get_coursemodule_from_id('videoplaylist', $cmid, 0, false, MUST_EXIST);
$course = get_course($cm->course);
$videoplaylist = $DB->get_record('videoplaylist', ['id' => $cm->instance], '*', MUST_EXIST);

$baseurl = new moodle_url('/mod/videoplaylist/edit.php', ['cmid' => $cm->id]);
$PAGE->set_url($baseurl);
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/videoplaylist:manage', $context);

$PAGE->set_title(format_string($videoplaylist->name) . ': ' . get_string('editclips', 'mod_videoplaylist'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_activity_record($videoplaylist);
$PAGE->activityheader->disable();

$item = $itemid ? items::get_item($itemid, (int) $videoplaylist->id) : null;

// Delete a clip after confirmation.
if ($action === 'delete' && $item) {
    if ($confirm && confirm_sesskey()) {
        items::delete($item, $context);
        redirect($baseurl, get_string('clipdeleted', 'mod_videoplaylist'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('deleteclip', 'mod_videoplaylist'));
    echo $OUTPUT->confirm(
        get_string('deleteclipconfirm', 'mod_videoplaylist', format_string($item->title, true, ['context' => $context])),
        new moodle_url($baseurl, ['action' => 'delete', 'itemid' => $item->id, 'confirm' => 1, 'sesskey' => sesskey()]),
        $baseurl
    );
    echo $OUTPUT->footer();
    exit;
}

// Add or change a clip.
if ($action === 'add' || $action === 'edit') {
    $formurl = new moodle_url($baseurl, ['action' => $action, 'itemid' => $itemid]);
    $form = new item_form($formurl, ['cmid' => $cm->id, 'context' => $context]);
    if ($form->is_cancelled()) {
        redirect($baseurl);
    }
    $data = $form->get_data();
    if ($data) {
        if ($action === 'edit' && $item) {
            items::update($item, $data, $context);
        } else {
            items::create($videoplaylist, $data, $context);
        }
        redirect($baseurl, get_string('clipsaved', 'mod_videoplaylist'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    if ($item) {
        $form->set_data([
            'cmid' => $cm->id,
            'itemid' => $item->id,
            'videourl' => $item->videourl,
            'title' => $item->title,
            'transition' => $item->transition,
            'transitiontext' => ['text' => $item->transitiontext, 'format' => $item->transitiontextformat],
        ]);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string($item ? 'editclip' : 'addclip', 'mod_videoplaylist'));
    $form->display();
    echo $OUTPUT->footer();
    exit;
}

// Timeline with all clips.
$clips = [];
$number = 0;
foreach (items::get_items((int) $videoplaylist->id) as $record) {
    $number++;
    $title = format_string($record->title, true, ['context' => $context]);
    $clips[] = [
        'id' => (int) $record->id,
        'number' => $number,
        'title' => $title,
        'titletext' => format_string($record->title, true, ['context' => $context, 'escape' => false]),
        'durationtext' => $record->duration > 0 ? format_time((int) $record->duration) : '',
        'stop' => (int) $record->transition === items::TRANSITION_STOP,
        'playable' => \mod_videoplaylist\local\peertube::get_allowed_video((string) $record->videourl) !== null,
        'editurl' => (new moodle_url($baseurl, ['action' => 'edit', 'itemid' => $record->id]))->out(false),
        'deleteurl' => (new moodle_url($baseurl, ['action' => 'delete', 'itemid' => $record->id]))->out(false),
    ];
}

$listid = html_writer::random_id('videoplaylist-timeline');
$templatedata = [
    'listid' => $listid,
    'hasclips' => !empty($clips),
    'clips' => $clips,
    'canadd' => count($clips) < items::MAX_ITEMS,
    'addurl' => (new moodle_url($baseurl, ['action' => 'add']))->out(false),
    'viewurl' => (new moodle_url('/mod/videoplaylist/view.php', ['id' => $cm->id]))->out(false),
];

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('editclips', 'mod_videoplaylist'));
echo $OUTPUT->render_from_template('mod_videoplaylist/edit', $templatedata);
if ($clips) {
    $PAGE->requires->js_call_amd('mod_videoplaylist/edit', 'init', [$listid, (int) $cm->id]);
}
echo $OUTPUT->footer();
