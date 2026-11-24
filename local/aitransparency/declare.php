<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Students declare their AI use for a quiz or another assessment without a submission form.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aitransparency\declaration_form;
use local_aitransparency\manager;

$cmid = required_param('cmid', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($cmid);
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('local/aitransparency:declare', $context);
if (!manager::is_assessment($cm->modname) || $cm->modname === 'assign') {
    // Assignments use the declaration on the submission form.
    redirect($cm->url);
}

$url = new moodle_url('/local/aitransparency/declare.php', ['cmid' => $cm->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('declare_title', 'local_aitransparency') . ' | ' . $cm->get_formatted_name());
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

$setting = declaration_form::setting((int)$cm->id);
$decl = manager::get_item_decl(manager::ITEM_MODULE, (int)$cm->id, (int)$USER->id);
$form = new \local_aitransparency\form\declare_form($url, ['cmid' => $cm->id, 'setting' => $setting, 'decl' => $decl]);

if ($form->is_cancelled()) {
    redirect($cm->url);
}
$problems = [];
if ($data = $form->get_data()) {
    [$usedai, $uses, $contribution, $confirmed] = declaration_form::parse($data);
    $decl = manager::save_student_decl(
        (int)$course->id,
        (int)$cm->id,
        (int)$USER->id,
        manager::ITEM_MODULE,
        (int)$cm->id,
        $usedai,
        $uses,
        $contribution,
        $confirmed
    );
    $problems = manager::declaration_problems($decl, manager::get_setting((int)$cm->id));
    if (!$problems) {
        manager::set_item_status(manager::ITEM_MODULE, (int)$cm->id, 'submitted', (int)$USER->id);
        redirect(
            $cm->url,
            get_string('declare_saved', 'local_aitransparency'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    // Rebuild the form so it shows what was saved, with the problems above it.
    $form = new \local_aitransparency\form\declare_form($url, ['cmid' => $cm->id, 'setting' => $setting, 'decl' => $decl]);
}

echo $OUTPUT->header();
echo html_writer::start_div('local-aitransparency lxa-declarepage');
if ($problems) {
    echo html_writer::div(\local_aitransparency\ui::alert(
        'danger',
        s(get_string('declare_incomplete', 'local_aitransparency', implode(' ', $problems)))
    ), 'mb-3');
} else if ($decl && $decl->status === 'submitted') {
    echo html_writer::div(\local_aitransparency\ui::alert('success', s(get_string(
        'declare_already',
        'local_aitransparency',
        userdate($decl->timemodified, get_string('strftimedatetimeshort', 'langconfig'))
    ))), 'mb-3');
}
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
