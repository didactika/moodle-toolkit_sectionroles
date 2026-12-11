<?php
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

namespace tool_sectionroles;

use context_course;
use context_system;
use moodle_url;

/**
 * Security interceptors for section permissions.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @author     Miguel Rivas Morantes <miguelrivasmorantes@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sectionroles_security {

    public static function run_all(): void {
        self::restrict_modedit_access();
        self::hide_settings_tab();
        self::restrict_section_user_course_pages();
    }

    /**
     * Restricts access to modedit.php based on section permissions.
     */
    public static function restrict_modedit_access(): void {
        global $PAGE, $COURSE, $DB, $USER;

        if (empty($COURSE->id) || empty($COURSE->format) || $COURSE->format !== 'toolkit') {
            return;
        }

        if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'modedit.php') {
            return;
        }

        if (is_siteadmin()) {
            return;
        }

        $systemcontext = context_system::instance();
        if (has_capability('moodle/course:manageactivities', $systemcontext)) {
            return;
        }

        $sectioninfo = null;

        $update = optional_param('update', 0, PARAM_INT);
        $delete = optional_param('delete', 0, PARAM_INT);
        $cmid = $update ?: $delete;

        if ($cmid) {
            $cmrecord = $DB->get_record('course_modules', ['id' => $cmid], 'id, section, course', IGNORE_MISSING);
            if ($cmrecord) {
                $sectioninfo = $DB->get_record('course_sections', ['id' => $cmrecord->section], 'id, course', IGNORE_MISSING);
            }
        }

        if (!$sectioninfo) {
            $add = optional_param('add', '', PARAM_ALPHA);
            $sectionnum = optional_param('section', -1, PARAM_INT);
            if ($add && $sectionnum >= 0 && !empty($COURSE->id)) {
                $sectioninfo = $DB->get_record(
                    'course_sections',
                    ['course' => $COURSE->id, 'section' => $sectionnum],
                    'id, course',
                    IGNORE_MISSING
                );
            }
        }

        if (!$sectioninfo) {
            return;
        }

        if (!sectionroles_manager::has_custom_permission($sectioninfo, (int)$USER->id)) {
            redirect(
                new moodle_url('/course/view.php', ['id' => $COURSE->id]),
                get_string('accessdenied', 'admin'),
                null,
                \core\output\notification::NOTIFY_ERROR
            );
        }
    }

    /**
     * Hides the settings tab on activity pages if the user lacks section permission.
     */
    public static function hide_settings_tab(): void {
        global $PAGE, $COURSE, $DB, $USER;

        if (empty($COURSE->id) || empty($COURSE->format) || $COURSE->format !== 'toolkit') {
            return;
        }

        if (!$PAGE->cm || is_siteadmin()) {
            return;
        }

        $systemcontext = context_system::instance();
        if (has_capability('moodle/course:manageactivities', $systemcontext)) {
            return;
        }

        $sectioninfo = $DB->get_record('course_sections', ['id' => $PAGE->cm->section], 'id, course', IGNORE_MISSING);

        if (!$sectioninfo || sectionroles_manager::has_custom_permission($sectioninfo, (int)$USER->id)) {
            return;
        }

        $PAGE->add_body_class('toolkit-hide-module-settings');
    }

    /**
     * Restricts section-restricted users from accessing course-level management pages.
     */
    public static function restrict_section_user_course_pages(): void {
        global $PAGE, $COURSE;

        if (empty($COURSE->id) || empty($COURSE->format) || $COURSE->format !== 'toolkit') {
            return;
        }

        if (is_siteadmin()) {
            return;
        }

        $coursecontext = context_course::instance($COURSE->id);
        $systemcontext = context_system::instance();

        if (!has_capability('moodle/course:manageactivities', $coursecontext)
            || has_capability('moodle/course:manageactivities', $systemcontext)
            || has_capability('format/toolkit:bulkedit', $coursecontext)) {
            return;
        }

        $restricted_patterns = [
            '#/course/(completion|bulkcompletion|defaultcompletion)\.php#',
        ];

        $scriptpath = $_SERVER['SCRIPT_NAME'] ?? '';
        foreach ($restricted_patterns as $pattern) {
            if (preg_match($pattern, $scriptpath)) {
                redirect(
                    new moodle_url('/course/view.php', ['id' => $COURSE->id]),
                    get_string('accessdenied', 'admin'),
                    null,
                    \core\output\notification::NOTIFY_ERROR
                );
            }
        }

        $PAGE->add_body_class('toolkit-section-restricted');
    }
}
