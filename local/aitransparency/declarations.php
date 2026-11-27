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
 * Teachers see every student's AI declaration for a quiz or other assessment.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aitransparency\declaration_form;
use local_aitransparency\manager;
use local_aitransparency\vocab;

$cmid = required_param('cmid', PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);
[$course, $cm] = get_course_and_cm_from_cmid($cmid);
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('local/aitransparency:viewdeclarations', $context);

$url = new moodle_url('/local/aitransparency/declarations.php', ['cmid' => $cm->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('declarations', 'local_aitransparency') . ' | ' . $cm->get_formatted_name());
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

$itemtype = $cm->modname === 'assign' ? 'assign_submission' : manager::ITEM_MODULE;

// Honour the activity's group mode, like the assignment grading table does.
$groupmode = groups_get_activity_groupmode($cm);
$currentgroup = groups_get_activity_group($cm, true);
$seesallgroups = $groupmode != SEPARATEGROUPS || has_capability('moodle/site:accessallgroups', $context);
if (!$seesallgroups && !$currentgroup) {
    $students = [];
} else {
    $students = get_enrolled_users(
        $context,
        'local/aitransparency:declare',
        (int)$currentgroup,
        'u.*',
        'u.lastname, u.firstname'
    );
}
$decls = manager::get_student_decls((int)$cm->id, $itemtype, array_keys($students));
$identityfields = \core_user\fields::get_identity_fields($context);

if ($download === 'csv') {
    require_once($CFG->libdir . '/csvlib.class.php');
    $csv = new csv_export_writer();
    $csv->set_filename(clean_filename($cm->get_formatted_name() . '-ai-declarations'));
    $identityheads = array_map(fn($f) => \core_user\fields::get_display_name($f), $identityfields);
    $columns = ['Declared', 'Used AI', 'Tool', 'Stage', 'Purposes', 'Extent', 'Where', 'Cited', 'Checks',
        'Within rules', 'Own work'];
    $csv->add_data(array_merge(['Student'], $identityheads, $columns));
    foreach ($students as $u) {
        $d = $decls[$u->id] ?? null;
        $identity = array_map(fn($f) => (string)($u->$f ?? ''), $identityfields);
        $declared = $d ? userdate($d->timemodified, '%Y-%m-%d %H:%M') : '';
        $usedai = $d ? ($d->usedai ? 'yes' : 'no') : '';
        $base = array_merge([fullname($u)], $identity, [$declared, $usedai]);
        $own = $d ? implode('; ', $d->contribution) : '';
        if (!$d || !$d->uses) {
            $csv->add_data(array_merge($base, ['', '', '', '', '', '', '', '', $own]));
            continue;
        }
        foreach ($d->uses as $x) {
            $row = [
                vocab::tool_name($x->tool, $x->toolother),
                $x->stage,
                implode('; ', $x->purposes),
                $x->extent,
                $x->location,
                $x->cited ? 'yes' : 'no',
                implode('; ', $x->checks),
                $x->withinrules ? 'yes' : 'no',
                $own,
            ];
            $csv->add_data(array_merge($base, $row));
        }
    }
    $csv->download_file();
    die;
}

$rows = [];
$counts = ['declared' => 0, 'noai' => 0, 'outside' => 0];
foreach ($students as $u) {
    $d = $decls[$u->id] ?? null;
    if ($d) {
        $counts['declared']++;
        $counts['noai'] += $d->usedai ? 0 : 1;
        $counts['outside'] += (int)$d->flagged;
    }
    $rows[] = [
        'name' => fullname($u),
        'picture' => $OUTPUT->user_picture($u, ['size' => 32, 'courseid' => $course->id]),
        'badge' => declaration_form::badge($d),
        'date' => $d ? userdate($d->timemodified, get_string('strftimedatetimeshort', 'langconfig')) : '',
        'detail' => $d ? declaration_form::render($d, $context) : '',
        'id' => $u->id,
    ];
}

echo $OUTPUT->header();
if ($groupmode) {
    groups_print_activity_menu($cm, $url);
}
echo $OUTPUT->render_from_template('local_aitransparency/declarations', [
    'name' => $cm->get_formatted_name(),
    'total' => count($students),
    'declared' => $counts['declared'],
    'noai' => $counts['noai'],
    'outside' => $counts['outside'],
    'rows' => $rows,
    'hasrows' => !empty($rows),
    'csvurl' => (new moodle_url($url, ['download' => 'csv']))->out(false),
]);
echo $OUTPUT->footer();
