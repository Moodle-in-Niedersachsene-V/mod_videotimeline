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
 * Settings form of a video playlist.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Settings form of a video playlist. The clips are added on the timeline page after saving.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_videoplaylist_mod_form extends moodleform_mod {
    /** @var int Default share of every clip that must be watched. */
    private const DEFAULT_PERCENT = 90;

    /**
     * Form definition.
     */
    public function definition(): void {
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => 64]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $this->standard_intro_elements();

        $mform->addElement('static', 'clipsinfo', '', get_string('clipsinfo', 'mod_videoplaylist'));
        $mform->addHelpButton('clipsinfo', 'clipsinfo', 'mod_videoplaylist');

        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Add the completion rule "every clip watched".
     *
     * @return array Names of the elements of the rule.
     */
    public function add_completion_rules(): array {
        $mform = $this->_form;
        $suffix = $this->get_suffix();

        $enabled = 'completionwatchedenabled' . $suffix;
        $value = 'completionwatchedpercent' . $suffix;
        $group = 'completionwatchedgroup' . $suffix;
        $mform->addGroup([
            $mform->createElement('advcheckbox', $enabled, '', get_string('completionwatched', 'mod_videoplaylist')),
            $mform->createElement('text', $value, get_string('completionwatchedpercent', 'mod_videoplaylist'), ['size' => 3]),
        ], $group, '', ' ', false);
        $mform->setType($value, PARAM_INT);
        $mform->setDefault($value, self::DEFAULT_PERCENT);
        $mform->hideIf($value, $enabled, 'notchecked');
        $mform->addHelpButton($group, 'completionwatched', 'mod_videoplaylist');

        return [$group];
    }

    /**
     * Whether the custom completion rule is enabled.
     *
     * @param array $data Form data.
     * @return bool
     */
    public function completion_rule_enabled($data): bool {
        return !empty($data['completionwatchedenabled' . $this->get_suffix()]);
    }

    /**
     * Turn the rule off when automatic completion is not used, and remove the suffix of the field names.
     *
     * @param stdClass $data Submitted data.
     */
    public function data_postprocessing($data): void {
        parent::data_postprocessing($data);
        $suffix = $this->get_suffix();
        if (!empty($data->completionunlocked)) {
            $auto = !empty($data->{'completion' . $suffix})
                && $data->{'completion' . $suffix} == COMPLETION_TRACKING_AUTOMATIC;
            if (!$auto) {
                $data->{'completionwatchedenabled' . $suffix} = 0;
            }
        }
        if ($suffix !== '') {
            $data->completionwatchedenabled = $data->{'completionwatchedenabled' . $suffix} ?? 0;
            $data->completionwatchedpercent = $data->{'completionwatchedpercent' . $suffix} ?? 0;
        }
    }

    /**
     * Check the completion threshold.
     *
     * @param array $data Form data.
     * @param array $files Uploaded files.
     * @return array Errors.
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $suffix = $this->get_suffix();
        if (!empty($data['completionwatchedenabled' . $suffix])) {
            $percent = (int) ($data['completionwatchedpercent' . $suffix] ?? 0);
            if ($percent < 1 || $percent > 100) {
                $errors['completionwatchedgroup' . $suffix] = get_string('errorinvalidpercent', 'mod_videoplaylist');
            }
        }
        return $errors;
    }

    /**
     * Fill the completion fields from the stored threshold.
     *
     * @param array $defaultvalues Default values (passed by reference).
     */
    public function data_preprocessing(&$defaultvalues): void {
        parent::data_preprocessing($defaultvalues);
        $suffix = $this->get_suffix();
        if (!empty($defaultvalues['completionwatchedpercent'])) {
            $defaultvalues['completionwatchedenabled' . $suffix] = 1;
            $defaultvalues['completionwatchedpercent' . $suffix] = $defaultvalues['completionwatchedpercent'];
        } else {
            $defaultvalues['completionwatchedpercent' . $suffix] = self::DEFAULT_PERCENT;
        }
    }
}
