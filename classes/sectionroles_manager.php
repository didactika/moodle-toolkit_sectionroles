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
use section_info;
use stdClass;

/**
 * Data management and permission checking for section roles.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @author     Miguel Rivas Morantes <miguelrivasmorantes@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class sectionroles_manager {

    /** @var string|null Cached table name */
    protected static ?string $tablename = null;

    /**
     * Resolves the database table name for tool_sectionroles.
     */
    public static function get_table_name(): string {
        global $DB;
        if (self::$tablename !== null) {
            return self::$tablename;
        }

        $dbman = $DB->get_manager();
        if ($dbman->table_exists('tool_sectionroles')) {
            self::$tablename = 'tool_sectionroles';
            return self::$tablename;
        }

        // Self-heal if the table does not exist yet (e.g. non-native subplugin on fresh install).
        \format_toolkit\features\feature_manager::ensure_feature_tables('tool_sectionroles', true);

        self::$tablename = 'tool_sectionroles';
        return self::$tablename;
    }

    /**
     * Checks if the user has custom permission in the section according to assigned roles.
     *
     * @param section_info|stdClass $section Section object.
     * @param int $userid User ID.
     * @return bool True if permitted, false otherwise.
     */
    public static function has_custom_permission(section_info|stdClass $section, int $userid): bool {
        global $DB;

        if (empty($section->id)) {
            return true;
        }

        if (is_siteadmin($userid)) {
            return true;
        }

        $context = context_course::instance($section->course);

        // System managers with manageactivities capability can edit everything.
        $systemcontext = context_system::instance();
        if (has_capability('moodle/course:manageactivities', $systemcontext, $userid)) {
            return true;
        }

        // Exemption capability for bulk editors.
        if (has_capability('format/toolkit:bulkedit', $context, $userid)) {
            return true;
        }

        $table = self::get_table_name();
        $allowed_roles = $DB->get_fieldset_select(
            $table,
            'roleid',
            'sectionid = ?',
            [$section->id]
        );

        if (empty($allowed_roles)) {
            return true;
        }

        $user_roles = get_user_roles($context, $userid);
        foreach ($user_roles as $role) {
            if (in_array($role->roleid, $allowed_roles)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Retrieves roles data for the section to display in the selector subpanel.
     *
     * @param section_info|stdClass $section Course section.
     * @param context_course $context Course context.
     * @return array
     */
    public static function get_section_roles_data(section_info|stdClass $section, context_course $context): array {
        global $DB;

        $table = self::get_table_name();
        $activos = $DB->get_fieldset_select(
            $table,
            'roleid',
            'sectionid = ?',
            [$section->id]
        );

        $rolesoptions = [];
        $assignableroles = get_roles_for_contextlevels(CONTEXT_COURSE);
        $allroles = get_all_roles();

        foreach ($allroles as $role) {
            if (in_array($role->id, $assignableroles)) {
                $rolesoptions[] = [
                    'id' => (int)$role->id,
                    'name' => role_get_name($role, $context),
                    'checked' => in_array($role->id, $activos),
                ];
            }
        }

        return $rolesoptions;
    }
}
