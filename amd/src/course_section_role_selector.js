/**
 * Module to manage the role selector in Toolkit sections.
 *
 * @module     tool_sectionroles/course_section_role_selector
 * @copyright  2026 Didactika.org
 * @author     Miguel Rivas Morantes <miguelrivasmorantes@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import $ from 'jquery';
import Ajax from 'core/ajax';
import Notification from 'core/notification';

/**
 * Helper function to visually change the icon.
 *
 * @param {jQuery} icon The icon element.
 * @param {boolean} checked Whether it should be checked or not.
 */
const toggleIcon = (icon, checked) => {
    if (checked) {
        icon.removeClass('fa-square far text-muted')
            .addClass('fa-check-square fa fas text-primary');
    } else {
        icon.removeClass('fa-check-square fa fas text-primary')
            .addClass('fa-square far text-muted');
    }
};

let listenerAttached = false;

/**
 * Initializes the role selector for a specific section.
 *
 * @param {string} containerId The ID selector of the HTML container.
 * @param {int} sectionId The ID of the section.
 */
export const init = (containerId, sectionId) => {
    if (containerId && sectionId) {
        $(containerId).attr('data-sectionid', sectionId);
    }

    if (!listenerAttached) {
        listenerAttached = true;

        $(document).on('click', '.role-selector-item', (e) => {
            e.preventDefault();
            e.stopPropagation();

            const item = $(e.currentTarget);
            const icon = item.find('.checkbox-icon');
            const roleId = item.data('roleid');
            const targetSectionId = item.data('sectionid') || item.closest('[data-sectionid]').data('sectionid') || sectionId;

            if (!roleId || !targetSectionId) {
                return;
            }

            const isChecked = item.attr('data-checked') === '1' || icon.hasClass('fa-check-square');
            const newChecked = !isChecked;
            const action = isChecked ? 'remove' : 'add';

            // Optimistic UI update.
            item.attr('data-checked', newChecked ? '1' : '0');
            toggleIcon(icon, newChecked);

            Ajax.call([{
                methodname: 'tool_sectionroles_update_section_role',
                args: {
                    sectionids: [targetSectionId],
                    roleids: [roleId],
                    action: action
                }
            }])[0].catch((ex) => {
                item.attr('data-checked', isChecked ? '1' : '0');
                toggleIcon(icon, isChecked);
                Notification.exception(ex);
            });
        });
    }
};
