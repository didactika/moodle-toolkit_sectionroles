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

namespace tool_sectionroles\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use tool_sectionroles\sectionroles_manager;

/**
 * External web service to retrieve sections with editor count.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @author     Miguel Rivas Morantes <miguelrivasmorantes@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_course_sections extends external_api {

    public static function get_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course ID'),
        ]);
    }

    public static function get(int $courseid): array {
        global $DB;

        self::validate_parameters(self::get_parameters(), [
            'courseid' => $courseid,
        ]);

        if (!$DB->record_exists('course', ['id' => $courseid])) {
            throw new \moodle_exception('invalidcourse', 'error');
        }

        $context = \context_course::instance($courseid);
        self::validate_context($context);

        require_capability('moodle/course:view', $context);

        $table = sectionroles_manager::get_table_name();

        $sql = "
            SELECT
                cs.id,
                cs.section,
                cs.name,
                cs.visible,
                (SELECT COUNT(DISTINCT sr.roleid)
                   FROM {{$table}} sr
                  WHERE sr.sectionid = cs.id) AS assignededitors
            FROM {course_sections} cs
            WHERE cs.course = :courseid
            ORDER BY cs.section ASC
        ";

        $records = $DB->get_records_sql($sql, ['courseid' => $courseid]);

        $result = [];
        foreach ($records as $record) {
            $name = $record->name;
            if (empty($name)) {
                $name = get_string('section') . ' ' . $record->section;
            }

            $result[] = [
                'id' => (int)$record->id,
                'section' => (int)$record->section,
                'name' => format_string($name, true, ['context' => $context]),
                'visible' => (bool)$record->visible,
                'assignededitors' => (int)$record->assignededitors,
            ];
        }

        return $result;
    }

    public static function get_returns(): external_multiple_structure {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Section ID'),
                'section' => new external_value(PARAM_INT, 'Section Number'),
                'name' => new external_value(PARAM_TEXT, 'Section Name'),
                'visible' => new external_value(PARAM_BOOL, 'Is section visible'),
                'assignededitors' => new external_value(PARAM_INT, 'Number of assigned roles as editor'),
            ])
        );
    }
}
