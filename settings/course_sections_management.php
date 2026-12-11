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
 * Course sections management admin page for tool_sectionroles.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/course/format/toolkit/lib.php');

global $DB, $PAGE, $OUTPUT;

$title = \format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'settingpage:course_sections_management');
if (!\format_toolkit\features\feature_manager::handle_feature_status(
    'tool_sectionroles',
    $title,
    'tool_sectionroles_management'
)) {
    exit;
}

admin_externalpage_setup('tool_sectionroles_management');
$PAGE->set_pagetype('admin-setting-tool_sectionroles_management');

$sql = "
    SELECT c.id, c.fullname, COUNT(cs.id) AS numsections
      FROM {course} c
 LEFT JOIN {course_sections} cs ON cs.course = c.id
     WHERE c.format = :format
  GROUP BY c.id, c.fullname
  ORDER BY c.fullname
";

$courses = $DB->get_records_sql($sql, ['format' => 'toolkit']);

echo $OUTPUT->header();
echo html_writer::start_div('ftk');

$header = html_writer::start_tag('header', ['data-region' => 'page-header']);
$header .= html_writer::start_div('ftk-header-row');
$header .= html_writer::start_div('ftk-header-main');
$header .= html_writer::span($OUTPUT->pix_icon('i/course', ''), 'icon-box', ['aria-hidden' => 'true']);
$header .= html_writer::div(
    html_writer::div(
        html_writer::tag(
            'h2',
            \format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'course_sections_management:title'),
            ['class' => 'h4 ftk-title']
        ) . html_writer::span((string)count($courses), 'badge badge-pill badge-secondary'),
        'ftk-title-row'
    )
);
$header .= html_writer::end_div();
$header .= html_writer::end_div();
$header .= html_writer::end_tag('header');
echo $header;

if (!\format_toolkit\features\feature_manager::is_feature_enabled('tool_sectionroles')) {
    echo html_writer::div(
        html_writer::span($OUTPUT->pix_icon('i/warning', ''), 'icon-box', ['aria-hidden' => 'true'])
            . html_writer::div(
                s(\format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'sectionroles:disabled_warning')),
                'ftk-alert-body'
            ),
        'alert alert-warning ftk-alert-rich mb-0',
        ['role' => 'alert']
    );
}

$rolesurl = (new moodle_url(
    '/course/format/toolkit/tool/sectionroles/settings/section_management_roles_selection.php'
))->out(false);

\tool_sectionroles\feature::register_amd();

$PAGE->requires->js_call_amd(
    'tool_sectionroles/course_sections_management',
    'init',
    [[
        'selectCourseAndSection' => \format_toolkit\features\lang_manager::get_string(
            'tool_sectionroles',
            'course_sections_management:select_course_and_section'
        ),
    ]]
);
?>

<div class="ftk-split-grid">
    <section class="card">
        <header class="card-header ftk-panel-head">
            <h3 class="ftk-panel-title">
                <?php echo \format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'course_sections_management:courses'); ?>
            </h3>
        </header>
        <div class="card-body">
            <div class="ftk-search-wrap mb-3">
                <?php echo $OUTPUT->pix_icon('i/search', ''); ?>
                <input
                    type="search"
                    id="course-search"
                    class="form-control"
                    placeholder="<?php echo get_string('search', 'core'); ?>"
                    aria-label="<?php echo get_string('search', 'core'); ?>"
                    autocomplete="off"
                >
            </div>
            <div id="course-selector">
                <select id="course-list" size="10" class="form-control" style="height: 300px">
                    <?php foreach ($courses as $c): ?>
                        <option value="<?php echo $c->id; ?>">
                            <?php echo format_string($c->fullname) . ' (' . $c->numsections . ')'; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </section>

    <section class="card">
        <header class="card-header ftk-panel-head">
            <h3 class="ftk-panel-title">
                <?php echo \format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'course_sections_management:selected_course_sections'); ?>
            </h3>
        </header>
        <div class="card-body">
            <div id="section-selector">
                <select id="section-list" size="10" class="form-control" style="height: 300px">
                </select>
            </div>
        </div>
        <footer class="card-footer ftk-actions">
            <button
                type="button"
                id="manage-roles"
                class="btn btn-primary"
                data-url="<?php echo $rolesurl; ?>"
            >
                <?php echo \format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'course_sections_management:add_remove_sections'); ?>
            </button>
        </footer>
    </section>
</div>

<?php
echo html_writer::end_div();
echo $OUTPUT->footer();
