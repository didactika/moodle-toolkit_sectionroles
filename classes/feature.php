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

use format_toolkit\features\tool_base;
use format_toolkit\features\feature_manager;
use section_info;
use stdClass;
use action_menu;
use core_courseformat\base as course_format;
use pix_icon;

/**
 * Main feature class for tool_sectionroles.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @author     Maikol Toyo <maikoladriantoyoroque@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class feature extends tool_base {

    /**
     * Determines whether the user has custom permission on the section.
     *
     * @param section_info|stdClass $section The section object.
     * @param int $userid The user ID being evaluated.
     * @return bool|null True/False or null to abstain.
     */
    public function check_section_permission(section_info|stdClass $section, int $userid): ?bool {
        return sectionroles_manager::has_custom_permission($section, $userid);
    }

    /**
     * Injects the section role editor subpanel into the section control action menu.
     *
     * @param action_menu $menu The section action menu.
     * @param section_info $section The section object.
     * @param course_format $format The course format instance.
     */
    public function extend_section_control_menu(action_menu $menu, section_info $section, course_format $format): void {
        $context = $format->get_context();

        if (has_capability('format/toolkit:edit_selected_sections', $context)
            || is_siteadmin()) {

            self::register_amd();

            $rolesdata = sectionroles_manager::get_section_roles_data($section, $context);
            $rolespanel = new \tool_sectionroles\output\role_selector_subpanel(
                $this->get_string('editsectionroles'),
                $rolesdata,
                $section,
                ['class' => 'dropdown-item dropdown-toggle'],
                new pix_icon('i/user', '')
            );

            $menu->add($rolespanel);
        }
    }

    /**
     * Registers require.js paths for tool_sectionroles AMD modules.
     */
    public static function register_amd(): void {
        global $CFG, $PAGE;

        $dir = feature_manager::get_component_directory('tool_sectionroles');
        if ($dir && strpos($dir, $CFG->dirroot) === 0) {
            $rel = substr($dir, strlen($CFG->dirroot)) . '/amd/build';
            $amdurl = new \moodle_url($rel);
        } else {
            $amdurl = new \moodle_url('/course/format/toolkit/tool/sectionroles/amd/build');
        }

        $PAGE->requires->js_amd_inline("
            require.config({
                paths: {
                    'tool_sectionroles/course_section_role_selector': '{$amdurl->out(false)}/course_section_role_selector.min',
                    'tool_sectionroles/course_sections_management': '{$amdurl->out(false)}/course_sections_management.min',
                    'tool_sectionroles/section_management_roles_selection': '{$amdurl->out(false)}/section_management_roles_selection.min'
                }
            });
        ");
    }

    /**
     * Executes security checks and body classes before HTTP headers are sent.
     */
    public function before_http_headers(): void {
        sectionroles_security::run_all();
        self::register_amd();
    }

    /**
     * Returns administrative settings links for section roles.
     *
     * @return array
     */
    public function get_settings_links(): array {
        return [
            [
                'url' => new \moodle_url('/course/format/toolkit/tool/sectionroles/settings/course_sections_management.php'),
                'title' => $this->get_string('settingpage:course_sections_management'),
            ],
            [
                'url' => new \moodle_url('/course/format/toolkit/tool/sectionroles/settings/massive_section_permissions.php'),
                'title' => $this->get_string('settingpage:massive_section_permissions'),
            ],
        ];
    }
}
