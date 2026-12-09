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

namespace mod_videotimeline\form;

use mod_videotimeline\local\items;
use mod_videotimeline\local\peertube;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form to add or change a clip on the timeline.
 *
 * The video is chosen with the file picker: repository_peertubeoauth returns the embed address of the
 * video as external link. Custom data: cmid.
 *
 * @package     mod_videotimeline
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class item_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition(): void {
        $mform = $this->_form;

        $mform->addElement('hidden', 'cmid', (int) $this->_customdata['cmid']);
        $mform->setType('cmid', PARAM_INT);
        $mform->addElement('hidden', 'itemid', 0);
        $mform->setType('itemid', PARAM_INT);

        $allowed = peertube::get_allowed_origins();
        $placeholder = $allowed
            ? get_string('videourl_placeholder', 'mod_videotimeline', reset($allowed))
            : get_string('videourl_placeholdergeneric', 'mod_videotimeline');
        $mform->addElement(
            'url',
            'videourl',
            get_string('videourl', 'mod_videotimeline'),
            ['size' => 60, 'placeholder' => $placeholder],
            ['usefilepicker' => true]
        );
        $mform->setType('videourl', PARAM_URL);
        $mform->addRule('videourl', null, 'required', null, 'client');
        $mform->addHelpButton('videourl', 'videourl', 'mod_videotimeline');

        $mform->addElement('text', 'title', get_string('cliptitle', 'mod_videotimeline'), ['size' => 60]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('title', 'cliptitle', 'mod_videotimeline');

        $mform->addElement('select', 'transition', get_string('transition', 'mod_videotimeline'), [
            items::TRANSITION_CONTINUE => get_string('transition_continue', 'mod_videotimeline'),
            items::TRANSITION_STOP => get_string('transition_stop', 'mod_videotimeline'),
        ]);
        $mform->setType('transition', PARAM_INT);
        $mform->addHelpButton('transition', 'transition', 'mod_videotimeline');

        $mform->addElement(
            'editor',
            'transitiontext',
            get_string('transitiontext', 'mod_videotimeline'),
            ['rows' => 6],
            ['maxfiles' => 0, 'noclean' => false, 'context' => $this->_customdata['context'] ?? null]
        );
        $mform->setType('transitiontext', PARAM_RAW);
        $mform->addHelpButton('transitiontext', 'transitiontext', 'mod_videotimeline');
        $mform->hideIf('transitiontext', 'transition', 'neq', items::TRANSITION_STOP);

        $this->add_action_buttons(true, get_string('saveclip', 'mod_videotimeline'));
    }

    /**
     * Check that the video is a PeerTube video from an allowed instance that learners can watch.
     *
     * @param array $data Form data.
     * @param array $files Uploaded files.
     * @return array Errors.
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $parsed = peertube::parse_url((string) ($data['videourl'] ?? ''));
        if (!$parsed) {
            $errors['videourl'] = get_string('errorpeertubeurl', 'mod_videotimeline');
            return $errors;
        }
        if (!peertube::is_allowed_origin($parsed['origin'])) {
            $allowed = peertube::get_allowed_origins();
            $errors['videourl'] = $allowed
                ? get_string('errorpeertubehost', 'mod_videotimeline', implode(', ', $allowed))
                : get_string('errorpeertubenohosts', 'mod_videotimeline');
            return $errors;
        }
        $info = peertube::fetch_video_info($parsed['origin'], $parsed['id']);
        if ($info['status'] === peertube::INFO_PRIVATE) {
            $errors['videourl'] = get_string('errorpeertubeprivate', 'mod_videotimeline');
        } else if ($info['status'] === peertube::INFO_NOTFOUND) {
            $errors['videourl'] = get_string('errorpeertubenotfound', 'mod_videotimeline');
        }
        return $errors;
    }
}
