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
 * Course & section selector with search.
 *
 * @module     tool_sectionroles/course_sections_management
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Ajax from 'core/ajax';
import {addNotification, exception as displayException} from 'core/notification';

const SELECTORS = {
    courseSelectorWrapper: '#course-selector',
    courseSelect: '#course-list',
    sectionSelectorWrapper: '#section-selector',
    sectionSelect: '#section-list',
    courseSearch: '#course-search',
    manageRolesBtn: '#manage-roles',
};

export const init = (strings = {}) => {
    courseSearch();
    courseChange();
    manageRolesButton(strings);
};

const courseSearch = () => {
    const searchInput = document.querySelector(SELECTORS.courseSearch);

    if (!searchInput) {
        return;
    }

    let debounce;

    searchInput.addEventListener('input', (e) => {
        clearTimeout(debounce);

        debounce = setTimeout(() => {
            loadCourses(e.target.value.trim());
        }, 300);
    });
};

const loadCourses = (query) => {
    Ajax.call([{
        methodname: 'tool_sectionroles_get_courses',
        args: {query},
    }])[0]
        .then(renderCourseSelector)
        .catch(displayException);
};

const renderCourseSelector = (courses) => {
    const wrapper = document.querySelector(SELECTORS.courseSelectorWrapper);
    if (!wrapper) {
        return;
    }

    let options = '';
    courses.forEach((c) => {
        options += `<option value="${c.id}">${c.name} (${c.numsections})</option>`;
    });

    wrapper.innerHTML = `<select id="course-list" size="10" class="form-control" style="height:300px">${options}</select>`;
    courseChange();
};

const courseChange = () => {
    const courseSelect = document.querySelector(SELECTORS.courseSelect);
    const sectionSelect = document.querySelector(SELECTORS.sectionSelect);

    if (!courseSelect || !sectionSelect) {
        return;
    }

    courseSelect.addEventListener('change', () => {
        const courseid = Number(courseSelect.value);
        sectionSelect.innerHTML = '';

        if (!courseid) {
            return;
        }

        loadSections(courseid);
    });
};

const loadSections = (courseid) => {
    Ajax.call([{
        methodname: 'tool_sectionroles_get_course_sections',
        args: {courseid},
    }])[0]
        .then(renderSections)
        .catch(displayException);
};

const renderSections = (sections) => {
    const wrapper = document.querySelector(SELECTORS.sectionSelectorWrapper);
    if (!wrapper) {
        return;
    }

    let options = '';
    sections.forEach((s) => {
        const hidden = !s.visible;
        const style = hidden ? 'style="color: #808080; font-style: italic;"' : '';
        const icon = hidden ? ' 👁️‍🗨️' : '';
        const editors = s.assignededitors || 0;
        options += `<option value="${s.id}" ${style}>${s.name} (${editors})${icon}</option>`;
    });

    wrapper.innerHTML = `<select id="section-list" size="10" class="form-control" style="height:300px">${options}</select>`;
};

const manageRolesButton = (strings = {}) => {
    const button = document.querySelector(SELECTORS.manageRolesBtn);

    if (!button) {
        return;
    }

    button.addEventListener('click', () => {
        const courseSelect = document.querySelector(SELECTORS.courseSelect);
        const sectionSelect = document.querySelector(SELECTORS.sectionSelect);

        if (!courseSelect || !sectionSelect) {
            return;
        }

        const courseid = courseSelect.value;
        const sectionid = sectionSelect.value;

        if (!courseid || !sectionid) {
            const msg = strings.selectCourseAndSection || '';
            if (msg) {
                const region = document.getElementById('user-notifications');
                if (region) {
                    region.querySelectorAll('.alert-warning').forEach((el) => {
                        if (el.textContent.includes(msg)) {
                            el.remove();
                        }
                    });
                }
                addNotification({
                    message: msg,
                    type: 'warning',
                });
            }
            return;
        }

        const baseUrl = button.dataset.url;
        const url = new URL(baseUrl, window.location.origin);

        url.searchParams.set('courseid', courseid);
        url.searchParams.set('sectionid', sectionid);

        window.location.href = url.toString();
    });
};

export default {
    init,
};
