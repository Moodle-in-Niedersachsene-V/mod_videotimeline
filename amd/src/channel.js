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
 * Small message channel to an embedded frame.
 *
 * Speaks the wire format the PeerTube embed expects on window.postMessage (the publicly documented
 * protocol of the message library PeerTube uses, jschannel 1.x; no code of that library is used):
 * - every message is a JSON string;
 * - method names are prefixed with a scope: "peertube::play";
 * - both sides announce themselves with "__ready" and the parameters {type: "publish-request", publish: []};
 *   the other side answers {type: "publish-reply", publish: []}. Only then does the frame send anything:
 *   until it got an answer, it keeps its answers and player events in a queue (it still runs requests);
 * - older versions of the library announce with "ping" and answer "pong"; both are understood;
 * - a request carries an id, the answer repeats the id with "result" or "error";
 * - a message with a method and without id is a notification (used for player events).
 *
 * @module     mod_videoplaylist/channel
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** Time after which an unanswered request fails (ms). */
const REQUEST_TIMEOUT = 10000;

/** Interval in which the frame is greeted until it answers (ms). */
const GREETING_INTERVAL = 500;

/** Counter for request ids, shared by all channels of the page. */
let lastRequestId = Math.floor(Math.random() * 1000000);

export default class FrameChannel {
    /**
     * Constructor.
     *
     * @param {HTMLIFrameElement} frame The embedded frame.
     * @param {string} origin Origin of the frame, e.g. https://tube.example.org.
     * @param {string} scope Method prefix.
     */
    constructor(frame, origin, scope) {
        this.frame = frame;
        this.origin = origin;
        this.scope = scope;
        this.connected = false;
        this.queue = [];
        this.requests = new Map();
        this.handlers = new Map();
        this.ready = new Promise((resolve) => {
            this.resolveReady = resolve;
        });
        this.onMessage = this.onMessage.bind(this);
        window.addEventListener('message', this.onMessage);

        // The frame may not listen yet; greet it until it answers.
        this.greetingTimer = window.setInterval(() => this.greet(), GREETING_INTERVAL);
        frame.addEventListener('load', () => this.greet());
    }

    /**
     * Announce this side to the frame.
     */
    greet() {
        if (this.connected) {
            return;
        }
        this.post({method: this.scoped('__ready'), params: {type: 'publish-request', publish: []}}, true);
    }

    /**
     * Prefix a method name with the scope.
     *
     * @param {string} method Method name.
     * @returns {string}
     */
    scoped(method) {
        return this.scope + '::' + method;
    }

    /**
     * Send a message to the frame, or queue it until the frame is ready.
     *
     * @param {Object} message Message object.
     * @param {boolean} force Send even if the channel is not ready.
     */
    post(message, force = false) {
        if (!force && !this.connected) {
            this.queue.push(message);
            return;
        }
        if (this.frame.contentWindow) {
            this.frame.contentWindow.postMessage(JSON.stringify(message), this.origin);
        }
    }

    /**
     * Mark the channel as ready and send queued messages.
     */
    markConnected() {
        if (this.connected) {
            return;
        }
        this.connected = true;
        window.clearInterval(this.greetingTimer);
        const queued = this.queue.splice(0);
        queued.forEach((message) => this.post(message));
        this.resolveReady();
    }

    /**
     * Handle a message from the frame.
     *
     * @param {MessageEvent} event The message event.
     */
    onMessage(event) {
        if (event.source !== this.frame.contentWindow || event.origin !== this.origin) {
            return;
        }
        let message;
        try {
            message = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;
        } catch (e) {
            return;
        }
        if (!message || typeof message !== 'object') {
            return;
        }

        if (typeof message.method === 'string') {
            this.handleMethodMessage(message);
            return;
        }

        if (message.id !== undefined && this.requests.has(message.id)) {
            const request = this.requests.get(message.id);
            this.requests.delete(message.id);
            window.clearTimeout(request.timer);
            if (message.error) {
                request.reject(new Error(message.message || message.error));
            } else {
                request.resolve(message.result);
            }
        }
    }

    /**
     * Handle an incoming method call from the frame.
     *
     * @param {object} message Parsed message with a method property.
     */
    handleMethodMessage(message) {
        const [scope, name] = message.method.split('::');
        if (scope !== this.scope || !name) {
            return;
        }
        if (name === '__ready') {
            const params = message.params;
            const type = (params && typeof params === 'object') ? params.type : params;
            // The frame announced itself: it only sends once it got an answer, so always answer.
            // A second answer is harmless: the frame ignores "__ready" once it is ready.
            if (type === 'publish-request') {
                this.post({method: this.scoped('__ready'), params: {type: 'publish-reply', publish: []}}, true);
            } else if (type === 'ping') {
                this.post({method: this.scoped('__ready'), params: 'pong'}, true);
            }
            this.markConnected();
            return;
        }
        if (message.id === undefined && this.handlers.has(name)) {
            this.handlers.get(name).forEach((handler) => handler(message.params));
        }
    }

    /**
     * Call a method in the frame.
     *
     * @param {string} method Method name.
     * @param {*} params Parameters.
     * @returns {Promise} Resolves with the result.
     */
    call(method, params) {
        lastRequestId++;
        const id = lastRequestId;
        return new Promise((resolve, reject) => {
            const timer = window.setTimeout(() => {
                this.requests.delete(id);
                reject(new Error('No answer from the video frame: ' + method));
            }, REQUEST_TIMEOUT);
            this.requests.set(id, {resolve, reject, timer});
            const message = {id: id, method: this.scoped(method)};
            if (params !== undefined) {
                message.params = params;
            }
            this.post(message);
        });
    }

    /**
     * Listen to a notification of the frame.
     *
     * @param {string} name Notification name without scope.
     * @param {Function} handler Handler receiving the parameters.
     */
    on(name, handler) {
        if (!this.handlers.has(name)) {
            this.handlers.set(name, new Set());
        }
        this.handlers.get(name).add(handler);
    }

    /**
     * Stop listening and fail open requests.
     */
    destroy() {
        window.removeEventListener('message', this.onMessage);
        window.clearInterval(this.greetingTimer);
        this.requests.forEach((request) => {
            window.clearTimeout(request.timer);
            request.reject(new Error('Channel closed'));
        });
        this.requests.clear();
        this.handlers.clear();
    }
}
