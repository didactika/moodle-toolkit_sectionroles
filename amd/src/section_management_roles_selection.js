// This file is part of Moodle - http://moodle.org/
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
 * Module for managing the allowed roles in a Toolkit section.
 * Allows you to add or remove editing roles and move them between boxes in real time.
 *
 * @module     tool_sectionroles/section_management_roles_selection
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import Notification from 'core/notification';

/**
 * Moves selected options from one <select> to another.
 *
 * @param {HTMLSelectElement} fromSelect
 * @param {HTMLSelectElement} toSelect
 * @param {number[]} selectedValues
 */
const moveOptions = (fromSelect, toSelect, selectedValues) => {
    Array.from(fromSelect.selectedOptions).forEach(option => {
        const value = parseInt(option.value, 10);
        if (selectedValues.includes(value)) {
            fromSelect.removeChild(option);
            toSelect.appendChild(option);
        }
    });
};

/**
 * Initializes the role selector events.
 *
 * @param {number} sectionId
 */
export const init = (sectionId) => {
    const addBtn = document.getElementById('add-role');
    const removeBtn = document.getElementById('remove-role');
    const assignedSelect = document.getElementById('assigned-roles');
    const availableSelect = document.getElementById('available-roles');

    if (!addBtn || !removeBtn || !assignedSelect || !availableSelect) {
        return;
    }

    addBtn.addEventListener('click', () => {
        const selected = Array.from(availableSelect.selectedOptions)
            .map(option => parseInt(option.value, 10));

        if (!selected.length) {
            return;
        }

        Ajax.call([{
            methodname: 'tool_sectionroles_update_section_role',
            args: {
                sectionids: [sectionId],
                roleids: selected,
                action: 'add',
            },
        }])[0]
            .then(() => {
                moveOptions(availableSelect, assignedSelect, selected);
                return true;
            })
            .catch(error => {
                Notification.exception(error);
            });
    });

    removeBtn.addEventListener('click', () => {
        const selected = Array.from(assignedSelect.selectedOptions)
            .map(option => parseInt(option.value, 10));

        if (!selected.length) {
            return;
        }

        Ajax.call([{
            methodname: 'tool_sectionroles_update_section_role',
            args: {
                sectionids: [sectionId],
                roleids: selected,
                action: 'remove',
            },
        }])[0]
            .then(() => {
                moveOptions(assignedSelect, availableSelect, selected);
                return true;
            })
            .catch(error => {
                Notification.exception(error);
            });
    });
};

export default {
    init,
};
