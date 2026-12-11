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

/**
 * Web service function definitions for tool_sectionroles.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'tool_sectionroles_update_section_role' => [
        'classname'   => 'tool_sectionroles\external\section_role',
        'methodname'  => 'update',
        'classpath'   => 'course/format/toolkit/externallib.php',
        'description' => 'Update role permissions in a section',
        'type'        => 'write',
        'ajax'        => true,
    ],
    'tool_sectionroles_get_course_sections' => [
        'classname'   => 'tool_sectionroles\external\get_course_sections',
        'methodname'  => 'get',
        'classpath'   => 'course/format/toolkit/externallib.php',
        'description' => 'It obtains the course sections with their editor numbers',
        'type'        => 'read',
        'ajax'        => true,
    ],
    'tool_sectionroles_get_courses' => [
        'classname'   => 'tool_sectionroles\external\get_courses',
        'methodname'  => 'get',
        'classpath'   => 'course/format/toolkit/externallib.php',
        'description' => 'It obtains the courses',
        'type'        => 'read',
        'ajax'        => true,
    ],
];
