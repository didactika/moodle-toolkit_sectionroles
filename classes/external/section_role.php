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
use core_external\external_multiple_structure;
use core_external\external_value;
use core_external\external_single_structure;
use tool_sectionroles\sectionroles_manager;

/**
 * External web service to update section role assignments.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @author     Miguel Rivas Morantes <miguelrivasmorantes@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class section_role extends external_api {

    public static function update_parameters(): external_function_parameters {
        return new external_function_parameters([
            'sectionids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Section ID')
            ),
            'roleids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Role ID')
            ),
            'action' => new external_value(PARAM_TEXT, 'add or remove')
        ]);
    }

    public static function update($sectionids = null, $roleids = null, $action = null) {
        global $DB;

        $params = self::validate_parameters(self::update_parameters(), [
            'sectionids' => $sectionids,
            'roleids'    => $roleids,
            'action'     => $action
        ]);

        $sectionids = $params['sectionids'];
        $roleids    = $params['roleids'];
        $action     = $params['action'];

        $results = [];
        $table = sectionroles_manager::get_table_name();

        foreach ($sectionids as $sectionid) {
            $section = $DB->get_record('course_sections', ['id' => $sectionid], '*', IGNORE_MISSING);
            if (!$section) {
                foreach ($roleids as $roleid) {
                    $results[] = ['sectionid' => $sectionid, 'roleid' => $roleid, 'status' => 'invalid_section'];
                }
                continue;
            }

            $context = \context_course::instance($section->course);
            self::validate_context($context);

            foreach ($roleids as $roleid) {
                $role = $DB->get_record('role', ['id' => $roleid], '*', IGNORE_MISSING);
                if (!$role) {
                    $results[] = ['sectionid' => $sectionid, 'roleid' => $roleid, 'status' => 'invalid_role'];
                    continue;
                }

                $record = $DB->get_record($table, [
                    'sectionid' => $sectionid,
                    'roleid'    => $roleid
                ]);

                if ($action === 'add') {
                    if (!$record) {
                        $DB->insert_record($table, [
                            'sectionid' => $sectionid,
                            'roleid'    => $roleid
                        ]);
                    }
                    $status = 'added';
                } elseif ($action === 'remove') {
                    if ($record) {
                        $DB->delete_records($table, [
                            'sectionid' => $sectionid,
                            'roleid'    => $roleid
                        ]);
                    }
                    $status = 'removed';
                } else {
                    $status = 'invalid_action';
                }

                $results[] = [
                    'sectionid' => $sectionid,
                    'roleid'    => $roleid,
                    'status'    => $status
                ];
            }
        }

        return $results;
    }

    public static function update_returns(): external_multiple_structure {
        return new external_multiple_structure(
            new external_single_structure([
                'sectionid' => new external_value(PARAM_INT, 'Section ID'),
                'roleid'    => new external_value(PARAM_INT, 'Role ID'),
                'status'    => new external_value(PARAM_TEXT, 'Status of the operation')
            ])
        );
    }
}
