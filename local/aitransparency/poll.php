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
 * Student voice poll: students vote, teachers see results and respond.
 *
 * @package    local_aitransparency
 * @copyright  2026 LMS Labs by LMS Hosting Services
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_aitransparency\manager;
use local_aitransparency\poll;

$cmid = required_param('cmid', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
[$course, $cm] = get_course_and_cm_from_cmid($cmid);
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
$setting = manager::get_setting((int)$cm->id);
if (!$setting) {
    throw new moodle_exception('nosetting', 'local_aitransparency');
}

if ($action === 'vote') {
    require_sesskey();
    require_capability('local/aitransparency:answerpoll', $context);
    if (!$setting->pollenabled) {
        throw new moodle_exception('pollclosed', 'local_aitransparency');
    }
    $answers = [
        'level' => optional_param('level', '', PARAM_ALPHA),
        'clear' => optional_param('clear', '', PARAM_ALPHA),
        'comfortcreate' => optional_param('comfortcreate', 0, PARAM_INT),
        'comfortmarking' => optional_param('comfortmarking', 0, PARAM_INT),
        'want' => optional_param_array('want', [], PARAM_ALPHA),
    ];
    manager::record_vote((int)$cm->id, (int)$USER->id, $answers);
    redirect(
        $cm->url,
        get_string('poll_thanks', 'local_aitransparency'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

require_capability('local/aitransparency:viewpollresults', $context);
$url = new moodle_url('/local/aitransparency/poll.php', ['cmid' => $cm->id]);

if ($action === 'respond') {
    require_sesskey();
    $respond = required_param('respondaction', PARAM_ALPHA);
    $message = trim(required_param('message', PARAM_TEXT));
    if (!in_array($respond, poll::ACTIONS, true) || $message === '') {
        redirect(
            $url,
            get_string('err_response', 'local_aitransparency'),
            null,
            \core\output\notification::NOTIFY_ERROR
        );
    }
    $DB->insert_record(
        'local_aitransparency_resp',
        (object)['cmid' => $cm->id, 'action' => $respond,
        'message' => $message, 'userid' => $USER->id, 'timecreated' => time()]
    );
    redirect(
        $url,
        get_string('response_published', 'local_aitransparency'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('poll_results', 'local_aitransparency') . ' | ' . $cm->get_formatted_name());
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();

$results = poll::results((int)$cm->id);
$enrolled = count_enrolled_users($context, 'local/aitransparency:answerpoll');
$top = $results->want[0] ?? null;
$suggested = [];
foreach (poll::ACTIONS as $a) {
    $a2 = (object)['count' => $top['count'] ?? 0, 'total' => $results->count, 'use' => $top['label'] ?? ''];
    $suggested[] = ['value' => $a, 'label' => get_string('action_' . $a, 'local_aitransparency'),
        'template' => get_string('template_' . $a, 'local_aitransparency', $a2)];
}
$responses = [];
foreach ($DB->get_records('local_aitransparency_resp', ['cmid' => $cm->id], 'timecreated DESC') as $r) {
    $responses[] = ['action' => get_string('action_' . $r->action, 'local_aitransparency'),
        'message' => format_text($r->message, FORMAT_PLAIN), 'date' => userdate(
            $r->timecreated,
            get_string('strftimedate', 'langconfig')
        )];
}
$data = [
    'name' => $cm->get_formatted_name(),
    'count' => $results->count,
    'enrolled' => $enrolled,
    'shown' => $results->shown,
    'threshold' => $results->threshold,
    'aboutrightpct' => $results->aboutrightpct,
    'clearpct' => $results->clearpct,
    'comfortcreate' => $results->comfortcreate ?? '-',
    'comfortmarking' => $results->comfortmarking,
    'level' => $results->level,
    'clear' => $results->clear,
    'want' => $results->want,
    'haswant' => !empty($results->want),
    'actions' => $suggested,
    'defaultmessage' => $suggested[0]['template'],
    'responses' => $responses,
    'hasresponses' => !empty($responses),
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
    'courseurl' => (new moodle_url('/local/aitransparency/course.php', ['id' => $course->id]))->out(false),
    'editurl' => (new moodle_url('/course/modedit.php', ['update' => $cm->id]))->out(false),
];
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_aitransparency/results', $data);
echo $OUTPUT->footer();
