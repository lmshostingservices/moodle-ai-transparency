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
 * AI-smart assessment check for one assessment: ticks, crosses and one-click wording.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aitransparency\manager;
use local_aitransparency\smart;

$cmid = required_param('cmid', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($cmid);
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('local/aitransparency:configure', $context);

$url = new moodle_url('/local/aitransparency/smart.php', ['cmid' => $cm->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('smart_title', 'local_aitransparency') . ' | ' . $cm->get_formatted_name());
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

if (!manager::is_assessment($cm->modname)) {
    throw new moodle_exception('smart_noassessment', 'local_aitransparency');
}

$action = optional_param('action', '', PARAM_ALPHA);
$key = optional_param('key', '', PARAM_ALPHA);
if ($action && confirm_sesskey()) {
    $message = '';
    if ($action === 'add' || $action === 'addall') {
        $result = smart::analyse($cm, manager::get_setting((int)$cm->id));
        $keys = $action === 'addall' ? $result->open : [$key];
        $n = smart::add((int)$cm->id, $keys, manager::new_batchid());
        $message = get_string('smart_added_n', 'local_aitransparency', $n);
    } else if ($action === 'hide') {
        smart::reject((int)$cm->id, $key);
        $message = get_string('smart_hidden_one', 'local_aitransparency');
    } else if ($action === 'restore') {
        smart::restore((int)$cm->id, $key);
        $message = get_string('smart_restored_one', 'local_aitransparency');
    } else if ($action === 'undo') {
        $count = manager::undo_batch((int)$course->id, required_param('batch', PARAM_ALPHANUMEXT));
        $message = get_string('undone', 'local_aitransparency', $count);
    }
    redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

$setting = manager::get_setting((int)$cm->id);
$result = smart::analyse($cm, $setting);
$items = [];
$preview = [];
foreach ($result->items as $i) {
    $items[] = [
        'key' => $i->key,
        'title' => get_string('smart_c_' . $i->key, 'local_aitransparency'),
        'why' => get_string('smart_why_' . $i->key, 'local_aitransparency'),
        'tick' => $i->state === 'tick',
        'cross' => $i->state === 'cross',
        'hidden' => $i->state === 'rejected',
        'evidence' => $i->evidence,
        'wording' => $i->wording,
        'lead' => $i->wording !== '' ? get_string('smart_student_' . $i->key, 'local_aitransparency') : '',
        'isrules' => $i->key === 'rules',
    ];
    if ($i->state === 'cross' && $i->key !== 'rules') {
        $preview[] = ['lead' => get_string('smart_student_' . $i->key, 'local_aitransparency'), 'text' => $i->wording];
    }
}
$last = manager::last_batch((int)$course->id);
$data = [
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
    'name' => $cm->get_formatted_name(),
    'activityurl' => $cm->url ? $cm->url->out(false) : '',
    'courseurl' => (new moodle_url('/local/aitransparency/course.php', ['id' => $course->id]))->out(false),
    'score' => $result->score,
    'total' => $result->total,
    'pct' => $result->total ? round(100 * $result->score / $result->total) : 0,
    'band' => $result->band,
    'bandvariant' => \local_aitransparency\vocab::badge_variant($result->band),
    'bandlabel' => get_string('smart_band_' . $result->band, 'local_aitransparency'),
    'banddesc' => get_string('smart_band_' . $result->band . '_desc', 'local_aitransparency'),
    'level' => get_string('level_' . $result->level, 'local_aitransparency'),
    'items' => $items,
    'opencount' => count($result->open),
    'hasopen' => !empty($result->open),
    'preview' => $preview,
    'blocktitle' => get_string('smart_blocktitle', 'local_aitransparency'),
    'undo' => $last ? ['batch' => $last->batchid] : null,
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_aitransparency/smart', $data);
echo $OUTPUT->footer();
