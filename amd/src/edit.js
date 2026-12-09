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
 * Sort the clips on the timeline by drag and drop (or with the keyboard through Moodle's move dialog).
 *
 * @module     mod_videotimeline/edit
 * @copyright  2026 Moodle in Niedersachsen e. V.
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import $ from 'jquery';
import Ajax from 'core/ajax';
import Notification from 'core/notification';
import SortableList from 'core/sortable_list';

/**
 * Number the clips again after a move.
 *
 * @param {HTMLElement} list The timeline list.
 */
const renumber = (list) => {
    list.querySelectorAll('[data-region="clipnumber"]').forEach((element, index) => {
        element.textContent = String(index + 1);
    });
};

/**
 * Make the timeline sortable and store a new order on the server.
 *
 * @param {string} listid Id of the timeline list.
 * @param {number} cmid Course module id.
 */
export const init = (listid, cmid) => {
    const list = document.getElementById(listid);
    if (!list) {
        return;
    }
    const sortable = new SortableList(list, {moveHandlerSelector: '[data-drag-type="move"]', isHorizontal: true});
    sortable.getElementName = (element) => Promise.resolve(element.attr('data-cliptitle'));

    $(list).on(SortableList.EVENTS.DROP, '[data-itemid]', (event, info) => {
        if (!info.positionChanged) {
            return;
        }
        const itemids = Array.from(list.querySelectorAll('[data-itemid]')).map((element) => Number(element.dataset.itemid));
        renumber(list);
        Ajax.call([{
            methodname: 'mod_videotimeline_reorder_items',
            args: {cmid: cmid, itemids: itemids},
        }])[0].then((result) => result).catch(Notification.exception);
    });
};
