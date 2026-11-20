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
 * Records which parts of a clip are watched and reports them to the server.
 *
 * While the clip plays, consecutive positions form a segment; a jump ends the segment. The segments
 * are sent every few seconds and when playback stops. The server checks them and answers with the
 * watched share of the clip.
 *
 * @module     mod_videoplaylist/progress
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';

/** Interval of reports while the clip plays (ms). */
const REPORT_INTERVAL = 10000;

/** Largest step between two positions that still counts as playing, at normal speed (s). */
const MAX_STEP = 1.5;

export default class ProgressTracker {
    /**
     * Constructor.
     *
     * @param {PeerTubePlayer} player The player of the clip.
     * @param {number} cmid Course module id.
     * @param {number} itemid Clip id.
     * @param {Function} onChange Called with the watched share after a server answer.
     */
    constructor(player, cmid, itemid, onChange) {
        this.player = player;
        this.cmid = cmid;
        this.itemid = itemid;
        this.onChange = onChange;
        this.pending = [];
        this.segment = null;
        this.lastReport = Date.now();
        this.sending = false;
        this.flushAfterSend = false;
    }

    /**
     * Follow the position; called while the clip plays.
     *
     * @param {number} position Current position in seconds.
     */
    observe(position) {
        const step = MAX_STEP * Math.max(1, this.player.state.rate || 1);
        if (this.segment && position >= this.segment.end && position - this.segment.end <= step) {
            this.segment.end = position;
        } else {
            this.closeSegment();
            this.segment = {start: position, end: position};
        }
        if (Date.now() - this.lastReport >= REPORT_INTERVAL) {
            this.report();
        }
    }

    /**
     * End the current segment (pause, jump or end).
     */
    closeSegment() {
        if (this.segment && this.segment.end - this.segment.start >= 0.2) {
            this.pending.push(this.segment);
        }
        this.segment = null;
    }

    /**
     * Send the collected segments and the position.
     *
     * @param {boolean} final Close the current segment first (pause, end, leaving the page).
     * @returns {Promise}
     */
    report(final = false) {
        if (final) {
            this.closeSegment();
        } else if (this.segment && this.segment.end - this.segment.start >= 0.2) {
            // Send the part watched so far and continue the segment from its end.
            this.pending.push({...this.segment});
            this.segment = {start: this.segment.end, end: this.segment.end};
        }
        const duration = this.player.getDuration();
        if (this.sending) {
            // A final report while another one is on its way follows right after it.
            this.flushAfterSend = this.flushAfterSend || final;
            return Promise.resolve(null);
        }
        if (duration <= 0 || (!this.pending.length && !final)) {
            return Promise.resolve(null);
        }
        const segments = this.pending.splice(0);
        this.lastReport = Date.now();
        this.sending = true;
        return Ajax.call([{
            methodname: 'mod_videoplaylist_save_segments',
            args: {
                cmid: this.cmid,
                itemid: this.itemid,
                segments: segments.map((s) => ({start: s.start, end: s.end})),
                position: Math.max(0, this.player.getCurrentTime()),
                duration: duration,
            },
        }])[0].then((result) => {
            this.afterSend();
            if (this.onChange) {
                this.onChange(result.percent);
            }
            return result;
        }).catch(() => {
            // Keep the segments for the next report; never interrupt the clip.
            this.pending = segments.concat(this.pending);
            this.afterSend();
            return null;
        });
    }

    /**
     * Allow the next report and send a final report that waited for this one.
     */
    afterSend() {
        this.sending = false;
        if (this.flushAfterSend && this.pending.length) {
            this.flushAfterSend = false;
            this.report(true);
        }
    }
}
