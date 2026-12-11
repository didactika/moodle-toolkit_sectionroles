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

use core\output\local\action_menu\subpanel;
use core\output\action_link;
use renderer_base;
use stdClass;
use section_info;
use pix_icon;
use tool_sectionroles\feature;
use format_toolkit\features\template_manager;

/**
 * Custom subpanel for section role selection in Toolkit format.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @author     Miguel Rivas Morantes <miguelrivasmorantes@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class role_selector_subpanel extends subpanel {

    /** @var array Roles data with id, name, checked */
    protected array $rolesdata;

    /** @var section_info|stdClass Course section */
    protected section_info|stdClass $section;

    /**
     * Constructor.
     *
     * @param string $text Label for the submenu trigger.
     * @param array $rolesdata Roles list data.
     * @param section_info|stdClass $section Section object.
     * @param array|null $attributes HTML attributes for the link.
     * @param pix_icon|null $icon Icon for the trigger.
     */
    public function __construct(
        string $text,
        array $rolesdata,
        section_info|stdClass $section,
        ?array $attributes = null,
        ?pix_icon $icon = null
    ) {
        parent::__construct($text, new class implements \renderable {}, $attributes, $icon);
        $this->rolesdata = $rolesdata;
        $this->section = $section;
    }

    /**
     * Exports this subpanel for template rendering, providing the subpanel HTML directly.
     *
     * @param renderer_base $output
     * @return stdClass
     */
    public function export_for_template(renderer_base $output): stdClass {
        $data = action_link::export_for_template($output);
        $data->instance = self::$instance++;
        $data->subpanelcontent = $this->render_content();
        $data->itemicon = $data->icon;
        unset($data->icon);
        return $data;
    }

    /**
     * Renders the role selection checkboxes and initializes the AMD handler.
     *
     * @return string HTML content.
     */
    protected function render_content(): string {
        feature::register_amd();

        $context = [
            'sectionid' => (int)$this->section->id,
            'roles' => $this->rolesdata,
        ];

        return template_manager::render('tool_sectionroles', 'role_selector_items', $context);
    }
}
