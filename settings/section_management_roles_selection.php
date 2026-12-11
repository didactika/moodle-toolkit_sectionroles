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
 * Role selection page for a specific section in tool_sectionroles.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/course/format/toolkit/lib.php');

use tool_sectionroles\sectionroles_manager;

global $DB, $PAGE, $OUTPUT;

$courseid  = required_param('courseid', PARAM_INT);
$sectionid = required_param('sectionid', PARAM_INT);

admin_externalpage_setup('tool_sectionroles_management');

$PAGE->set_url(new moodle_url('/course/format/toolkit/tool/sectionroles/settings/section_management_roles_selection.php', [
    'courseid' => $courseid,
    'sectionid' => $sectionid
]));
$PAGE->set_pagelayout('course');
$PAGE->set_title(\format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'section_management_roles_selection:title'));
$PAGE->set_heading(\format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'section_management_roles_selection:title'));

$course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);
$section = $DB->get_record('course_sections', ['id' => $sectionid, 'course' => $courseid], '*', MUST_EXIST);
$sectionname = !empty($section->name) ? format_string($section->name) : get_string('section') . ' ' . $section->section;

$backurl = new moodle_url('/course/format/toolkit/tool/sectionroles/settings/course_sections_management.php');

echo $OUTPUT->header();
echo html_writer::start_div('ftk');

$header = html_writer::start_tag('header', ['data-region' => 'page-header']);
$header .= html_writer::start_div('ftk-header-row');
$header .= html_writer::start_div('ftk-header-main');
$header .= html_writer::span($OUTPUT->pix_icon('i/permissions', ''), 'icon-box', ['aria-hidden' => 'true']);
$header .= html_writer::div(
    html_writer::tag(
        'h2',
        \format_toolkit\features\lang_manager::get_string(
            'tool_sectionroles',
            'section_management_roles_selection:page_heading',
            $sectionname
        ),
        ['class' => 'h4 ftk-title']
    ) . html_writer::tag('p', format_string($course->fullname), ['class' => 'ftk-subtitle'])
);
$header .= html_writer::end_div();
$header .= html_writer::div(
    html_writer::link(
        $backurl,
        $OUTPUT->pix_icon('t/left', '') . ' '
            . \format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'section_management_roles_selection:back_to_menu'),
        ['class' => 'btn btn-outline-secondary']
    ),
    'ftk-header-actions'
);
$header .= html_writer::end_div();
$header .= html_writer::end_tag('header');
echo $header;

$coursecontext = \context_course::instance(SITEID);
$roleoptions = get_assignable_roles($coursecontext);

$table = sectionroles_manager::get_table_name();
$assignedrolesrecords = $DB->get_records($table, ['sectionid' => $sectionid]);
$assignedroleids = array_map(function($r) { return $r->roleid; }, $assignedrolesrecords);

$assigned = [];
$notassigned = [];

foreach ($roleoptions as $roleid => $rolename) {
    $roleobj = (object)[
        'id' => $roleid,
        'name' => $rolename
    ];
    if (in_array($roleid, $assignedroleids)) {
        $assigned[] = $roleobj;
    } else {
        $notassigned[] = $roleobj;
    }
}
?>

<section class="card">
    <div class="card-body">
        <form id="rolesform">
            <div class="ftk-dual-grid">
                <div>
                    <label for="assigned-roles" class="ftk-field-label">
                        <?php echo \format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'section_management_roles_selection:roles_with_permission'); ?>
                    </label>
                    <select id="assigned-roles" size="10" class="form-control" style="height: 300px;" multiple>
                        <?php foreach ($assigned as $r): ?>
                            <option value="<?php echo $r->id; ?>"><?php echo $r->name; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="ftk-dual-actions">
                    <button type="button" id="add-role" class="btn btn-primary btn-block">
                        <?php echo \format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'section_management_roles_selection:add'); ?>
                    </button>
                    <button type="button" id="remove-role" class="btn btn-outline-secondary btn-block">
                        <?php echo \format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'section_management_roles_selection:remove'); ?>
                    </button>
                </div>

                <div>
                    <label for="available-roles" class="ftk-field-label">
                        <?php echo \format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'section_management_roles_selection:roles_without_permission'); ?>
                    </label>
                    <select id="available-roles" size="10" class="form-control" style="height: 300px;" multiple>
                        <?php foreach ($notassigned as $r): ?>
                            <option value="<?php echo $r->id; ?>"><?php echo $r->name; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </form>
    </div>
</section>

<?php
\tool_sectionroles\feature::register_amd();

$PAGE->requires->js_call_amd('tool_sectionroles/section_management_roles_selection', 'init', [$sectionid]);

echo html_writer::end_div();
echo $OUTPUT->footer();
