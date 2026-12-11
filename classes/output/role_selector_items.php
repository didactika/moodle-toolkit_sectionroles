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

namespace tool_sectionroles\output;

use renderable;
use templatable;
use core\output\named_templatable;
use renderer_base;
use section_info;
use stdClass;

/**
 * Renderable items for the section role selector subpanel.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @author     Miguel Rivas Morantes <miguelrivasmorantes@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class role_selector_items implements renderable, templatable, named_templatable {

    public array $roles;
    protected section_info|stdClass $section;

    public function __construct(array $roles, section_info|stdClass $section) {
        $this->roles = $roles;
        $this->section = $section;
    }

    public function export_for_template(renderer_base $output) {
        return [
            'roles' => $this->roles,
            'sectionid' => $this->section->id
        ];
    }

    public function get_template_name(renderer_base $renderer): string {
        return 'format_toolkit/role_selector_items';
    }
}
