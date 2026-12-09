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
 * One PeerTube clip in an embedded frame, controlled through PeerTube's embed API.
 *
 * PeerTube's own control bar stays visible, so learners operate the clip there. This module only
 * follows the playback (position, play, pause, end) and starts the clip when the timeline moves on.
 * The embed reports its status about twice a second; if the reports stop while the clip plays,
 * the position is asked for (older PeerTube versions).
 *
 * Events: timeupdate, play, pause, ended.
 *
 * @module     mod_videotimeline/player
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import FrameChannel from 'mod_videotimeline/channel';

/** Maximum time to wait for the embed and its player (ms). */
const LOAD_TIMEOUT = 30000;

/** Interval of the status check (ms). */
const WATCH_INTERVAL = 1000;

/** Without a status report for this long while the clip plays, the position is asked for (ms). */
const STATUS_GAP = 2500;

export default class PeerTubePlayer {
    /**
     * Constructor.
     *
     * @param {HTMLElement} container Element that receives the frame.
     * @param {Object} clip Clip data from the server: embedurl, origin, duration.
     * @param {string} frameTitle Accessible title of the frame.
     */
    constructor(container, clip, frameTitle) {
        this.container = container;
        this.clip = clip;
        this.frameTitle = frameTitle;
        this.listeners = new Map();
        this.state = {position: 0, duration: Number(clip.duration) || 0, playing: false, ended: false, rate: 1};
        this.lastReport = 0;
        this.watchTimer = null;
        this.polling = false;
        this.channel = null;
        this.frame = null;
    }

    /**
     * Register an event handler.
     *
     * @param {string} event Event name.
     * @param {Function} handler Handler receiving the state.
     */
    on(event, handler) {
        if (!this.listeners.has(event)) {
            this.listeners.set(event, new Set());
        }
        this.listeners.get(event).add(handler);
    }

    /**
     * Fire an event.
     *
     * @param {string} event Event name.
     */
    emit(event) {
        if (this.listeners.has(event)) {
            this.listeners.get(event).forEach((handler) => handler(this.state));
        }
    }

    /**
     * Create the frame and wait until the player in it is ready.
     *
     * @returns {Promise}
     */
    load() {
        const frame = document.createElement('iframe');
        frame.className = 'mod-videotimeline-frame';
        // PeerTube only learns the Moodle site, never the address of the course page (it contains ids).
        frame.referrerPolicy = 'strict-origin';
        frame.src = this.clip.embedurl;
        frame.title = this.frameTitle;
        frame.setAttribute('allow', 'autoplay; fullscreen; picture-in-picture');
        frame.setAttribute('allowfullscreen', '');
        frame.setAttribute('sandbox', 'allow-same-origin allow-scripts allow-popups');
        this.frame = frame;
        this.container.appendChild(frame);

        this.channel = new FrameChannel(frame, this.clip.origin, 'peertube');
        this.channel.on('playbackStatusUpdate', (status) => this.onStatus(status || {}));
        this.channel.on('playbackStatusChange', (status) => {
            const value = (status && typeof status === 'object') ? status.playbackState : status;
            this.setPlaybackState(value);
        });

        let timer = null;
        const timeout = new Promise((resolve, reject) => {
            timer = window.setTimeout(() => reject(new Error('The PeerTube video did not respond')), LOAD_TIMEOUT);
        });
        const loaded = this.channel.ready.then(() => this.playerReady());
        return Promise.race([loaded, timeout]).then(() => {
            window.clearTimeout(timer);
            this.watchTimer = window.setInterval(() => this.watch(), WATCH_INTERVAL);
            return this;
        });
    }

    /**
     * Wait until the player in the embed can be controlled.
     *
     * The embed answers isReady, or sends the notification "ready" (false = the video could not be loaded).
     * Embeds that do not know isReady answer with an error; then the player is used right away.
     *
     * @returns {Promise}
     */
    playerReady() {
        return new Promise((resolve, reject) => {
            let done = false;
            const finish = (ok) => {
                if (done) {
                    return;
                }
                done = true;
                if (ok) {
                    resolve();
                } else {
                    reject(new Error('The PeerTube video could not be loaded'));
                }
            };
            this.channel.on('ready', (success) => finish(success !== false));
            this.channel.call('isReady').then((isready) => {
                if (isready) {
                    finish(true);
                }
                return isready;
            }).catch(() => finish(true));
        });
    }

    /**
     * Handle the regular status report of the embed.
     *
     * @param {Object} status position, duration, playbackState.
     */
    onStatus(status) {
        this.lastReport = performance.now();
        const duration = parseFloat(status.duration);
        if (Number.isFinite(duration) && duration > 0) {
            this.state.duration = duration;
        }
        const position = parseFloat(status.position);
        if (status.playbackState) {
            this.setPlaybackState(status.playbackState);
        }
        if (Number.isFinite(position)) {
            this.setPosition(position);
        }
    }

    /**
     * Store a new position and tell the listeners.
     *
     * @param {number} position Position in seconds.
     */
    setPosition(position) {
        if (position === this.state.position) {
            return;
        }
        this.state.position = position;
        this.emit('timeupdate');
    }

    /**
     * Translate a PeerTube playback state and fire play, pause or ended.
     *
     * @param {string} playbackState unstarted, playing, paused or ended.
     */
    setPlaybackState(playbackState) {
        if (playbackState === 'playing' && !this.state.playing) {
            this.state.playing = true;
            this.state.ended = false;
            this.readRate();
            this.emit('play');
        } else if (playbackState === 'paused' && this.state.playing) {
            this.state.playing = false;
            this.emit('pause');
        } else if (playbackState === 'ended' && !this.state.ended) {
            this.state.playing = false;
            this.state.ended = true;
            this.emit('ended');
        }
    }

    /**
     * Read the playback rate (the progress check allows larger steps at higher rates).
     */
    readRate() {
        this.channel.call('getPlaybackRate').then((rate) => {
            this.state.rate = Number(rate) || 1;
            return rate;
        }).catch(() => null);
    }

    /**
     * Ask for the position while the clip plays and the embed sends no reports.
     */
    watch() {
        if (!this.state.playing || this.polling || performance.now() - this.lastReport < STATUS_GAP) {
            return;
        }
        this.polling = true;
        this.channel.call('getCurrentTime').then((position) => {
            const value = parseFloat(position);
            if (Number.isFinite(value)) {
                this.lastReport = performance.now();
                this.setPosition(value);
            }
            return value;
        }).catch(() => null).finally(() => {
            this.polling = false;
        });
    }

    /**
     * Start playback. Browsers may refuse a start without a click; then PeerTube's play button stays.
     *
     * @returns {Promise}
     */
    play() {
        return this.channel.call('play').catch(() => null);
    }

    /**
     * Jump to a position (used to resume a clip).
     *
     * @param {number} seconds Position in seconds.
     * @returns {Promise}
     */
    seek(seconds) {
        return this.channel.call('seek', seconds).then(() => {
            this.lastReport = performance.now();
            this.state.position = seconds;
            return seconds;
        }).catch(() => null);
    }

    /**
     * Current position in seconds.
     *
     * @returns {number}
     */
    getCurrentTime() {
        return this.state.position;
    }

    /**
     * Duration in seconds (0 while unknown).
     *
     * @returns {number}
     */
    getDuration() {
        return this.state.duration;
    }

    /**
     * Close the channel and remove the frame.
     */
    destroy() {
        window.clearInterval(this.watchTimer);
        if (this.channel) {
            this.channel.destroy();
        }
        this.listeners.clear();
        if (this.frame) {
            this.frame.remove();
        }
    }
}
