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
use core_external\external_value;
use core_external\external_single_structure;
use core_external\external_multiple_structure;
use core_external\external_function_parameters;
use context_system;

/**
 * External web service to search courses using Toolkit format.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @author     Miguel Rivas Morantes <miguelrivasmorantes@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_courses extends external_api {

    public static function get_parameters() {
        return new external_function_parameters([
            'query' => new external_value(PARAM_TEXT, 'Search query', VALUE_DEFAULT, '')
        ]);
    }

    public static function get($query = '') {
        global $DB;

        $params = self::validate_parameters(self::get_parameters(), ['query' => $query]);
        $query = $params['query'];

        $context = context_system::instance();
        self::validate_context($context);
        require_capability('moodle/site:config', $context);

        $sqlparams = ['format' => 'toolkit'];
        $wherequery = '';
        if ($query !== '') {
            $wherequery = ' AND ' . $DB->sql_like('c.fullname', ':querylike', false);
            $sqlparams['querylike'] = '%' . $DB->sql_like_escape($query) . '%';
        }

        $sql = "
            SELECT c.id, c.fullname, COUNT(cs.id) AS numsections
              FROM {course} c
         LEFT JOIN {course_sections} cs ON cs.course = c.id
             WHERE c.format = :format
                   {$wherequery}
          GROUP BY c.id, c.fullname
          ORDER BY c.fullname
        ";

        $courses = $DB->get_records_sql($sql, $sqlparams, 0, 50);

        $result = [];
        foreach ($courses as $course) {
            $coursecontext = \context_course::instance($course->id);
            $result[] = [
                'id' => $course->id,
                'name' => format_string($course->fullname, true, ['context' => $coursecontext]),
                'numsections' => (int)$course->numsections
            ];
        }

        return $result;
    }

    public static function get_returns() {
        return new external_multiple_structure(
            new external_single_structure([
                'id' => new external_value(PARAM_INT, 'Course ID'),
                'name' => new external_value(PARAM_TEXT, 'Course Fullname'),
                'numsections' => new external_value(PARAM_INT, 'Number of sections')
            ])
        );
    }
}
