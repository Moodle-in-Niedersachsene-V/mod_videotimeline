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
 * Library of functions Moodle calls for mod_videotimeline.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Features the module supports.
 *
 * @param string $feature FEATURE_xx constant.
 * @return mixed True if supported, null if unknown.
 */
function videotimeline_supports(string $feature): bool|string|null {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_BACKUP_MOODLE2:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_COMPLETION_HAS_RULES:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_GRADE_OUTCOMES:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_CONTENT;
        default:
            return null;
    }
}

/**
 * Normalise form data before it is written to the videotimeline table.
 *
 * @param stdClass $data Form data.
 */
function videotimeline_prepare_instance_data(stdClass $data): void {
    $data->timemodified = time();
    // A threshold of 0 means that the completion rule is off.
    $data->completionwatchedpercent = !empty($data->completionwatchedenabled)
        ? max(1, min(100, (int) ($data->completionwatchedpercent ?? 0))) : 0;
}

/**
 * Add a new video timeline.
 *
 * @param stdClass $data Form data.
 * @param mod_videotimeline_mod_form|null $mform The form.
 * @return int New instance id.
 */
function videotimeline_add_instance(stdClass $data, $mform = null): int {
    global $DB;
    videotimeline_prepare_instance_data($data);
    $data->timecreated = $data->timemodified;
    $data->id = $DB->insert_record('videotimeline', $data);
    \core_completion\api::update_completion_date_event(
        $data->coursemodule,
        'videotimeline',
        $data->id,
        $data->completionexpected ?? null
    );
    return (int) $data->id;
}

/**
 * Update a video timeline.
 *
 * @param stdClass $data Form data.
 * @param mod_videotimeline_mod_form|null $mform The form.
 * @return bool
 */
function videotimeline_update_instance(stdClass $data, $mform = null): bool {
    global $DB;
    videotimeline_prepare_instance_data($data);
    $data->id = $data->instance;
    $DB->update_record('videotimeline', $data);
    \core_completion\api::update_completion_date_event(
        $data->coursemodule,
        'videotimeline',
        $data->id,
        $data->completionexpected ?? null
    );
    return true;
}

/**
 * Delete a video timeline with its clips and the progress of all users.
 *
 * @param int $id Instance id.
 * @return bool
 */
function videotimeline_delete_instance(int $id): bool {
    global $DB;
    if (!$DB->record_exists('videotimeline', ['id' => $id])) {
        return false;
    }
    $DB->delete_records('videotimeline_progress', ['videotimelineid' => $id]);
    $DB->delete_records('videotimeline_items', ['videotimelineid' => $id]);
    $DB->delete_records('videotimeline', ['id' => $id]);
    return true;
}

/**
 * Add the completion rule and the description to the course module cache.
 *
 * @param stdClass $coursemodule The course module record.
 * @return cached_cm_info|false
 */
function videotimeline_get_coursemodule_info($coursemodule) {
    global $DB;

    $fields = 'id, name, intro, introformat, completionwatchedpercent';
    $videotimeline = $DB->get_record('videotimeline', ['id' => $coursemodule->instance], $fields);
    if (!$videotimeline) {
        return false;
    }

    $result = new cached_cm_info();
    $result->name = $videotimeline->name;
    if ($coursemodule->showdescription) {
        $result->content = format_module_intro('videotimeline', $videotimeline, $coursemodule->id, false);
    }
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $result->customdata['customcompletionrules'] = [
            'completionwatched' => (int) $videotimeline->completionwatchedpercent,
        ];
    }
    return $result;
}

/**
 * Mark the activity as viewed and log the view.
 *
 * @param stdClass $videotimeline Activity record.
 * @param stdClass $course Course record.
 * @param stdClass|cm_info $cm Course module.
 * @param context_module $context Module context.
 */
function videotimeline_view(stdClass $videotimeline, stdClass $course, $cm, context_module $context): void {
    $completion = new completion_info($course);
    $completion->set_module_viewed($cm);

    $event = \mod_videotimeline\event\course_module_viewed::create([
        'objectid' => $videotimeline->id,
        'context' => $context,
    ]);
    $event->add_record_snapshot('course', $course);
    $event->add_record_snapshot('videotimeline', $videotimeline);
    $event->trigger();
}

/**
 * Add the timeline editor and the report to the activity navigation.
 *
 * @param settings_navigation $settings The settings navigation.
 * @param navigation_node $node The activity node.
 */
function videotimeline_extend_settings_navigation(settings_navigation $settings, navigation_node $node): void {
    $cm = $settings->get_page()->cm;
    if (!$cm) {
        return;
    }
    $context = context_module::instance($cm->id);
    if (has_capability('mod/videotimeline:manage', $context)) {
        $node->add(
            get_string('editclips', 'mod_videotimeline'),
            new moodle_url('/mod/videotimeline/edit.php', ['cmid' => $cm->id]),
            navigation_node::TYPE_SETTING,
            null,
            'mod_videotimeline_edit'
        );
    }
    if (has_capability('mod/videotimeline:viewreports', $context)) {
        $node->add(
            get_string('report', 'mod_videotimeline'),
            new moodle_url('/mod/videotimeline/report.php', ['cmid' => $cm->id]),
            navigation_node::TYPE_SETTING,
            null,
            'mod_videotimeline_report'
        );
    }
}

/**
 * Add the reset option to the course reset form.
 *
 * @param MoodleQuickForm $mform The course reset form.
 */
function videotimeline_reset_course_form_definition(&$mform): void {
    $mform->addElement('header', 'videotimelineheader', get_string('modulenameplural', 'mod_videotimeline'));
    $mform->addElement('advcheckbox', 'reset_videotimeline_progress', get_string('resetprogress', 'mod_videotimeline'));
}

/**
 * Default values of the reset form.
 *
 * @param stdClass $course Course record.
 * @return array
 */
function videotimeline_reset_course_form_defaults($course): array {
    return ['reset_videotimeline_progress' => 1];
}

/**
 * Delete the progress of all users in a course (course reset).
 *
 * @param stdClass $data Reset form data.
 * @return array Status list.
 */
function videotimeline_reset_userdata($data): array {
    global $DB;
    $status = [];
    if (!empty($data->reset_videotimeline_progress)) {
        $DB->delete_records_select(
            'videotimeline_progress',
            'videotimelineid IN (SELECT id FROM {videotimeline} WHERE course = :courseid)',
            ['courseid' => $data->courseid]
        );
        $status[] = [
            'component' => get_string('modulenameplural', 'mod_videotimeline'),
            'item' => get_string('resetprogress', 'mod_videotimeline'),
            'error' => false,
        ];
    }
    return $status;
}
