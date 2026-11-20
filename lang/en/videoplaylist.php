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
 * English strings for mod_videoplaylist.
 *
 * @package     mod_videoplaylist
 * @copyright   2026 Moodle in Niedersachsen e. V.
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['addclip'] = 'Add clip';
$string['backtoplaylist'] = 'Back to the playlist';
$string['clipdeleted'] = 'The clip was deleted.';
$string['clipnotplayable'] = 'This clip cannot be played: the video is not on an allowed PeerTube instance.';
$string['clipnumber'] = 'Clip {$a}';
$string['clipsaved'] = 'The clip was saved.';
$string['clipsinfo'] = 'After saving, add the clips on the page "Edit clips".';
$string['clipsinfo_help'] = 'The videos of the playlist are added, sorted and set up on their own page, the timeline. Open it after saving with the button "Edit clips" or in the activity menu.';
$string['clipswatched'] = 'Clips watched';
$string['cliptitle'] = 'Title';
$string['cliptitle_help'] = 'Title of the clip on the timeline. If you leave it empty, the title of the PeerTube video is used.';
$string['completionwatched'] = 'Watch every clip';
$string['completionwatched_desc'] = 'Watch at least {$a} % of every clip';
$string['completionwatched_help'] = 'The activity is complete when the learner has watched at least this share of every clip. Only parts that really played count: jumping forward does not count as watching. If clips are added later, they must be watched as well.';
$string['completionwatchedpercent'] = 'Share in percent';
$string['continueafter'] = 'Next clip starts';
$string['deleteclip'] = 'Delete clip';
$string['deleteclipconfirm'] = 'Do you really want to delete the clip "{$a}"? The progress of all learners for this clip is deleted as well.';
$string['deleteclipnamed'] = 'Delete clip "{$a}"';
$string['editclip'] = 'Edit clip';
$string['editclipnamed'] = 'Edit clip "{$a}"';
$string['editclips'] = 'Edit clips';
$string['editintro'] = 'The clips play from left to right. Drag a clip by its handle to change the order.';
$string['errorinvalidpercent'] = 'Enter a value between 1 and 100.';
$string['errorloadclip'] = 'The clip could not be loaded. Please reload the page.';
$string['errorpeertubehost'] = 'Only videos from these PeerTube instances can be used: {$a}';
$string['errorpeertubenohosts'] = 'No PeerTube instance is allowed yet. Ask the site administrator to enter one in the settings of the video playlist.';
$string['errorpeertubenotfound'] = 'PeerTube does not know this video.';
$string['errorpeertubeprivate'] = 'This video is private, internal or protected by a password. Learners cannot watch it. Set it to "Unlisted" in PeerTube.';
$string['errorpeertubeurl'] = 'This is not the address of a PeerTube video. Choose the video with the file picker.';
$string['errortoomanyclips'] = 'A playlist can have at most {$a} clips.';
$string['eventitemcreated'] = 'Clip added';
$string['eventitemdeleted'] = 'Clip deleted';
$string['eventitemsreordered'] = 'Clips reordered';
$string['eventitemupdated'] = 'Clip changed';
$string['finished'] = 'You have reached the end of the playlist.';
$string['modulename'] = 'Video playlist';
$string['modulename_help'] = 'A video playlist plays several PeerTube videos one after another, like clips on a timeline. For every clip the teacher decides whether the next clip starts right away or whether playback stops and a text, for example a task, is shown first. Moodle records which parts of each clip a learner has watched; this can be used for activity completion. Teachers see the progress of each learner in a report.';
$string['modulenameplural'] = 'Video playlists';
$string['moveclip'] = 'Move clip "{$a}"';
$string['nextclip'] = 'Next: {$a}';
$string['noclips'] = 'This playlist has no clips yet.';
$string['noclipsyet'] = 'No clips yet. Add the first clip.';
$string['nolearners'] = 'There are no learners in this activity.';
$string['pauselabel'] = 'Between two clips';
$string['playnext'] = 'Play "{$a}"';
$string['pluginadministration'] = 'Video playlist administration';
$string['pluginname'] = 'Video playlist';
$string['privacy:metadata:peertube'] = 'The clips are loaded by the learner’s browser from the PeerTube instance. Moodle sends no personal data to PeerTube; only the address of the Moodle site is passed on.';
$string['privacy:metadata:peertube:ipaddress'] = 'The IP address of the learner’s device, which the PeerTube instance sees when the clip is loaded.';
$string['privacy:metadata:progress'] = 'Which parts of each clip a user has watched.';
$string['privacy:metadata:progress:itemid'] = 'The clip.';
$string['privacy:metadata:progress:lastposition'] = 'The last playback position in the clip.';
$string['privacy:metadata:progress:timemodified'] = 'The time of the last report.';
$string['privacy:metadata:progress:userid'] = 'The user who watched the clip.';
$string['privacy:metadata:progress:watchedpercent'] = 'The share of the clip that was watched.';
$string['privacy:metadata:progress:watchmap'] = 'How often each part of the clip was watched.';
$string['report'] = 'Progress';
$string['reportintro'] = 'Watched share of every clip. A clip counts as watched from {$a} %.';
$string['resetprogress'] = 'Delete the progress of all learners';
$string['restart'] = 'Start again';
$string['saveclip'] = 'Save clip';
$string['settings_peertubehosts'] = 'Allowed PeerTube instances';
$string['settings_peertubehosts_desc'] = 'One address per line, for example https://tube.example.org. If empty, the instance of the PeerTube repository (repository_peertubeoauth) is used. The browsers of learners load the clips from these instances.';
$string['settings_peertubep2p'] = 'Peer-to-peer for PeerTube';
$string['settings_peertubep2p_desc'] = 'If enabled, the browsers of learners share video data with each other, which reveals their IP addresses to each other. Off by default.';
$string['stopafter'] = 'Stops after this clip';
$string['summary'] = '{$a->done} of {$a->total} clips watched';
$string['timeline'] = 'Timeline';
$string['transition'] = 'After this clip';
$string['transition_continue'] = 'Start the next clip';
$string['transition_help'] = '"Start the next clip": the playlist goes on without a stop. "Stop and show a text": playback stops after the clip, the text below is shown, and learners go on with a button. Use this for a task or a question to think about.';
$string['transition_stop'] = 'Stop and show a text';
$string['transitiontext'] = 'Text after the clip';
$string['transitiontext_help'] = 'Shown when playback stops after this clip, for example a task or a question. Learners continue with the next clip by a button.';
$string['videoplaylist:addinstance'] = 'Add a video playlist';
$string['videoplaylist:manage'] = 'Edit the clips of a video playlist';
$string['videoplaylist:view'] = 'View a video playlist';
$string['videoplaylist:viewreports'] = 'View the progress of all learners';
$string['videourl'] = 'PeerTube video';
$string['videourl_help'] = 'Choose the video with the file picker button: the PeerTube repository lists the videos of your channel. You can also paste the address of a video. The video must be public or unlisted, so that learners can watch it without a PeerTube account.';
$string['videourl_placeholder'] = 'e.g. {$a}/w/…';
$string['videourl_placeholdergeneric'] = 'Address of a PeerTube video';
$string['watchedpercent'] = 'Watched: {$a} %';
