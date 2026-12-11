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
 * Massive section permissions admin page for tool_sectionroles.
 *
 * @package    tool_sectionroles
 * @copyright  2026 Didactika.org
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../../../config.php');
require_once($CFG->libdir . '/adminlib.php');
require_once($CFG->dirroot . '/course/format/toolkit/lib.php');

use tool_sectionroles\external\section_role as section_role_ws;

$title = \format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'settingpage:massive_section_permissions');
if (!\format_toolkit\features\feature_manager::handle_feature_status(
    'tool_sectionroles',
    $title,
    'tool_sectionroles_massive'
)) {
    exit;
}

admin_externalpage_setup('tool_sectionroles_massive');
$PAGE->set_pagetype('admin-setting-tool_sectionroles_massive');
$PAGE->requires->js_call_amd('format_toolkit/select_menu', 'init');

global $DB, $PAGE, $OUTPUT;

$sql = "
    SELECT DISTINCT cc.id, cc.name
      FROM {course_categories} cc
      JOIN {course} c ON c.category = cc.id
     WHERE c.format = :format
       AND c.id <> :siteid
  ORDER BY cc.name ASC
";
$records = $DB->get_records_sql($sql, [
    'format' => 'toolkit',
    'siteid' => SITEID
]);
$allcategories = [];
foreach ($records as $record) {
    $allcategories[$record->id] = $record->name;
}
unset($allcategories[SITEID]);

$allcourses = $DB->get_records_menu('course', ['format' => 'toolkit'], 'fullname ASC', 'id, fullname');
unset($allcourses[SITEID]);

$mform = new \tool_sectionroles\form\section_permissions_form(
    null,
    [
        'allcourses' => $allcourses,
        'allcategories' => $allcategories
    ]
);

if ($data = $mform->get_data()) {

    if (!empty($data->all_categories)) {
        $categoryids = $DB->get_fieldset_sql("
            SELECT DISTINCT cc.id
              FROM {course_categories} cc
              JOIN {course} c ON c.category = cc.id
             WHERE c.format = :format
               AND c.id <> :siteid
        ", ['format' => 'toolkit', 'siteid' => SITEID]);
    } else {
        $categoryids = $data->selected_categories;
    }

    if (!empty($data->all_courses)) {
        if (!empty($categoryids)) {
            list($insql, $params) = $DB->get_in_or_equal($categoryids, SQL_PARAMS_NAMED);
            $params['format'] = 'toolkit';
            $params['siteid'] = SITEID;

            $courses = $DB->get_fieldset_select(
                'course',
                'id',
                "category $insql AND format = :format AND id <> :siteid",
                $params
            );
        } else {
            $courses = [];
        }
    } else {
        $courses = $data->selected_courses;
    }

    $raw_section_names = explode(',', $data->section_names);
    $section_names = array_map(function($name) {
        return clean_param(trim($name), PARAM_TEXT);
    }, $raw_section_names);

    $action = $data->permission_action ? 'add' : 'remove';
    $roles = $data->roles;

    $sectionids = [];
    if (!empty($courses) && !empty($section_names)) {
        list($course_insql, $course_params) = $DB->get_in_or_equal($courses, SQL_PARAMS_NAMED, 'c');
        list($name_insql, $name_params) = $DB->get_in_or_equal($section_names, SQL_PARAMS_NAMED, 'n');

        $params = array_merge($course_params, $name_params);

        $sql = "
            SELECT cs.id
              FROM {course_sections} cs
             WHERE cs.course $course_insql
               AND cs.name $name_insql
        ";

        $sectionids = $DB->get_fieldset_sql($sql, $params);
    }

    if (!empty($sectionids) && !empty($roles)) {
        section_role_ws::update($sectionids, $roles, $action);
        \core\notification::success(get_string('changessaved'));
    } else {
        \core\notification::warning(get_string('nomatchingrecords', 'core'));
    }
}

echo $OUTPUT->header();
echo html_writer::start_div('ftk');

$header = html_writer::start_tag('header', ['data-region' => 'page-header']);
$header .= html_writer::start_div('ftk-header-row');
$header .= html_writer::start_div('ftk-header-main');
$header .= html_writer::span($OUTPUT->pix_icon('i/permissions', ''), 'icon-box', ['aria-hidden' => 'true']);
$header .= html_writer::div(
    html_writer::tag(
        'h2',
        \format_toolkit\features\lang_manager::get_string('tool_sectionroles', 'massive_section_permissions:title'),
        ['class' => 'h4 ftk-title']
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

echo html_writer::start_tag('section', ['class' => 'card']);
echo html_writer::start_div('card-body');
$mform->display();
echo html_writer::end_div();
echo html_writer::end_tag('section');

echo html_writer::end_div();
echo $OUTPUT->footer();
