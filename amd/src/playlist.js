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
 * Plays the clips of a video timeline one after another.
 *
 * One clip is loaded at a time. When a clip ends, the next one starts, or playback stops and the
 * text of the clip is shown with a button to go on, as the teacher chose for each clip. The timeline
 * below the player shows every clip with its watched share; a click on a clip plays it.
 *
 * @module     mod_videotimeline/playlist
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';
import PeerTubePlayer from 'mod_videotimeline/player';
import ProgressTracker from 'mod_videotimeline/progress';

/** A resume position closer than this to the start or the end is ignored (s). */
const RESUME_MARGIN = 5;

class Playlist {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Root element of the activity.
     * @param {Object} config Configuration from view.php.
     */
    constructor(root, config) {
        this.root = root;
        this.config = config;
        this.clips = config.clips || [];
        this.progress = config.progress || {};
        this.stage = root.querySelector('[data-region="player"]');
        this.pausePanel = root.querySelector('[data-region="pause"]');
        this.titleRegion = root.querySelector('[data-region="cliptitle"]');
        this.summaryRegion = root.querySelector('[data-region="summary"]');
        this.index = -1;
        this.player = null;
        this.tracker = null;
    }

    /**
     * Connect the timeline and load the first clip that is not watched yet.
     */
    start() {
        this.root.querySelectorAll('[data-action="playclip"]').forEach((button) => {
            button.addEventListener('click', () => this.loadClip(Number(button.dataset.index), true));
        });
        this.pausePanel.addEventListener('click', (event) => {
            const button = event.target.closest('[data-action="next"]');
            if (button) {
                this.loadClip(Number(button.dataset.index), true);
            }
        });
        const leave = () => this.flush();
        window.addEventListener('pagehide', leave);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'hidden') {
                leave();
            }
        });

        const threshold = this.config.threshold;
        const first = this.clips.findIndex((clip) => this.percentOf(clip) < threshold);
        this.loadClip(first >= 0 ? first : 0, false);
        this.updateSummary();
    }

    /**
     * Watched share of a clip.
     *
     * @param {Object} clip Clip data.
     * @returns {number}
     */
    percentOf(clip) {
        const entry = this.progress[clip.id];
        return entry ? Number(entry.percent) || 0 : 0;
    }

    /**
     * Send what was watched of the current clip.
     */
    flush() {
        if (this.tracker) {
            this.tracker.report(true);
        }
    }

    /**
     * Remove the current clip.
     */
    unload() {
        this.flush();
        this.tracker = null;
        if (this.player) {
            this.player.destroy();
            this.player = null;
        }
        this.stage.textContent = '';
    }

    /**
     * Load a clip into the player.
     *
     * @param {number} index Position of the clip on the timeline.
     * @param {boolean} autoplay Start the clip right away.
     */
    loadClip(index, autoplay) {
        const clip = this.clips[index];
        if (!clip) {
            return;
        }
        this.unload();
        this.index = index;
        this.hidePause();
        this.markCurrent();
        this.titleRegion.textContent = clip.title;

        if (!clip.playable) {
            this.showMessage('clipnotplayable');
            this.showPause(clip, index + 1);
            return;
        }

        const player = new PeerTubePlayer(this.stage, clip, clip.title);
        this.player = player;
        if (this.config.tracking) {
            this.tracker = new ProgressTracker(player, this.config.cmid, clip.id, (percent) => this.setPercent(clip, percent));
        }
        const tracker = this.tracker;
        player.on('timeupdate', (state) => {
            if (state.playing && tracker) {
                tracker.observe(state.position);
            }
        });
        player.on('pause', () => {
            if (tracker) {
                tracker.report(true);
            }
        });
        player.on('ended', () => {
            if (tracker) {
                tracker.report(true);
            }
            if (this.player === player) {
                this.clipEnded(index);
            }
        });

        player.load().then(() => {
            if (this.player !== player) {
                return null;
            }
            const entry = this.progress[clip.id];
            const position = entry ? Number(entry.position) || 0 : 0;
            const duration = player.getDuration();
            const resume = position > RESUME_MARGIN && (duration <= 0 || position < duration - RESUME_MARGIN);
            return resume ? player.seek(position) : null;
        }).then(() => {
            return (autoplay && this.player === player) ? player.play() : null;
        }).catch(() => {
            if (this.player === player) {
                this.showMessage('errorloadclip');
            }
        });
    }

    /**
     * A clip played to its end: go on with the next clip, or stop as the teacher chose.
     *
     * @param {number} index Position of the clip that ended.
     */
    clipEnded(index) {
        const clip = this.clips[index];
        const next = index + 1;
        if (clip.stop || next >= this.clips.length) {
            this.showPause(clip, next);
        } else {
            this.loadClip(next, true);
        }
    }

    /**
     * Show the text of a clip and the button to go on.
     *
     * @param {Object} clip Clip that ended.
     * @param {number} next Position of the next clip (may be past the end).
     */
    showPause(clip, next) {
        const text = this.pausePanel.querySelector('[data-region="pausetext"]');
        const actions = this.pausePanel.querySelector('[data-region="pauseactions"]');
        // The text was formatted and cleaned on the server with format_text().
        text.innerHTML = clip.stop ? clip.transitiontext : '';
        actions.textContent = '';

        const nextclip = this.clips[next];
        const key = nextclip ? 'nextclip' : 'finished';
        const label = nextclip ? 'playnext' : 'restart';
        Promise.all([
            getString(key, 'mod_videotimeline', nextclip ? nextclip.title : ''),
            getString(label, 'mod_videotimeline', nextclip ? nextclip.title : ''),
        ]).then(([message, buttonlabel]) => {
            const status = document.createElement('p');
            status.className = 'mod-videotimeline-pausestatus';
            status.textContent = message;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-primary';
            button.dataset.action = 'next';
            button.dataset.index = String(nextclip ? next : 0);
            button.textContent = buttonlabel;
            actions.append(status, button);
            this.pausePanel.hidden = false;
            button.focus();
            return button;
        }).catch(() => null);
    }

    /**
     * Hide the text panel.
     */
    hidePause() {
        this.pausePanel.hidden = true;
    }

    /**
     * Show a message in place of the player.
     *
     * @param {string} key Language string.
     */
    showMessage(key) {
        getString(key, 'mod_videotimeline').then((message) => {
            const notice = document.createElement('div');
            notice.className = 'alert alert-warning mod-videotimeline-notice';
            notice.textContent = message;
            this.stage.textContent = '';
            this.stage.appendChild(notice);
            return message;
        }).catch(() => null);
    }

    /**
     * Mark the current clip on the timeline.
     */
    markCurrent() {
        this.root.querySelectorAll('[data-action="playclip"]').forEach((button) => {
            const current = Number(button.dataset.index) === this.index;
            button.classList.toggle('mod-videotimeline-current', current);
            if (current) {
                button.setAttribute('aria-current', 'true');
            } else {
                button.removeAttribute('aria-current');
            }
        });
    }

    /**
     * Show a new watched share of a clip on the timeline.
     *
     * @param {Object} clip Clip data.
     * @param {number} percent Watched share in percent.
     */
    setPercent(clip, percent) {
        const entry = this.progress[clip.id] || {position: 0};
        entry.percent = percent;
        this.progress[clip.id] = entry;
        const bar = this.root.querySelector('[data-region="clipbar"][data-clipid="' + clip.id + '"]');
        if (bar) {
            bar.style.width = Math.min(100, Math.max(0, percent)) + '%';
        }
        this.updateSummary();
    }

    /**
     * Show how many clips are watched.
     */
    updateSummary() {
        if (!this.summaryRegion || !this.config.tracking) {
            return;
        }
        const done = this.clips.filter((clip) => this.percentOf(clip) >= this.config.threshold).length;
        getString('summary', 'mod_videotimeline', {done: done, total: this.clips.length}).then((text) => {
            this.summaryRegion.textContent = text;
            return text;
        }).catch(() => null);
    }
}

/**
 * Start the playlist on the page.
 *
 * @param {string} rootid Id of the root element; its data-config holds the configuration.
 */
export const init = (rootid) => {
    const root = document.getElementById(rootid);
    if (!root || !root.dataset.config) {
        return;
    }
    const playlist = new Playlist(root, JSON.parse(root.dataset.config));
    playlist.start();
};
