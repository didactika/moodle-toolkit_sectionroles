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
 * Settings configuration for tool_sectionroles subplugin.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @author     Maikol Toyo <maikoladriantoyoroque@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    if (!$ADMIN->locate('tool_sectionroles_massive')) {
        $strmassive = \format_toolkit\features\lang_manager::get_string(
            'tool_sectionroles',
            'settingpage:massive_section_permissions'
        );
        $strmanagement = \format_toolkit\features\lang_manager::get_string(
            'tool_sectionroles',
            'settingpage:course_sections_management'
        );

        $massivepage = new admin_externalpage(
            'tool_sectionroles_massive',
            $strmassive,
            new moodle_url('/course/format/toolkit/tool/sectionroles/settings/massive_section_permissions.php'),
            'moodle/site:config'
        );

        $managementpage = new admin_externalpage(
            'tool_sectionroles_management',
            $strmanagement,
            new moodle_url('/course/format/toolkit/tool/sectionroles/settings/course_sections_management.php'),
            'moodle/site:config'
        );

        if ($ADMIN->locate('format_toolkit_category')) {
            $ADMIN->add('format_toolkit_category', $massivepage);
            $ADMIN->add('format_toolkit_category', $managementpage);
        } else {
            $ADMIN->add('formatsettings', $massivepage);
            $ADMIN->add('formatsettings', $managementpage);
        }
    }
}
